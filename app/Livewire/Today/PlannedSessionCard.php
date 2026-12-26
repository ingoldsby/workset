<?php

namespace App\Livewire\Today;

use App\Models\TrainingSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class PlannedSessionCard extends Component
{
    public ?TrainingSession $plannedSession = null;

    public function mount(): void
    {
        $this->loadPlannedSession();
    }

    public function loadPlannedSession(): void
    {
        $this->plannedSession = TrainingSession::query()
            ->where('user_id', Auth::id())
            ->whereDate('scheduled_date', today())
            ->whereNull('completed_at')
            ->with([
                'exercises.sets',
                'exercises.exercise',
                'exercises.memberExercise',
                'sessionPlan.programDay',
            ])
            ->first();
    }

    public function startSession(): void
    {
        if (! $this->plannedSession) {
            return;
        }

        $this->redirect(route('log.index', ['session' => $this->plannedSession->id]));
    }

    public function render(): View
    {
        return view('livewire.today.planned-session-card');
    }
}
