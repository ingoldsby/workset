<?php

use App\Livewire\Log\SessionLogger;
use App\Models\MemberExercise;
use App\Models\SessionExercise;
use App\Models\SessionSet;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

describe('Planned session logger', function (): void {
    beforeEach(function (): void {
        $this->member = User::factory()->create();
        $this->session = TrainingSession::factory()->create([
            'user_id' => $this->member->id,
            'session_plan_id' => null,
        ]);
        $this->exercise = SessionExercise::factory()->create(['training_session_id' => $this->session->id]);
        $this->actingAs($this->member);
    });

    it('displays and fills a planned set, then resumes with the next number', function (): void {
        $planned = SessionSet::factory()->create([
            'session_exercise_id' => $this->exercise->id,
            'set_number' => 1,
            'prescribed_reps' => 8,
            'prescribed_weight' => 15.25,
            'prescribed_rpe' => null,
        ]);

        $this->get(route('log.index', $this->session))->assertOk()
            ->assertSee($this->exercise->getExerciseName())
            ->assertSee('Target 8 reps');

        Livewire::test(SessionLogger::class, ['sessionId' => $this->session->id])
            ->call('addSet', $this->exercise->id, ['reps' => '8', 'weight' => '15.25', 'rpe' => ''])
            ->assertHasNoErrors();

        expect($this->session->refresh()->isInProgress())->toBeTrue()
            ->and($planned->refresh()->completedAsPrescribed())->toBeTrue();

        Livewire::test(SessionLogger::class, ['sessionId' => $this->session->id])
            ->assertSee('15.25kg')
            ->call('addSet', $this->exercise->id, ['reps' => 6, 'weight' => ''])
            ->call('completeSession')
            ->assertRedirect(route('history.index'));

        expect($this->session->refresh()->isCompleted())->toBeTrue();
        $this->assertDatabaseHas('session_sets', [
            'session_exercise_id' => $this->exercise->id,
            'set_number' => 2,
            'set_type' => 'normal',
            'performed_reps' => 6,
            'performed_weight' => null,
            'completed' => true,
        ]);
    });

    it('only allows the session owner’s private exercises', function (): void {
        $own = MemberExercise::factory()->create(['user_id' => $this->member->id]);
        $other = MemberExercise::factory()->create();

        $logger = Livewire::test(SessionLogger::class, ['sessionId' => $this->session->id])
            ->call('openExerciseSelector')
            ->assertSee($own->name)
            ->assertDontSee($other->name)
            ->call('selectExercise', $own->id, 'member')
            ->assertSee($own->name)
            ->call('selectExercise', $own->id, 'member')
            ->assertHasErrors('exercise');

        expect(fn () => $logger->call('selectExercise', $other->id, 'member'))->toThrow(ModelNotFoundException::class);

        expect($this->session->exercises()->whereNotNull('member_exercise_id')->sole()->member_exercise_id)->toBe($own->id);
    });

    it('refuses another session’s exercise and rejects empty logs', function (): void {
        $other = SessionExercise::factory()->create();

        $logger = Livewire::test(SessionLogger::class, ['sessionId' => $this->session->id])
            ->call('addSet', $this->exercise->id, ['reps' => 0, 'weight' => -1])
            ->assertHasErrors(['reps', 'weight'])
            ->call('completeSession')
            ->assertHasErrors('session');

        expect(fn () => $logger->call('addSet', $other->id, ['reps' => 10]))->toThrow(ModelNotFoundException::class);

        $this->assertDatabaseCount('session_sets', 0);
        expect($this->session->refresh()->isPending())->toBeTrue();
    });

    it('denies access to another member’s session', function (): void {
        Livewire::actingAs(User::factory()->create())
            ->test(SessionLogger::class, ['sessionId' => $this->session->id])
            ->assertForbidden();
    });
});
