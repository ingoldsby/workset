import './bootstrap';
import {openStorage} from './workout/storage';
import {upload} from './workout/sync';

// The phone may reconnect while History or another authenticated screen is open.
const page = document.querySelector('[data-workout-sync]');
if (page) {
    const {account: userId, workoutSync} = page.dataset;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    let busy = false;
    async function resume() {
        if (busy || document.hidden || !navigator.onLine) return;
        busy = true;
        let db;
        try {
            if (userId !== localStorage.getItem('workset.account')) return;
            db = await openStorage();
            if (await upload(db, workoutSync, {userId, csrfToken})) {
                document.querySelector('[data-sync-error]').hidden = true;
                document.querySelector('[data-sync-success]').hidden = false;
            }
        } catch {
            // Keep the outbox intact. The logger handles expired sessions and retries.
            document.querySelector('[data-sync-error]').hidden = false;
        } finally {
            db?.close();
            busy = false;
        }
    }
    window.addEventListener('online', resume);
    document.addEventListener('visibilitychange', resume);
    resume();
}
