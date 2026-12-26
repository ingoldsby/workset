<aside class="library panel" aria-label="Exercise library">
    <div class="library-title">
        <h2>Exercise library</h2>
        <button class="icon back" x-show="count" @click="picking = false" aria-label="Back to workout"><svg><use href="#close"/></svg></button>
    </div>
    <label class="search">
        <svg><use href="#search"/></svg>
        <input x-ref="search" type="search" x-model="query" placeholder="Search exercises or equipment" aria-label="Find exercise"
            maxlength="255" autocomplete="off" @input="resetSearch()" @keydown.enter.prevent="selectFirst()" @keydown.escape="picking = false">
    </label>
    <div class="filters">
        <template x-for="option in ['All','Recent','Mine']">
            <button :aria-pressed="filter === option" @click="setFilter(option)" x-text="option"></button>
        </template>
        <label class="muscles" :class="{selected: isMuscle}">
            <svg><use href="#filter"/></svg>
            <span x-text="isMuscle ? filter : 'Muscle'"></span>
            <select aria-label="Filter by muscle" @change="setFilter($event.target.value)" :value="isMuscle ? filter : 'All'">
                <option value="All">All muscles</option>
                <template x-for="muscle in muscles">
                    <option x-text="muscle" :value="muscle"></option>
                </template>
            </select>
        </label>
    </div>
    <div class="results" x-ref="results">
        <template x-for="item in results.slice(0, limit)" :key="item.id ?? item.localKey">
            <button class="exercise" @click="choose(item)" :disabled="conflict">
                <span class="equipment" :data-kind="item.equipment"><svg><use :href="equipmentIcon(item)"/></svg></span>
                <span class="description">
                    <strong x-text="item.name"></strong>
                    <small x-text="description(item)"></small>
                </span>
                <svg class="action"><use :href="existing(item) ? '#tick' : '#plus'"/></svg>
            </button>
        </template>
        <button class="custom" x-show="results.length > limit" @click="limit += 50">Show more exercises</button>
        <p class="hint" x-show="!results.length" x-text="noResults"></p>
        <button class="custom" x-show="canCreate" @click="createExercise()" :disabled="conflict">
            <svg><use href="#plus"/></svg><span x-text="'Create “' + query.trim() + '”'"></span>
        </button>
    </div>
    <button class="offline-info" @click="$refs.sync.showModal()">
        <svg><use href="#phone"/></svg><span x-text="offlineReady ? 'Ready for offline use' : 'Set up offline use'"></span>
        <svg><use href="#arrow"/></svg>
    </button>
</aside>
