<dialog x-ref="finish" aria-labelledby="finish-title">
    <h2 id="finish-title">Finish workout?</h2>
    <p x-text="totalSets + (totalSets === 1 ? ' set' : ' sets') + ' · ' + volume + ' kg lifted · ' + elapsed"></p>
    <p x-text="online ? 'This workout will sync to History.' : 'Saved on this device until you open Workset online.'"></p>
    <div class="actions">
        <button class="secondary" @click="$refs.finish.close()">Keep editing</button>
        <button class="primary" @click="finish()" :disabled="saving || conflict">Save workout</button>
    </div>
</dialog>
<dialog x-ref="remove" aria-labelledby="remove-title">
    <h2 id="remove-title" x-text="removeTitle"></h2>
    <p>This will delete the selected sets from this draft.</p>
    <div class="actions">
        <button class="secondary" @click="$refs.remove.close()">Cancel</button>
        <button class="danger" @click="remove()" :disabled="conflict">Delete</button>
    </div>
</dialog>
<dialog x-ref="sync" aria-labelledby="sync-title">
    <div class="dialog-title">
        <h2 id="sync-title">Offline &amp; sync</h2>
        <button class="icon" @click="$refs.sync.close()" aria-label="Close"><svg><use href="#close"/></svg></button>
    </div>
    <p><strong x-text="offlineReady && ready ? 'Ready for offline use' : 'Offline setup incomplete'"></strong></p>
    <p x-show="!offlineReady">Open the workout log over HTTPS while connected and wait for the offline ready message.</p>
    <p>On iPhone, open Workset in Safari, tap Share and choose Add to Home Screen. Open the new app and log in online before leaving home.</p>
    <p>Drafts stay on this device. Finished workouts sync when you reopen the log or reconnect with it open. Use a private device and keep website data until synced.</p>
    <p x-text="pendingCount + (pendingCount === 1 ? ' workout waiting' : ' workouts waiting') + ' to sync.'"></p>
    <template x-for="workout in queue" :key="workout.clientId">
        <details>
            <summary x-text="new Date(workout.startedAt).toLocaleString()"></summary>
            <template x-for="item in workout.exercises">
                <p><b x-text="item.name"></b> <span x-text="item.sets.map(formatSet).join(', ')"></span></p>
            </template>
        </details>
    </template>
    <p x-show="problem" x-text="problem" role="status"></p>
    <a x-show="signIn" href="{{ route('login', absolute: false) }}">Log in</a>
    <button class="primary" :disabled="syncing || !ready" @click="sync()" x-text="syncing ? 'Syncing…' : 'Sync now'"></button>
</dialog>
<dialog x-ref="menu" aria-label="Workset menu">
    <div class="dialog-title">
        <h2>Workset</h2>
        <button class="icon" @click="$refs.menu.close()" aria-label="Close"><svg><use href="#close"/></svg></button>
    </div>
    <div class="links">
        <a href="{{ route('history.index', absolute: false) }}">Workout history</a>
        <a href="{{ route('cardioImport.create', absolute: false) }}">Import cardio</a>
        <a href="{{ route('today.index', absolute: false) }}">Today &amp; programs</a>
        <a href="{{ route('profile.edit', absolute: false) }}">Profile &amp; account</a>
        <button @click="$refs.menu.close(); $refs.sync.showModal()">Offline &amp; sync</button>
    </div>
</dialog>
