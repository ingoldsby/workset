// The cache contains the anonymous logger shell and its public assets only.
// Drafts and pending uploads stay in the logger's account-specific storage.
const pwa = document.currentScript.dataset;
const shellCache = 'workset-log-v2';

function clearWorkoutAccount() {
    try {
        localStorage.removeItem('workset.account');
    } finally {
        window.dispatchEvent(new Event('workset:logout'));
    }
}

function watchAccount() {
    const previous = localStorage.getItem('workset.account');
    if ('signedOut' in pwa || (pwa.account && previous && previous !== pwa.account)) {
        clearWorkoutAccount();
    }

    // Navigation links call form.submit() directly, which skips the submit event.
    for (const type of ['click', 'submit']) {
        document.addEventListener(type, (event) => {
            const form = event.target.closest('form');
            if (form && new URL(form.action).pathname === pwa.logout) {
                clearWorkoutAccount();
            }
        }, true);
    }
}

try {
    watchAccount();
} catch {
    // Storage may be disabled in private browsing.
}

window.worksetOfflineReady = prepareLogger().catch(() => false);

async function prepareLogger() {
    if (!('serviceWorker' in navigator) || !('caches' in window)) {
        return false;
    }

    const cache = await caches.open(shellCache);
    const existing = await navigator.serviceWorker.getRegistration('/');
    if (existing?.active && await cache.match(pwa.shell)) {
        if (!navigator.onLine) {
            return true;
        }
        refreshLogger(cache).catch(() => {
            // Keep the last complete version if the connection drops during an update.
        });
        return true;
    }

    await navigator.serviceWorker.register('/service-worker.js');
    await navigator.serviceWorker.ready;
    await refreshLogger(cache);
    return true;
}

async function refreshLogger(cache) {
    const options = { credentials: 'omit', redirect: 'error', cache: 'no-cache' };
    const response = await fetch(pwa.shell, options);
    if (!response.ok || !response.headers.get('content-type')?.includes('text/html')) {
        throw new Error('Workout logger unavailable');
    }

    const html = await response.clone().text();
    const shell = new DOMParser().parseFromString(html, 'text/html');
    const assets = new Set([pwa.offline, '/manifest.json', '/pwa-register.js']);
    const tags = shell.querySelectorAll('script[type="module"][src], link[rel="stylesheet"], link[rel="modulepreload"]');

    // Use the Vite output URLs in this exact shell, including shared modules.
    if (!tags.length || shell.querySelector('[name="csrf-token"], [name="_token"], [data-account]')) {
        throw new Error('Invalid workout shell');
    }

    for (const tag of tags) {
        const url = new URL(tag.src || tag.href, location.origin);
        if (url.origin !== location.origin || !url.pathname.startsWith('/build/assets/')) {
            throw new Error('An offline workout requires a local production build');
        }
        assets.add(url.href);
    }

    // Publish the HTML last. A failed download must not strand an offline user.
    await cache.addAll([...assets].map(url => new Request(url, options)));
    await cache.put(pwa.shell, response);
}

if (pwa.account && 'Notification' in window && Notification.permission === 'default') {
    setTimeout(requestNotificationPermission, 5000);
}

/**
 * Request notification permission (just-in-time)
 */
async function requestNotificationPermission() {
    if (!('Notification' in window)) {
        console.log('[PWA] Notifications not supported');
        return;
    }

    if (Notification.permission === 'granted') {
        await subscribeUserToPush();
        return;
    }

    if (Notification.permission !== 'denied') {
        // Show custom prompt
        showNotificationPrompt();
    }
}

/**
 * Show custom notification permission prompt
 */
function showNotificationPrompt() {
    const prompt = document.createElement('div');
    prompt.className = 'fixed bottom-4 left-4 right-4 md:left-auto md:right-4 md:w-96 bg-white rounded-lg shadow-xl p-4 z-50 border border-gray-200';
    prompt.innerHTML = `
        <div class="flex items-start">
            <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
            </div>
            <div class="ml-3 flex-1">
                <h3 class="text-sm font-semibold text-gray-900">Stay updated with notifications</h3>
                <p class="mt-1 text-xs text-gray-600">Get reminders for sessions and updates from your PT</p>
                <div class="mt-3 flex space-x-2">
                    <button
                        onclick="handleNotificationResponse(true)"
                        class="px-3 py-1.5 bg-blue-600 text-white text-xs font-semibold rounded hover:bg-blue-700 transition"
                    >
                        Enable
                    </button>
                    <button
                        onclick="handleNotificationResponse(false)"
                        class="px-3 py-1.5 bg-gray-200 text-gray-700 text-xs font-semibold rounded hover:bg-gray-300 transition"
                    >
                        Not now
                    </button>
                </div>
            </div>
            <button
                onclick="this.closest('div').parentElement.remove()"
                class="ml-2 text-gray-400 hover:text-gray-600"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    `;

    document.body.appendChild(prompt);

    window.handleNotificationResponse = async (enable) => {
        prompt.remove();

        if (enable) {
            const permission = await Notification.requestPermission();
            if (permission === 'granted') {
                await subscribeUserToPush();
            }
        }
    };
}

/**
 * Subscribe user to push notifications
 */
async function subscribeUserToPush() {
    try {
        const registration = await navigator.serviceWorker.ready;

        // Get VAPID public key from backend
        const response = await fetch('/api/push/vapid-public-key');
        const { publicKey } = await response.json();

        const subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(publicKey),
        });

        // Send subscription to backend
        await fetch('/api/push/subscribe', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(subscription),
        });

        console.log('[PWA] Push subscription successful');
    } catch (error) {
        console.error('[PWA] Push subscription failed:', error);
    }
}

/**
 * Convert VAPID key from base64 to Uint8Array
 */
function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding)
        .replace(/\-/g, '+')
        .replace(/_/g, '/');

    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);

    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }

    return outputArray;
}
