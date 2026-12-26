<form x-ref="sets" x-show="count" @submit.prevent="confirmFinish()">
    <template x-for="(exercise, index) in draft.exercises" :key="exercise.key">
        <article class="panel card" :id="'exercise-' + exercise.key">
            <div class="card-head">
                <span class="equipment" :data-kind="exercise.equipment"><svg><use :href="equipmentIcon(exercise)"/></svg></span>
                <div class="description">
                    <h2 x-text="exercise.name"></h2>
                    <small x-text="description(exercise)"></small>
                </div>
                <button class="icon" type="button" @click="askRemove(exercise)" :aria-label="'Remove ' + exercise.name">
                    <svg><use href="#trash"/></svg>
                </button>
            </div>
            <div class="set-row labels">
                <span>Set</span><span>Previous</span><span>Weight (kg)</span><span>Reps</span>
            </div>
            <template x-for="(set, number) in exercise.sets" :key="set.key">
                <div class="set-row">
                    <b x-text="number + 1"></b>
                    <span class="previous" x-text="previous(exercise, number)"></span>
                    <input type="text" inputmode="decimal" placeholder="—" pattern="[0-9]{1,4}([.,][0-9]{1,2})?"
                        title="Optional weight in kg, up to 9999.99" :aria-label="exercise.name + ' set ' + (number + 1) + ' weight in kg'"
                        x-model="set.weight" @input="persist()" @focus="$el.select()" :disabled="conflict">
                    <input type="text" inputmode="numeric" placeholder="—" required pattern="[1-9][0-9]{0,3}"
                        title="Enter 1 to 9999 reps" :aria-label="exercise.name + ' set ' + (number + 1) + ' reps'"
                        x-model="set.reps" @input="persist()" @focus="$el.select()" :disabled="conflict">
                    <button type="button" class="icon" @click="removeSet(exercise, number)" :aria-label="'Remove set ' + (number + 1) + ' of ' + exercise.name" :disabled="conflict">
                        <svg><use href="#close"/></svg>
                    </button>
                </div>
            </template>
            <button type="button" class="add-set" @click="addSet(exercise)" :disabled="exercise.sets.length >= 100 || conflict">
                <svg><use href="#plus"/></svg> Add set
            </button>
        </article>
    </template>
</form>
