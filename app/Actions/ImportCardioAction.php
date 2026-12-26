<?php

namespace App\Actions;

use App\Enums\CardioType;
use App\Models\CardioEntry;
use App\Models\User;
use App\Services\TcxActivityReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportCardioAction
{
    public function __construct(private TcxActivityReader $reader) {}

    public function execute(User $user, UploadedFile $file, ?CardioType $type, ?string $sessionId): CardioEntry
    {
        $activity = $this->reader->read($file->get(), $type);

        return DB::transaction(function () use ($user, $activity, $sessionId): CardioEntry {
            $session = $sessionId
                ? $user->trainingSessions()->whereNotNull('started_at')->findOrFail($sessionId)
                : null;

            $start = $activity['startedAt'];
            $entry = $user->cardioEntries()->firstOrCreate(['tcx_started_at' => $start], [
                'cardio_type' => $activity['type'],
                'entry_date' => $start->toDateString(),
                'duration_seconds' => $activity['duration'],
                'distance' => $activity['kilometres'],
                'distance_unit' => 'km',
                'calories_burned' => $activity['calories'],
                'avg_heart_rate' => $activity['averageBpm'],
                'max_heart_rate' => $activity['maxBpm'],
            ]);

            if (! $entry->wasRecentlyCreated) {
                if (! $entry->trainingSession) {
                    throw ValidationException::withMessages([
                        'activity' => __('This activity has already been imported into a deleted workout.'),
                    ]);
                }

                return $entry;
            }

            $session ??= $user->trainingSessions()->create([
                'scheduled_date' => $start->toDateString(),
                'logged_by' => $user->id,
                'started_at' => $start,
                'completed_at' => $start->addSeconds($activity['duration']),
            ]);

            $entry->trainingSession()->associate($session)->save();

            return $entry;
        });
    }
}
