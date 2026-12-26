// A draft and its outgoing copy must never both disappear, even when iOS suspends the page.
export function openStorage() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open('workset-log', 1);
        request.onupgradeneeded = () => {
            for (const name of ['drafts', 'catalogues', 'outbox']) {
                request.result.createObjectStore(name);
            }
        };
        request.onerror = () => reject(request.error);
        request.onsuccess = () => resolve(request.result);
    });
}

function transaction(db, stores, mode, run) {
    return new Promise((resolve, reject) => {
        const tx = db.transaction(stores, mode);
        const request = run(...stores.map(name => tx.objectStore(name)));
        tx.oncomplete = () => resolve(request?.result);
        tx.onabort = () => reject(tx.error ?? new Error('Draft changed in another tab'));
    });
}

export const readDraft = (db, user) =>
    transaction(db, ['drafts'], 'readonly', drafts => drafts.get(user));

export const readCatalogue = (db, user) =>
    transaction(db, ['catalogues'], 'readonly', catalogues => catalogues.get(user));

export const saveCatalogue = (db, {userId, exercises, recent}) =>
    transaction(db, ['catalogues'], 'readwrite', catalogues => catalogues.put({exercises, recent}, userId));

export const pending = (db, user) =>
    transaction(db, ['outbox'], 'readonly', outbox =>
        outbox.getAll(IDBKeyRange.bound([user], [user, []])));

export const acknowledge = (db, user, clientId) =>
    transaction(db, ['outbox'], 'readwrite', outbox => outbox.delete([user, clientId]));

export function saveDraft(db, user, previousRevision, draft, finished) {
    return transaction(db, ['drafts', 'outbox'], 'readwrite', (drafts, outbox) => {
        const current = drafts.get(user);
        current.onsuccess = () => {
            if (current.result?.revision !== previousRevision) {
                current.transaction.abort();
                return;
            }

            if (finished) {
                outbox.add(finished, [user, finished.clientId]);
            }

            drafts.put(draft, user);
        };
    });
}
