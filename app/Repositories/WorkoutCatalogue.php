<?php

namespace App\Repositories;

use App\Models\Exercise;
use App\Models\MemberExercise;
use App\Models\SessionSet;
use App\Models\User;

class WorkoutCatalogue
{
    public function forUser(User $user): array
    {
        $lastSets = $this->lastSets($user);
        $fields = ['id', 'name', 'equipment', 'primary_muscle'];
        $library = Exercise::query()->get([...$fields, 'aliases']);
        $custom = $user->memberExercises()->get($fields);

        $exercises = $library->concat($custom)
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn (Exercise|MemberExercise $exercise): array => [
                'id' => $exercise->id,
                'name' => $exercise->name,
                'equipment' => $exercise->equipment?->label(),
                'primaryMuscle' => $exercise->primary_muscle->label(),
                'aliases' => $exercise->aliases ?? [],
                'isCustom' => $exercise instanceof MemberExercise,
                'lastSets' => $lastSets[$exercise->id] ?? [],
            ])
            ->values();

        return [
            'exercises' => $exercises,
            'recent' => array_values(array_intersect(array_keys($lastSets), $exercises->pluck('id')->all())),
        ];
    }

    private function lastSets(User $user): array
    {
        $sessions = $user->trainingSessions()
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->latest('id')
            ->limit(20)
            ->with([
                'exercises' => fn ($query) => $query->orderBy('order'),
                'exercises.sets' => fn ($query) => $query->where('skipped', false)
                    ->where('performed_reps', '>', 0)
                    ->orderBy('set_number'),
            ])
            ->get();

        $result = [];
        foreach ($sessions as $session) {
            foreach ($session->exercises as $exercise) {
                $id = $exercise->exercise_id ?? $exercise->member_exercise_id;

                if (! $id || isset($result[$id]) || $exercise->sets->isEmpty()) {
                    continue;
                }

                $result[$id] = $exercise->sets->map(fn (SessionSet $set): array => [
                    'reps' => $set->performed_reps,
                    'weight' => $set->performed_weight === null ? null : (float) $set->performed_weight,
                ])->all();
            }
        }

        return $result;
    }
}
