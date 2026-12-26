<!doctype html>
<html lang="en-AU">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>Log workout · Workset</title>
        @include('layouts.pwa')
        @vite('resources/js/logger.js')
    </head>
    <body x-data="workoutLogger" data-endpoint="{{ route('quickWorkouts.index', absolute: false) }}">
        @include('log.icons')
        <header class="top">
            <div class="wrap top-inner">
                <a class="brand" href="{{ route('log.index', absolute: false) }}">
                    <x-application-logo />
                    Workset
                </a>
                <nav aria-label="Main">
                    <a aria-current="page" href="{{ route('log.index', absolute: false) }}"><svg><use href="#bar"/></svg>Workout</a>
                    <a href="{{ route('history.index', absolute: false) }}"><svg><use href="#history"/></svg>History</a>
                    <a href="{{ route('today.index', absolute: false) }}"><svg><use href="#calendar"/></svg>Today</a>
                </nav>
                <button class="status" :class="{warn: !online || pendingCount || problem}" @click="$refs.sync.showModal()" aria-label="Sync and offline settings">
                    <span class="dot"></span><span x-text="status">Connecting</span>
                </button>
                <button class="icon menu" aria-label="Menu" @click="$refs.menu.showModal()"><svg><use href="#menu"/></svg></button>
            </div>
        </header>

        <main class="wrap">
            <div class="heading" :class="{pinned: count && !picking}">
                <div>
                    <div class="date" x-text="date"></div>
                    <h1>Log workout</h1>
                </div>
                <button class="primary" x-cloak x-show="count && ready" @click="confirmFinish()" :disabled="saving || conflict">
                    <svg><use href="#tick"/></svg> Finish<span class="wide"> workout</span>
                </button>
            </div>
            <noscript>Turn on JavaScript to log your workout and save sets offline.</noscript>
            <div x-show="!ready && !problem" class="notice">Opening your exercise library…</div>
            <div class="notice alert" x-cloak x-show="problem" role="alert">
                <span x-text="problem"></span>
                <a x-show="signIn" href="{{ route('login', absolute: false) }}">Log in</a>
                <button x-show="!signIn" @click="conflict || !ready ? location.reload() : sync()" :disabled="syncing" x-text="conflict || !ready ? 'Reload' : 'Retry sync'"></button>
            </div>
            <div class="notice" x-cloak x-show="success" role="status">
                <svg><use href="#tick"/></svg>
                <span x-text="pendingCount ? 'Workout saved here. Reopen Workset when online to sync.' : 'Workout synced.'"></span>
                <a x-show="!pendingCount" href="{{ route('history.index', absolute: false) }}">View history</a>
                <button class="icon" aria-label="Dismiss" @click="success = false"><svg><use href="#close"/></svg></button>
            </div>
            <div class="workspace" x-cloak x-show="ready" :class="{active: count, picking: picking}">
                @include('log.library')
                <section class="session" aria-label="Current workout">
                    <div class="stats">
                        <div><span><svg><use href="#clock"/></svg>Time</span><b x-text="elapsed"></b></div>
                        <div><span>Exercises</span><b x-text="count"></b></div>
                        <div><span>Sets</span><b x-text="totalSets"></b></div>
                        <div><span>Volume</span><b x-text="volume"></b> <small>kg</small></div>
                    </div>
                    <div class="empty panel" x-show="!count">
                        @include('log.illustration')
                        <h2>Ready for your first set?</h2>
                        <p>Choose an exercise from the library to start your workout.</p>
                        <button class="secondary" @click="openLibrary()"><svg><use href="#search"/></svg> Find an exercise</button>
                    </div>
                    @include('log.sets')
                    <button class="add-exercise" x-show="count" @click="openLibrary()"><svg><use href="#plus"/></svg>Add exercise</button>
                    <footer x-show="count">
                        <span x-text="saving ? 'Saving…' : conflict ? 'Check your draft' : 'Draft saved on this device'"></span>
                        <button @click="askRemove()" :disabled="conflict">Discard workout</button>
                    </footer>
                </section>
            </div>
        </main>
        @include('log.dialogs')
    </body>
</html>
