const clean = value => value.toLowerCase().replace(/[-_]/g, ' ').trim();

export function findExercises(exercises, recent, query, filter) {
    const words = clean(query).split(/\s+/);
    const items = exercises.filter(exercise => {
        if (filter === 'Recent' && !recent.includes(exercise.id ?? exercise.localKey)) return false;
        if (filter === 'Mine' && !exercise.isCustom) return false;
        if (!['All', 'Recent', 'Mine'].includes(filter) && exercise.primaryMuscle !== filter) return false;

        const search = clean([exercise.name, exercise.equipment, exercise.primaryMuscle,
            ...exercise.aliases].join(' '));
        return words.every(word => search.includes(word));
    });
    const rank = exercise => {
        const index = recent.indexOf(exercise.id ?? exercise.localKey);
        if (clean(query) && clean(exercise.name).startsWith(clean(query))) return -1;
        return index < 0 ? recent.length : index;
    };

    return items.sort((a, b) => rank(a) - rank(b));
}

export function finishWorkout(userId, draft) {
    return {
        userId,
        clientId: draft.clientId,
        startedAt: draft.startedAt,
        completedAt: new Date().toISOString(),
        exercises: draft.exercises.map(({id, name, sets}) => ({
            id, name,
            sets: sets.map(({weight, reps}) => ({
                reps: Number(reps),
                weight: weight === '' ? null : Number(String(weight).replace(',', '.')),
            })),
        })),
    };
}

export function duration(startedAt, now) {
    if (!startedAt) return '00:00';
    const elapsed = Math.max(0, Math.floor((now - Date.parse(startedAt)) / 1000));
    const units = [Math.floor(elapsed / 60) % 60, elapsed % 60];
    if (elapsed >= 3600) units.unshift(Math.floor(elapsed / 3600));
    return units.map(unit => String(unit).padStart(2, '0')).join(':');
}

// Make yesterday's exercises available for another offline workout before the first upload.
export function includePending(library, queue) {
    if (!queue.length) return library;
    const exercises = new Map(library.exercises.map(item => [item.id, item]));
    const recent = new Set();
    const latest = [...queue].sort((a, b) => b.completedAt.localeCompare(a.completedAt));
    for (const workout of latest) {
        for (const {id, name, sets} of workout.exercises) {
            const key = id ?? 'local-' + name.toLowerCase();
            if (recent.has(key)) continue;
            const item = exercises.get(key) ?? {id, name, isCustom: true, aliases: [], localKey: key};
            exercises.set(key, {...item, lastSets: sets});
            recent.add(key);
        }
    }
    return {exercises: [...exercises.values()], recent: [...new Set([...recent, ...library.recent])]};
}
