<?php

namespace App\Livewire\Log;

use App\Enums\SetType;
use App\Models\Exercise;
use App\Models\MemberExercise;
use App\Models\TrainingSession;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SessionLogger extends Component
{
    #[Locked]
    public string $sessionId;

    public int $restTimerSeconds = 0;

    public bool $timerActive = false;

    public bool $showExerciseSelector = false;

    public string $exerciseSearch = '';

    public function mount(string $sessionId): void
    {
        $this->sessionId = $sessionId;
        if ($this->session()->isCompleted()) {
            $this->redirect(route('history.show', $sessionId));
        }
    }

    private function session(bool $forUpdate = false): TrainingSession
    {
        $session = TrainingSession::query()
            ->when($forUpdate, fn ($query) => $query->lockForUpdate())
            ->findOrFail($this->sessionId);

        $this->authorize('update', $session);
        abort_if($forUpdate && $session->isCompleted(), 409, 'This session is already complete.');

        return $session;
    }

    public function openExerciseSelector(): void
    {
        $this->showExerciseSelector = true;
    }

    public function closeExerciseSelector(): void
    {
        $this->showExerciseSelector = false;
        $this->exerciseSearch = '';
    }

    private function availableExercises(TrainingSession $session): array
    {
        $search = "%{$this->exerciseSearch}%";

        $global = Exercise::query()
            ->where('name', 'like', $search)
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name'])
            ->map(fn (Exercise $exercise): array => [
                'id' => $exercise->id,
                'name' => $exercise->name,
                'type' => 'global',
            ]);

        return MemberExercise::query()
            ->where('user_id', $session->user_id)
            ->where('name', 'like', $search)
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name'])
            ->map(fn (MemberExercise $exercise): array => [
                'id' => $exercise->id,
                'name' => $exercise->name,
                'type' => 'member',
            ])
            ->concat($global)
            ->all();
    }

    public function selectExercise(string $exerciseId, string $exerciseType): void
    {
        DB::transaction(function () use ($exerciseId, $exerciseType): void {
            $session = $this->session(forUpdate: true);

            if ($exerciseType === 'member') {
                MemberExercise::where('user_id', $session->user_id)->findOrFail($exerciseId);
            } else {
                abort_unless($exerciseType === 'global', 422);
                Exercise::findOrFail($exerciseId);
            }

            $key = $exerciseType === 'member' ? 'member_exercise_id' : 'exercise_id';

            if ($session->exercises()->where($key, $exerciseId)->exists()) {
                $this->addError('exercise', __('This exercise has already been added to the session.'));

                return;
            }

            $session->exercises()->create([
                $key => $exerciseId,
                'order' => $session->exercises()->max('order') + 1,
            ]);
        });

        $this->closeExerciseSelector();
    }

    public function addSet(string $sessionExerciseId, array $setData): bool
    {
        $values = validator(array_map(fn ($value) => $value === '' ? null : $value, $setData), [
            'weight' => ['nullable', 'decimal:0,2', 'numeric', 'between:0,9999.99'],
            'reps' => ['required', 'integer', 'between:1,9999'],
            'rpe' => ['nullable', 'integer', 'between:1,10'],
            'restTime' => ['nullable', 'integer', 'between:0,3600'],
        ])->validate();

        DB::transaction(function () use ($sessionExerciseId, $values): void {
            $session = $this->session(forUpdate: true);
            $exercise = $session->exercises()->findOrFail($sessionExerciseId);

            if ($session->isPending()) {
                $session->update(['started_at' => now()]);
            }

            $set = $exercise->sets()->where('completed', false)
                ->where('skipped', false)
                ->whereNull('performed_reps')
                ->whereNotNull('prescribed_reps')
                ->orderBy('set_number')
                ->first();

            $set ??= $exercise->sets()->make([
                'set_type' => SetType::Normal,
                'set_number' => $exercise->sets()->max('set_number') + 1,
            ]);

            $set->fill([
                'performed_weight' => $values['weight'] ?? null,
                'performed_reps' => $values['reps'],
                'performed_rpe' => $values['rpe'] ?? null,
                'completed' => true,
                'completed_at' => now(),
            ]);

            $set->completed_as_prescribed = $set->prescribed_reps === $set->performed_reps
                && $set->prescribed_weight === $set->performed_weight
                && ($set->prescribed_rpe === null || $set->prescribed_rpe === $set->performed_rpe);
            $set->save();
        });

        if (! empty($values['restTime'])) {
            $this->startRestTimer($values['restTime']);
        }

        return true;
    }

    private function startRestTimer(int $seconds): void
    {
        $this->restTimerSeconds = $seconds;
        $this->timerActive = true;
    }

    public function stopRestTimer(): void
    {
        $this->timerActive = false;
        $this->restTimerSeconds = 0;
    }

    public function completeSession(): void
    {
        DB::transaction(function (): void {
            $session = $this->session(forUpdate: true);

            if (! $session->sessionSets()->where('skipped', false)->where('performed_reps', '>', 0)->exists()) {
                $this->addError('session', __('Log at least one set before completing this session.'));

                return;
            }

            $session->update([
                'started_at' => $session->started_at ?? now(),
                'completed_at' => now(),
            ]);

            session()->flash('success', __('Session completed successfully!'));
            $this->redirect(route('history.index'));
        });
    }

    public function render(): View
    {
        $session = $this->session();

        return view('livewire.log.session-logger', [
            'session' => $session,
            'exercises' => $session->exercises()
                ->orderBy('order')
                ->with([
                    'exercise',
                    'memberExercise' => fn ($query) => $query->where('user_id', $session->user_id),
                    'sets' => fn ($query) => $query->orderBy('set_number'),
                ])
                ->get(),
            'availableExercises' => $this->showExerciseSelector ? $this->availableExercises($session) : [],
        ]);
    }
}
