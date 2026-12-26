import '../css/logger.css';
import Alpine from 'alpinejs';
import {duration, findExercises, finishWorkout, includePending} from './workout/exercises';
import {openStorage, pending, readCatalogue, readDraft, saveCatalogue, saveDraft} from './workout/storage';
import {download, upload} from './workout/sync';

const accountKey = 'workset.account';
const endpoint = document.body.dataset.endpoint;
const emptyDraft = () => ({exercises: []});
const localCopy = value => JSON.parse(JSON.stringify(value));

function uuid() {
    if (crypto.randomUUID) return crypto.randomUUID();
    // HTTP development on a LAN may lack randomUUID.
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
}

function setRow(previous) {
    return {key: uuid(), reps: previous?.reps ?? '', weight: previous?.weight ?? ''};
}

function formatSet({weight, reps}) {
    return weight == null ? reps + ' reps' : weight + ' × ' + reps;
}

Alpine.data('workoutLogger', () => {
    let db;
    let user;
    let retrySync = false;
    let library;
    let removedKey;
    return {
        ready: false, syncing: false, signIn: false, offlineReady: false, online: navigator.onLine,
        saving: 0, conflict: false, problem: '', success: false, queue: [],
        draft: emptyDraft(), catalogue: [], recent: [], limit: 50, filter: 'All', query: '', picking: false,
        removeTitle: '', now: Date.now(),
        get date() {
            return new Date(this.draft.startedAt || this.now)
                .toLocaleDateString('en-AU', {weekday: 'long', day: 'numeric', month: 'long'});
        },
        get count() { return this.draft.exercises.length; },
        get totalSets() { return this.draft.exercises.reduce((n, item) => n + item.sets.length, 0); },
        get volume() {
            const kg = this.draft.exercises.flatMap(item => item.sets)
                .reduce((sum, set) => sum + (Number(String(set.weight).replace(',', '.')) * Number(set.reps) || 0), 0);
            return kg.toLocaleString('en-AU', {maximumFractionDigits: 2});
        },
        get elapsed() { return duration(this.draft.startedAt, this.now); },
        get pendingCount() { return this.queue.length; },
        get status() {
            if (this.conflict) return 'Draft error';
            if (this.pendingCount) return this.pendingCount + ' pending';
            if (this.signIn) return 'Log in';
            if (!this.online) return 'Offline';
            if (this.syncing || !this.ready) return 'Connecting';
            return 'Online';
        },

        async init() {
            window.worksetOfflineReady?.then(ready => { this.offlineReady = ready; });
            try {
                db = await openStorage();
                const cachedUser = localStorage.getItem(accountKey);
                let data;
                try {
                    data = await download(endpoint, cachedUser ? 2500 : 12000);
                } catch (error) {
                    if (!cachedUser || [401, 403].includes(error.status)) {
                        this.failed(error);
                        return;
                    }
                    this.online = false;
                }
                // A login or logout in another tab takes precedence over an in-flight response.
                if (localStorage.getItem(accountKey) !== cachedUser) {
                    this.lock();
                    return;
                }
                user = data?.userId ?? cachedUser;
                if (data) {
                    localStorage.setItem(accountKey, user);
                    await saveCatalogue(db, data);
                }
                library = data ? {exercises: data.exercises, recent: data.recent} : await readCatalogue(db, user);
                if (!library) {
                    this.problem = 'Open the workout log online first to download your exercises.';
                    return;
                }
                this.draft = await readDraft(db, user) ?? emptyDraft();
                this.queue = await pending(db, user);
                this.refreshLibrary();
                this.ready = true;
                this.watchConnection();
                if (this.pendingCount && data) this.sync();
            } catch {
                this.problem = 'Cannot open device storage. Allow website data and reload the log.';
            }
        },

        lock() {
            document.querySelectorAll('dialog[open]').forEach(dialog => dialog.close());
            library = null;
            this.ready = false;
            this.signIn = true;
            this.problem = 'The active account has changed. Log in again to continue.';
            this.queue = [];
            this.draft = emptyDraft();
            this.catalogue = [];
            this.recent = [];
            this.success = false;
        },

        watchConnection() {
            const checkAccount = () => {
                if (localStorage.getItem(accountKey) === user) return true;
                this.lock();
                return false;
            };
            const resume = () => {
                if (checkAccount() && !document.hidden) this.sync();
            };
            window.addEventListener('workset:logout', checkAccount);
            window.addEventListener('storage', checkAccount);
            window.addEventListener('offline', () => { this.online = false; });
            window.addEventListener('online', resume);
            window.addEventListener('pageshow', event => { if (event.persisted) resume(); });
            document.addEventListener('visibilitychange', resume);
            setInterval(() => { this.now = Date.now(); }, 1000);
            // iOS suspends background pages and does not provide Background Sync.
            setInterval(() => {
                if ((this.pendingCount || !this.online) && !this.signIn && navigator.onLine) resume();
            }, 30000);
            checkAccount();
        },

        failed(error) {
            if ([401, 403, 419].includes(error.status)) {
                this.signIn = true;
                this.problem = 'Log back in with the same account to sync your workouts.';
            } else if ([409, 422].includes(error.status)) {
                this.problem = 'Workset could not accept a workout. It is kept in the pending list.';
            } else {
                this.online = false;
                if (!this.ready) this.problem = 'Connect to the internet to set up this device.';
                else if (this.pendingCount) this.problem = 'Waiting for a connection. Your workout is saved here.';
            }
        },

        async sync() {
            if (!this.ready || this.conflict) return;
            if (this.syncing) {
                retrySync = true;
                return;
            }
            this.syncing = true;
            this.signIn = false;
            this.problem = '';
            try {
                // Refresh credentials before uploading. Never persist a CSRF token.
                let data = await download(endpoint);
                if (data.userId !== user || localStorage.getItem(accountKey) !== user) {
                    this.lock();
                    return;
                }
                this.online = true;
                if (await upload(db, endpoint, data)) {
                    this.queue = await pending(db, user);
                    if (!this.count && this.ready) this.success = true;
                    data = await download(endpoint);
                }
                if (data.userId !== user || localStorage.getItem(accountKey) !== user) {
                    this.lock();
                    return;
                }
                if (this.ready) {
                    await saveCatalogue(db, data);
                    library = {exercises: data.exercises, recent: data.recent};
                }
            } catch (error) {
                this.failed(error);
            } finally {
                try {
                    if (this.ready) this.queue = await pending(db, user);
                } catch (error) {
                    this.storageError(error);
                }
                if (localStorage.getItem(accountKey) !== user) this.lock();
                if (this.ready) this.refreshLibrary();
                this.syncing = false;
                if (retrySync) {
                    retrySync = false;
                    this.sync();
                }
            }
        },

        async persist() {
            if (this.conflict) return;
            const revision = this.draft.revision;
            this.draft.revision = uuid();
            this.saving++;
            try {
                await saveDraft(db, user, revision, localCopy(this.draft));
            } catch (error) {
                this.storageError(error);
            } finally {
                this.saving--;
            }
        },

        storageError(error) {
            this.conflict = true;
            this.problem = error.message === 'Draft changed in another tab'
                ? 'Another tab changed this draft. These edits were not saved. Reload to see the saved version.'
                : 'Could not save these edits. Check free space and copy your numbers before reloading.';
        },

        confirmFinish() {
            this.picking = false;
            this.$nextTick(() => {
                if (this.count && this.$refs.sets.reportValidity()) this.$refs.finish.showModal();
            });
        },

        async finish() {
            if (!this.count || this.saving || this.conflict) return;
            const workout = finishWorkout(user, this.draft);
            const next = {...emptyDraft(), revision: uuid()};
            this.saving++;
            try {
                await saveDraft(db, user, this.draft.revision, next, workout);
                this.draft = next;
                this.queue = await pending(db, user);
                if (localStorage.getItem(accountKey) !== user) {
                    this.lock();
                    return;
                }
                this.refreshLibrary();
                this.success = true;
                this.resetSearch();
                this.query = '';
                window.scrollTo(0, 0);
                if (navigator.onLine) this.sync();
            } catch (error) {
                this.storageError(error);
            } finally {
                this.$refs.finish.close();
                this.saving--;
            }
        },

        refreshLibrary() {
            const {exercises, recent} = includePending(library, this.queue);
            this.catalogue = exercises;
            this.recent = recent;
        },
        get results() { return findExercises(this.catalogue, this.recent, this.query, this.filter); },
        get muscles() {
            return [...new Set(this.catalogue.map(item => item.primaryMuscle).filter(m => m && m !== 'Unspecified'))].sort();
        },
        get isMuscle() { return this.muscles.includes(this.filter); },
        get canCreate() {
            return this.query.trim() && !this.catalogue.some(item => item.name.toLowerCase() === this.query.trim().toLowerCase());
        },
        get noResults() {
            if (this.query.trim()) return 'No matching exercises.';
            if (this.filter === 'Recent') return 'Exercises from finished workouts will appear here.';
            return 'Type an exercise name to create your own.';
        },
        setFilter(option) {
            this.filter = option;
            this.limit = 50;
            this.$refs.results.scrollTop = 0;
        },
        resetSearch() { this.setFilter('All'); },
        openLibrary() {
            this.picking = true;
            this.$nextTick(() => {
                this.$refs.search.focus();
                this.$refs.search.scrollIntoView({block: 'center'});
            });
        },
        selectFirst() {
            if (this.results.length) this.choose(this.results[0]);
            else if (this.canCreate) this.createExercise();
        },
        createExercise() {
            this.choose({id: null, name: this.query.trim(), isCustom: true, lastSets: []});
        },
        existing(item) {
            return this.draft.exercises.find(exercise => item.id
                ? exercise.id === item.id
                : exercise.name.toLowerCase() === item.name.toLowerCase());
        },
        choose(item) {
            if (this.conflict) return;
            let exercise = this.existing(item);
            if (!exercise) {
                if (this.count === 100) {
                    this.problem = 'Finish this workout before adding more than 100 exercises.';
                    return;
                }
                if (!this.count) {
                    this.draft.clientId = uuid();
                    this.draft.startedAt = new Date().toISOString();
                }
                exercise = {...item, key: uuid(), sets: [setRow(item.lastSets[0])]};
                this.draft.exercises.push(exercise);
                this.persist();
            }
            this.success = false;
            this.picking = false;
            this.query = '';
            this.resetSearch();
            this.$nextTick(() => {
                const card = document.getElementById('exercise-' + exercise.key);
                card.scrollIntoView({block: 'nearest'});
                const fields = card.querySelectorAll('input');
                fields[item.equipment === 'Bodyweight' ? 1 : 0].focus({preventScroll: true});
            });
        },
        addSet(exercise) {
            exercise.sets.push(setRow(exercise.sets.at(-1)));
            this.persist();
            this.$nextTick(() => {
                const card = document.getElementById('exercise-' + exercise.key);
                card.querySelector('.add-set').scrollIntoView({block: 'nearest'});
            });
        },
        removeSet(exercise, number) {
            if (exercise.sets.length === 1) return this.askRemove(exercise);
            exercise.sets.splice(number, 1);
            this.persist();
        },
        askRemove(exercise) {
            removedKey = exercise?.key;
            this.removeTitle = exercise ? 'Remove ' + exercise.name + '?' : 'Discard workout?';
            this.$refs.remove.showModal();
        },
        remove() {
            this.draft.exercises = removedKey ? this.draft.exercises.filter(e => e.key !== removedKey) : [];
            if (!this.count) this.draft = {...emptyDraft(), revision: this.draft.revision};
            this.persist();
            this.$refs.remove.close();
        },
        equipmentIcon(item) {
            return ({
                Kettlebell: '#kettle', Bodyweight: '#body', Machine: '#cable', Cable: '#cable',
                Dumbbell: '#dumbbell',
            })[item.equipment] ?? '#bar';
        },
        description(item) {
            if (item.isCustom) return 'My exercise';
            return [item.primaryMuscle, item.equipment].filter(Boolean).join(' · ');
        },
        formatSet,
        previous(exercise, number) {
            const last = exercise.lastSets[number];
            return last ? formatSet(last) : '—';
        },
    };
});

Alpine.start();
