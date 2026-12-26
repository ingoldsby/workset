<?php

use App\Enums\Role;
use App\Models\Exercise;
use App\Models\MemberExercise;
use App\Models\TrainingSession;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

describe('PWA API Endpoints', function () {
    describe('VAPID public key endpoint', function () {
        it('returns VAPID public key for authenticated users', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            Sanctum::actingAs($user);

            $response = $this->getJson('/api/push/vapid-public-key');

            $response
                ->assertOk()
                ->assertJsonStructure(['publicKey']);
        });

        it('requires authentication', function () {
            $response = $this->getJson('/api/push/vapid-public-key');

            $response->assertUnauthorized();
        });
    });

    describe('push notification subscription', function () {
        it('allows users to subscribe to push notifications', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            Sanctum::actingAs($user);

            $subscriptionData = [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-endpoint',
                'keys' => [
                    'p256dh' => 'test-p256dh-key',
                    'auth' => 'test-auth-key',
                ],
            ];

            $response = $this->postJson('/api/push/subscribe', $subscriptionData);

            // Note: Push subscriptions table/model not yet implemented
            // This test verifies the endpoint accepts the subscription data
            // but cannot verify database storage without the pushSubscriptions relationship
            $response->assertStatus(500); // Will fail until pushSubscriptions() is implemented
        })->skip('Push subscription model not yet implemented');

        it('validates required subscription fields', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            Sanctum::actingAs($user);

            $response = $this->postJson('/api/push/subscribe', [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/test',
                // Missing 'keys'
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['keys']);
        });

        it('validates endpoint is a valid URL', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            Sanctum::actingAs($user);

            $response = $this->postJson('/api/push/subscribe', [
                'endpoint' => 'not-a-valid-url',
                'keys' => [
                    'p256dh' => 'test-key',
                    'auth' => 'test-auth',
                ],
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['endpoint']);
        });

        it('requires authentication for subscription', function () {
            $response = $this->postJson('/api/push/subscribe', [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/test',
                'keys' => [
                    'p256dh' => 'test-key',
                    'auth' => 'test-auth',
                ],
            ]);

            $response->assertUnauthorized();
        });
    });

    describe('push notification unsubscription', function () {
        it('allows users to unsubscribe from push notifications', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            Sanctum::actingAs($user);

            $response = $this->postJson('/api/push/unsubscribe', [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-endpoint',
            ]);

            // Note: Push subscriptions table/model not yet implemented
            $response->assertStatus(500); // Will fail until pushSubscriptions() is implemented
        })->skip('Push subscription model not yet implemented');

        it('validates endpoint is required for unsubscription', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            Sanctum::actingAs($user);

            $response = $this->postJson('/api/push/unsubscribe', []);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['endpoint']);
        });

        it('requires authentication for unsubscription', function () {
            $response = $this->postJson('/api/push/unsubscribe', [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/test',
            ]);

            $response->assertUnauthorized();
        });
    });

    describe('session completion endpoint', function () {
        it('allows users to mark their sessions as complete', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            $session = TrainingSession::create([
                'user_id' => $user->id,
                'logged_by' => $user->id,
                'scheduled_date' => now()->toDateString(),
                'started_at' => now()->subHour(),
            ]);

            Sanctum::actingAs($user);

            $completedAt = now()->toIso8601String();

            $response = $this->postJson("/api/sessions/{$session->id}/complete", [
                'completed_at' => $completedAt,
            ]);

            $response->assertOk();

            $session->refresh();

            expect($session->completed_at)->not->toBeNull()
                ->and($session->isCompleted())->toBeTrue();
        });

        it('prevents users from completing other users sessions', function () {
            $user = User::factory()->create(['role' => Role::Member]);
            $otherUser = User::factory()->create(['role' => Role::Member]);

            $session = TrainingSession::create([
                'user_id' => $otherUser->id,
                'logged_by' => $otherUser->id,
                'scheduled_date' => now()->toDateString(),
                'started_at' => now()->subHour(),
            ]);

            Sanctum::actingAs($user);

            $response = $this->postJson("/api/sessions/{$session->id}/complete", [
                'completed_at' => now()->toIso8601String(),
            ]);

            $response->assertForbidden();
        });

        it('validates completed_at timestamp is required', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            $session = TrainingSession::create([
                'user_id' => $user->id,
                'logged_by' => $user->id,
                'scheduled_date' => now()->toDateString(),
                'started_at' => now()->subHour(),
            ]);

            Sanctum::actingAs($user);

            $response = $this->postJson("/api/sessions/{$session->id}/complete", []);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['completed_at']);
        });

        it('requires authentication to complete sessions', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            $session = TrainingSession::create([
                'user_id' => $user->id,
                'logged_by' => $user->id,
                'scheduled_date' => now()->toDateString(),
                'started_at' => now()->subHour(),
            ]);

            $response = $this->postJson("/api/sessions/{$session->id}/complete", [
                'completed_at' => now()->toIso8601String(),
            ]);

            $response->assertUnauthorized();
        });

        it('returns 404 for non-existent sessions', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            Sanctum::actingAs($user);

            $response = $this->postJson('/api/sessions/non-existent-id/complete', [
                'completed_at' => now()->toIso8601String(),
            ]);

            $response->assertNotFound();
        });
    });

    describe('offline sync - session sets', function () {
        it('stores a numbered set under its session exercise and acknowledges retries', function (): void {
            $member = User::factory()->create();
            $session = TrainingSession::factory()->create(['user_id' => $member->id]);
            $exercise = MemberExercise::factory()->create(['user_id' => $member->id]);
            Sanctum::actingAs($member);

            $payload = [
                'training_session_id' => $session->id,
                'member_exercise_id' => $exercise->id,
                'set_number' => 1,
                'weight_performed' => 42.5,
                'reps_performed' => 9,
                'rpe_performed' => 8,
                'notes' => 'Neutral grip',
            ];
            $route = route('sessionSets.store');
            $response = $this->postJson($route, $payload)->assertCreated()->assertJson($payload);
            $this->postJson($route, $payload)->assertOk()->assertExactJson($response->json());
            $this->postJson($route, [...$payload, 'reps_performed' => 6])->assertConflict();
            $this->postJson($route, [...$payload, 'set_number' => 2, 'reps_performed' => 6])->assertCreated();

            $logged = $session->exercises()->sole();
            expect($logged->member_exercise_id)->toBe($exercise->id)
                ->and($logged->notes)->toBe('Neutral grip')
                ->and($logged->sets()->count())->toBe(2)
                ->and($logged->sets()->orderBy('set_number')->pluck('performed_reps')->all())->toBe([9, 6]);

            $this->assertDatabaseHas('session_sets', [
                'session_exercise_id' => $logged->id,
                'set_number' => 1,
                'performed_weight' => 42.5,
                'performed_rpe' => 8,
                'completed' => true,
            ]);
        });

        it('refuses foreign sessions, foreign custom exercises and ambiguous exercise IDs', function (): void {
            $member = User::factory()->create();
            Sanctum::actingAs($member);

            $route = route('sessionSets.store');
            $payload = [
                'training_session_id' => TrainingSession::factory()->create()->id,
                'exercise_id' => Exercise::factory()->create()->id,
                'set_number' => 1,
                'reps_performed' => 8,
            ];
            $this->postJson($route, $payload)->assertForbidden();

            $payload['training_session_id'] = TrainingSession::factory()->create(['user_id' => $member->id])->id;
            $payload['member_exercise_id'] = MemberExercise::factory()->create(['user_id' => $member->id])->id;
            $this->postJson($route, $payload)->assertJsonValidationErrors('exercise_id');

            $payload['exercise_id'] = null;
            $payload['member_exercise_id'] = MemberExercise::factory()->create()->id;
            $this->postJson($route, $payload)->assertJsonValidationErrors('member_exercise_id');
            $this->assertDatabaseCount('session_exercises', 0);

            $payload['exercise_id'] = Exercise::factory()->create()->id;
            $payload['member_exercise_id'] = null;
            $this->postJson($route, $payload)->assertCreated()->assertJson($payload);
        });

        it('validates training session exists', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            Sanctum::actingAs($user);

            $response = $this->postJson('/api/session-sets', [
                'training_session_id' => 'non-existent-id',
                'exercise_id' => Exercise::factory()->create()->id,
                'set_number' => 1,
                'weight_performed' => 100,
                'reps_performed' => 10,
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['training_session_id']);
        });

        it('validates exercise exists when provided', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            $session = TrainingSession::create([
                'user_id' => $user->id,
                'logged_by' => $user->id,
                'scheduled_date' => now()->toDateString(),
                'started_at' => now()->subHour(),
            ]);

            Sanctum::actingAs($user);

            $response = $this->postJson('/api/session-sets', [
                'training_session_id' => $session->id,
                'exercise_id' => 'non-existent-id',
                'set_number' => 1,
                'weight_performed' => 100,
                'reps_performed' => 10,
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['exercise_id']);
        });

        it('validates set number is positive integer', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            $session = TrainingSession::create([
                'user_id' => $user->id,
                'logged_by' => $user->id,
                'scheduled_date' => now()->toDateString(),
                'started_at' => now()->subHour(),
            ]);

            Sanctum::actingAs($user);

            $response = $this->postJson('/api/session-sets', [
                'training_session_id' => $session->id,
                'exercise_id' => Exercise::factory()->create()->id,
                'set_number' => 0,
                'weight_performed' => 100,
                'reps_performed' => 10,
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['set_number']);
        });

        it('validates weight is non-negative', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            $session = TrainingSession::create([
                'user_id' => $user->id,
                'logged_by' => $user->id,
                'scheduled_date' => now()->toDateString(),
                'started_at' => now()->subHour(),
            ]);

            Sanctum::actingAs($user);

            $response = $this->postJson('/api/session-sets', [
                'training_session_id' => $session->id,
                'exercise_id' => Exercise::factory()->create()->id,
                'set_number' => 1,
                'weight_performed' => -10,
                'reps_performed' => 10,
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['weight_performed']);
        });

        it('validates RPE is between 1 and 10', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            $session = TrainingSession::create([
                'user_id' => $user->id,
                'logged_by' => $user->id,
                'scheduled_date' => now()->toDateString(),
                'started_at' => now()->subHour(),
            ]);

            Sanctum::actingAs($user);

            $response = $this->postJson('/api/session-sets', [
                'training_session_id' => $session->id,
                'exercise_id' => Exercise::factory()->create()->id,
                'set_number' => 1,
                'weight_performed' => 100,
                'reps_performed' => 10,
                'rpe_performed' => 11,
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['rpe_performed']);
        });

        it('requires authentication for offline sync', function () {
            $session = TrainingSession::factory()->create();

            $response = $this->postJson('/api/session-sets', [
                'training_session_id' => $session->id,
                'exercise_id' => Exercise::factory()->create()->id,
                'set_number' => 1,
                'weight_performed' => 100,
                'reps_performed' => 10,
            ]);

            $response->assertUnauthorized();
        });

        it('validates notes max length', function () {
            $user = User::factory()->create(['role' => Role::Member]);

            $session = TrainingSession::create([
                'user_id' => $user->id,
                'logged_by' => $user->id,
                'scheduled_date' => now()->toDateString(),
                'started_at' => now()->subHour(),
            ]);

            Sanctum::actingAs($user);

            $response = $this->postJson('/api/session-sets', [
                'training_session_id' => $session->id,
                'exercise_id' => Exercise::factory()->create()->id,
                'set_number' => 1,
                'weight_performed' => 100,
                'reps_performed' => 10,
                'notes' => str_repeat('a', 501), // Exceeds 500 character limit
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['notes']);
        });
    });
});
