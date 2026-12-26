<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSessionSetRequest;
use App\Models\TrainingSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SessionSetController extends Controller
{
    public function store(StoreSessionSetRequest $request): JsonResponse
    {
        $data = $request->validated();

        return DB::transaction(function () use ($request, $data): JsonResponse {
            $session = TrainingSession::lockForUpdate()->findOrFail($data['training_session_id']);
            abort_unless($session->user_id === $request->user()->id, 403);

            $exercise = $session->exercises()->firstOrCreate([
                'exercise_id' => $data['exercise_id'] ?? null,
                'member_exercise_id' => $data['member_exercise_id'] ?? null,
            ], [
                'order' => $session->exercises()->max('order') + 1,
            ]);

            $set = $exercise->sets()->firstOrNew(['set_number' => $data['set_number']]);
            $replay = $set->exists && ($set->completed || $set->skipped || $set->performed_reps !== null);

            $set->fill([
                'performed_weight' => $data['weight_performed'] ?? null,
                'performed_reps' => $data['reps_performed'] ?? null,
                'performed_rpe' => $data['rpe_performed'] ?? null,
            ]);

            if (isset($data['notes'])) {
                abort_if($exercise->notes !== null && $exercise->notes !== $data['notes'], 409, 'Exercise notes already exist.');
                $exercise->notes = $data['notes'];
            }

            if ($replay) {
                abort_if($set->skipped || $set->isDirty() || $exercise->isDirty(), 409, 'Set already recorded with different data.');
            } else {
                abort_if($session->isCompleted(), 409, 'This session is already complete.');

                $exercise->save();
                $set->completed = true;
                $set->completed_at = now();
                $set->save();
                $set->refresh();

                if ($session->isPending()) {
                    $session->update(['started_at' => now()]);
                }
            }

            return response()->json([
                'id' => $set->id,
                'training_session_id' => $session->id,
                'exercise_id' => $exercise->exercise_id,
                'member_exercise_id' => $exercise->member_exercise_id,
                'set_number' => $set->set_number,
                'weight_performed' => $set->performed_weight === null ? null : (float) $set->performed_weight,
                'reps_performed' => $set->performed_reps,
                'rpe_performed' => $set->performed_rpe,
                'notes' => $exercise->notes,
                'created_at' => $set->created_at,
                'updated_at' => $set->updated_at,
            ], $replay ? 200 : 201);
        }, 3);
    }
}
