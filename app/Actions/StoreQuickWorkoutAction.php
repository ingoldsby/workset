<?php

namespace App\Actions;

use App\Enums\EquipmentType;
use App\Enums\ExerciseCategory;
use App\Enums\MuscleGroup;
use App\Models\Exercise;
use App\Models\TrainingSession;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StoreQuickWorkoutAction
{
    public function execute(User $user, array $workout): TrainingSession
    {
        return DB::transaction(function () use ($user, $workout): TrainingSession {
            // Serialise uploads from multiple tabs, including first use of a custom name.
            User::query()->lockForUpdate()->findOrFail($user->id);
            $fields = Arr::dot($workout);
            ksort($fields);
            $hash = hash('sha256', json_encode($fields, JSON_THROW_ON_ERROR));
            $existing = $user->trainingSessions()->withTrashed()
                ->where('client_id', $workout['clientId'])->first();

            if ($existing) {
                abort_if($existing->client_payload_hash !== $hash, 409, 'This workout ID was already used with different data.');

                return $existing;
            }

            $startedAt = CarbonImmutable::parse($workout['startedAt'])->setTimezone(config('app.timezone'));
            $session = $user->trainingSessions()->make([
                'logged_by' => $user->id,
                'scheduled_date' => $startedAt->toDateString(),
                'started_at' => $startedAt,
                'completed_at' => CarbonImmutable::parse($workout['completedAt'])->setTimezone(config('app.timezone')),
            ]);
            $session->client_id = $workout['clientId'];
            $session->client_payload_hash = $hash;
            $session->save();

            foreach ($workout['exercises'] as $order => $item) {
                $exercise = $session->exercises()->create([
                    ...$this->resolveExercise($user, $item, $order),
                    'order' => $order,
                ]);

                foreach ($item['sets'] as $index => $set) {
                    $exercise->sets()->create([
                        'set_number' => $index + 1,
                        'performed_reps' => $set['reps'],
                        'performed_weight' => $set['weight'] ?? null,
                        'completed' => true,
                        'completed_at' => $session->completed_at,
                    ]);
                }
            }

            return $session;
        }, 3);
    }

    private function resolveExercise(User $user, array $item, int $order): array
    {
        $id = $item['id'] ?? null;

        if ($id === null) {
            $exercise = $user->memberExercises()->firstOrCreate(['name' => $item['name']], [
                'category' => ExerciseCategory::Strength,
                'primary_muscle' => MuscleGroup::Unspecified,
                'equipment' => EquipmentType::Unspecified,
            ]);

            return ['member_exercise_id' => $exercise->id];
        }

        if (Exercise::whereKey($id)->exists()) {
            return ['exercise_id' => $id];
        }

        if ($user->memberExercises()->whereKey($id)->exists()) {
            return ['member_exercise_id' => $id];
        }

        throw ValidationException::withMessages([
            "exercises.{$order}.id" => 'This exercise is unavailable in your library.',
        ]);
    }
}
