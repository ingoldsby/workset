const SHELL_CACHE = 'workset-log-v2';

self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        // The previous worker stored authenticated HTML and API responses.
        await caches.delete('workset-v1');
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        const isLogger = ['/', '/log', '/log-shell'].includes(url.pathname);
        event.respondWith(navigate(request, isLogger));
        return;
    }

    // Only read assets explicitly prepared by the page. Never cache API traffic.
    if (url.pathname.startsWith('/build/assets/') || ['/manifest.json', '/pwa-register.js'].includes(url.pathname)) {
        event.respondWith(staticAsset(request));
    }
});

async function staticAsset(request) {
    const asset = await caches.match(request, { cacheName: SHELL_CACHE });
    return asset || fetch(request);
}

async function navigate(request, isLogger) {
    const controller = new AbortController();
    // A phone can have mobile data but no route to a home server.
    const timer = isLogger ? setTimeout(() => controller.abort(), 4000) : null;

    try {
        const response = await fetch(request, { signal: controller.signal });
        if (response.status < 500) {
            return response;
        }
        return await fallback(isLogger) || response;
    } catch (error) {
        const cached = await fallback(isLogger);
        if (!cached) {
            throw error;
        }
        return cached;
    } finally {
        clearTimeout(timer);
    }
}

function fallback(isLogger) {
    return caches.match(isLogger ? '/log-shell' : '/offline', { cacheName: SHELL_CACHE });
}

/**
 * Push notification event
 */
self.addEventListener('push', (event) => {
    console.log('[Service Worker] Push received');

    const data = event.data ? event.data.json() : {};
    const title = data.title || 'Workset';
    const options = {
        body: data.body || 'New notification',
        icon: '/images/icons/icon-192x192.png',
        tag: data.tag || 'default',
        data: data.data || {},
        actions: data.actions || [],
        requireInteraction: data.requireInteraction || false,
    };

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

/**
 * Notification click event
 */
self.addEventListener('notificationclick', (event) => {
    console.log('[Service Worker] Notification clicked:', event.notification.tag);

    event.notification.close();

    const urlToOpen = event.notification.data?.url || '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true })
            .then((clientList) => {
                // Focus existing window if available
                for (const client of clientList) {
                    if (client.url === urlToOpen && 'focus' in client) {
                        return client.focus();
                    }
                }

                // Open new window
                if (clients.openWindow) {
                    return clients.openWindow(urlToOpen);
                }
            })
    );
});
