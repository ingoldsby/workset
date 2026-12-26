<?php

use App\Livewire\History\SessionHistory;
use App\Models\Exercise;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Livewire;

describe('Workout history', function (): void {
    it('lists, searches and displays personal and catalogue sets in the logged order', function (): void {
        $user = User::factory()->create();
        $exercise = Exercise::factory()->create(['name' => 'Dumbbell press']);

        $response = $this->actingAs($user)->postJson(route('quickWorkouts.store'), [
            'userId' => $user->id,
            'clientId' => (string) Str::uuid(),
            'startedAt' => now()->subMinutes(40)->toISOString(),
            'completedAt' => now()->toISOString(),
            'exercises' => [
                ['id' => $exercise->id, 'name' => $exercise->name, 'sets' => [
                    ['weight' => 25.5, 'reps' => 15],
                    ['weight' => 30, 'reps' => 10],
                ]],
                ['name' => 'Pike push-up', 'sets' => [['reps' => 14]]],
            ],
        ])->assertCreated();

        $details = route('history.show', $response->json('sessionId'));

        $this->get(route('history.index'))->assertOk()
            ->assertSee($details)
            ->assertSeeText(['2 exercises', '3 sets', 'Dumbbell press, Pike push-up']);

        Livewire::test(SessionHistory::class)
            ->set('search', 'press')->assertSee($details)
            ->set('search', 'Pike')->assertSee($details)
            ->set('search', 'Squat')->assertDontSee($details);

        $this->get($details)->assertOk()
            ->assertSeeTextInOrder(['Dumbbell press', '25.50kg', '15', '30.00kg', '10', 'Pike push-up', '14']);

        $this->actingAs(User::factory()->create())->get($details)->assertForbidden();
        Livewire::test(SessionHistory::class)->set('search', 'Pike')->assertDontSee($details);
    });
});
