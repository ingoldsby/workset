<?php

use App\Livewire\Today\PlannedSessionCard;
use App\Models\SessionExercise;
use App\Models\SessionSet;
use App\Models\TrainingSession;
use App\Models\User;
use Livewire\Livewire;

describe('Workout navigation', function (): void {
    beforeEach(function (): void {
        $this->withoutVite();
        $this->member = User::factory()->create();
        $this->actingAs($this->member);
    });

    it('opens the workout log without creating a session for a visit', function (): void {
        $this->get('/')->assertRedirect(route('log.index'));
        $this->get(route('dashboard'))->assertRedirect(route('log.index'));
        $this->get(route('log.index'))
            ->assertOk()
            ->assertSee('data-endpoint="'.route('quickWorkouts.index', absolute: false).'"', false)
            ->assertSeeText(['Exercise library', 'Weight (kg)', 'Reps', 'Add set'])
            ->assertSee(route('cardioImport.create', absolute: false));
        $this->get(route('today.index'))->assertOk()->assertSeeText('Log workout');
        $this->assertDatabaseCount('training_sessions', 0);
    });

    it('opens the correct member’s scheduled session from Today', function (): void {
        TrainingSession::factory()->create(['scheduled_date' => today(), 'completed_at' => null]);
        $session = TrainingSession::factory()->create([
            'user_id' => $this->member->id,
            'scheduled_date' => today(),
            'completed_at' => null,
        ]);
        $exercise = SessionExercise::factory()->create(['training_session_id' => $session->id]);
        SessionSet::factory()->count(2)->create(['session_exercise_id' => $exercise->id]);

        Livewire::test(PlannedSessionCard::class)
            ->assertSeeText($exercise->getExerciseName())
            ->assertSeeText('2 sets')
            ->call('startSession')
            ->assertRedirect(route('log.index', $session->id));
    });
});
