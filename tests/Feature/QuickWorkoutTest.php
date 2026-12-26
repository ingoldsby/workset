<?php

use App\Enums\EquipmentType;
use App\Enums\MuscleGroup;
use App\Models\Exercise;
use App\Models\MemberExercise;
use App\Models\TrainingSession;
use App\Models\User;
use Database\Seeders\StarterExerciseSeeder;
use Illuminate\Support\Str;

describe('Quick workouts', function (): void {
    beforeEach(function (): void {
        config(['app.timezone' => 'Australia/Brisbane']);
        $this->member = User::factory()->create();
        $this->press = Exercise::factory()->create([
            'name' => 'Bench Press',
            'equipment' => EquipmentType::Barbell,
            'primary_muscle' => MuscleGroup::Chest,
            'aliases' => ['Flat bench'],
        ]);
        $this->workout = [
            'userId' => $this->member->id,
            'clientId' => (string) Str::uuid(),
            'startedAt' => '2026-01-08T23:45:00.000Z',
            'completedAt' => '2026-01-09T00:12:32.000Z',
            'exercises' => [
                [
                    'id' => $this->press->id,
                    'name' => $this->press->name,
                    'sets' => [['reps' => 12, 'weight' => 57.5], ['reps' => 8, 'weight' => 65]],
                ],
                [
                    'id' => null,
                    'name' => 'Wide push-up',
                    'sets' => [['reps' => 15, 'weight' => null], ['reps' => 10]],
                ],
            ],
        ];
    });

    it('requires a session and refuses a queue belonging to a different account', function (): void {
        $this->getJson(route('quickWorkouts.index'))->assertUnauthorized();
        $this->postJson(route('quickWorkouts.store'), $this->workout)->assertUnauthorized();
        $this->actingAs(User::factory()->create())
            ->postJson(route('quickWorkouts.store'), $this->workout)
            ->assertForbidden();
        $this->assertDatabaseCount('training_sessions', 0);
    });

    it('persists performed sets in order using workout times instead of upload time', function (): void {
        $response = $this->actingAs($this->member)
            ->postJson(route('quickWorkouts.store'), $this->workout)
            ->assertCreated()
            ->assertJsonPath('clientId', $this->workout['clientId']);

        $session = TrainingSession::findOrFail($response->json('sessionId'));
        expect($session->user_id)->toBe($this->member->id)
            ->and($session->scheduled_date->toDateString())->toBe('2026-01-09')
            ->and($session->started_at->toDateTimeString())->toBe('2026-01-09 09:45:00')
            ->and($session->completed_at->toDateTimeString())->toBe('2026-01-09 10:12:32')
            ->and($session->sessionSets()->where('completed', true)->count())->toBe(4);

        [$press, $pushUp] = $session->exercises()->orderBy('order')->get();
        expect($press->exercise_id)->toBe($this->press->id)
            ->and($press->sets()->orderBy('set_number')->pluck('performed_weight', 'set_number')->all())
            ->toBe([1 => '57.50', 2 => '65.00'])
            ->and($press->sets()->orderBy('set_number')->pluck('performed_reps')->all())->toBe([12, 8])
            ->and($pushUp->getExerciseName())->toBe('Wide push-up')
            ->and($pushUp->memberExercise->user_id)->toBe($this->member->id)
            ->and($pushUp->sets->pluck('performed_weight')->all())->toBe([null, null]);
    });

    it('acknowledges an identical retry and rejects a conflicting reuse of the same ID', function (): void {
        $route = route('quickWorkouts.store');
        $first = $this->actingAs($this->member)->postJson($route, $this->workout)->assertCreated();
        $this->postJson($route, $this->workout)->assertOk()->assertExactJson($first->json());

        $this->workout['exercises'][0]['sets'] = array_reverse($this->workout['exercises'][0]['sets']);
        $this->postJson($route, $this->workout)->assertConflict();

        $this->assertDatabaseCount('training_sessions', 1);
        $this->assertDatabaseCount('session_exercises', 2);
        $this->assertDatabaseCount('session_sets', 4);
        $this->assertDatabaseCount('member_exercises', 1);
    });

    it('isolates private exercises and returns the latest performed sets even after a late upload', function (): void {
        $this->actingAs($this->member)->postJson(route('quickWorkouts.store'), $this->workout)->assertCreated();
        $custom = $this->member->memberExercises()->sole();
        $older = $this->workout;
        $older['clientId'] = (string) Str::uuid();
        $older['startedAt'] = '2026-01-01T00:00:00Z';
        $older['completedAt'] = '2026-01-01T00:15:00Z';
        $older['exercises'][0]['sets'] = [['reps' => 4, 'weight' => 22]];
        $older['exercises'][1]['id'] = $custom->id;
        $this->postJson(route('quickWorkouts.store'), $older)->assertCreated();

        $catalogue = $this->getJson(route('quickWorkouts.index'))->assertOk();
        $directives = array_map('trim', explode(',', $catalogue->headers->get('Cache-Control')));
        expect($directives)->toContain('no-store', 'private');

        $catalogue->assertJsonPath('userId', $this->member->id)
            ->assertJsonPath('csrfToken', session()->token())
            ->assertJsonPath('recent', [$this->press->id, $custom->id])
            ->assertJsonPath('exercises.0', [
                'id' => $this->press->id,
                'name' => 'Bench Press',
                'equipment' => 'Barbell',
                'primaryMuscle' => 'Chest',
                'aliases' => ['Flat bench'],
                'isCustom' => false,
                'lastSets' => $this->workout['exercises'][0]['sets'],
            ])
            ->assertJsonPath('exercises.1.lastSets', [['reps' => 15, 'weight' => null], ['reps' => 10, 'weight' => null]])
            ->assertJsonPath('exercises.1.isCustom', true);

        $this->actingAs(User::factory()->create())->getJson(route('quickWorkouts.index'))
            ->assertJsonCount(1, 'exercises')
            ->assertJsonPath('exercises.0.lastSets', [])
            ->assertJsonPath('recent', []);
    });

    it('rolls back the whole upload if a later exercise belongs to another account', function (): void {
        $foreign = MemberExercise::factory()->create();
        $this->workout['exercises'][] = ['id' => $foreign->id, 'name' => 'Test', 'sets' => [['reps' => 5]]];
        $this->actingAs($this->member)
            ->postJson(route('quickWorkouts.store'), $this->workout)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('exercises.2.id');

        $this->assertDatabaseCount('training_sessions', 0);
        $this->assertDatabaseCount('session_sets', 0);
        $this->assertDatabaseCount('member_exercises', 1);
    });

    it('rejects invalid workout data', function (string $field, mixed $value): void {
        data_set($this->workout, $field, $value);
        $this->actingAs($this->member)->postJson(route('quickWorkouts.store'), $this->workout)
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('training_sessions', 0);
    })->with([
        'invalid client ID' => ['clientId', 'duplicate'],
        'completion before start' => ['completedAt', '2026-01-01T02:00:00Z'],
        'no exercises' => ['exercises', []],
        'missing custom name' => ['exercises.1.name', '   '],
        'no sets' => ['exercises.0.sets', []],
        'non-numeric reps' => ['exercises.0.sets.0.reps', true],
        'zero reps' => ['exercises.0.sets.0.reps', 0],
        'negative weight' => ['exercises.0.sets.1.weight', -1],
        'too many decimal places' => ['exercises.0.sets.0.weight', 2.512],
    ]);

    it('seeds common exercises without overwriting or duplicating existing entries', function (): void {
        $this->seed(StarterExerciseSeeder::class);
        $this->seed(StarterExerciseSeeder::class);

        expect(Exercise::where('name', 'Bench Press')->sole()->aliases)->toBe(['Flat bench'])
            ->and(Exercise::where('name', 'Romanian Deadlift')->sole()->aliases)->toContain('RDL');
    });
});
