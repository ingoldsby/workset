import {acknowledge, pending} from './storage';

async function send(url, options, timeoutMs = 12000) {
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), timeoutMs);
    try {
        const response = await fetch(url, {
            cache: 'no-store',
            signal: controller.signal,
            credentials: 'same-origin',
            ...options,
        });
        if (!response.ok) throw response;
        return await response.json();
    } finally {
        clearTimeout(timeout);
    }
}

export async function download(url, timeoutMs) {
    const data = await send(url, {headers: {Accept: 'application/json'}}, timeoutMs);
    if (!data.userId || !data.csrfToken || !Array.isArray(data.exercises)) {
        throw new Error('Invalid catalogue');
    }
    return data;
}

export async function upload(db, url, {userId, csrfToken}) {
    const workouts = await pending(db, userId);
    let failure;
    for (const workout of workouts) {
        if (localStorage.getItem('workset.account') !== userId) break;
        try {
            const receipt = await send(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(workout),
            });
            if (receipt.clientId !== workout.clientId || !receipt.sessionId) {
                throw new Error('Missing workout receipt');
            }

            await acknowledge(db, userId, workout.clientId);
        } catch (error) {
            // Let unrelated workouts through even if a particular exercise no longer exists.
            if (![409, 422].includes(error.status)) throw error;
            failure = error;
        }
    }
    if (failure) throw failure;
    return workouts.length;
}
