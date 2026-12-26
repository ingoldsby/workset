<?php

use App\Livewire\History\SessionHistory;
use App\Models\CardioEntry;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

describe('TCX activity import', function (): void {
    beforeEach(function (): void {
        $this->travelTo(now()->setDate(2026, 3, 20));
        $this->user = User::factory()->create();
        $this->xml = <<<'XML'
            <TrainingCenterDatabase xmlns="http://www.garmin.com/xmlschemas/TrainingCenterDatabase/v2">
                <Activities>
                    <Activity Sport="Biking">
                        <Id>2026-03-16T17:52:00Z</Id>
                        <Lap StartTime="2026-03-16T17:52:00.000Z">
                            <TotalTimeSeconds>600</TotalTimeSeconds>
                            <DistanceMeters>2200</DistanceMeters>
                            <Calories>50</Calories>
                            <AverageHeartRateBpm><Value>120</Value></AverageHeartRateBpm>
                            <MaximumHeartRateBpm><Value>140</Value></MaximumHeartRateBpm>
                        </Lap>
                        <Lap StartTime="2026-03-16T18:02:00Z">
                            <TotalTimeSeconds>300.25</TotalTimeSeconds>
                            <DistanceMeters>950</DistanceMeters>
                            <Calories>30</Calories>
                            <AverageHeartRateBpm><Value>150</Value></AverageHeartRateBpm>
                            <MaximumHeartRateBpm><Value>179</Value></MaximumHeartRateBpm>
                        </Lap>
                    </Activity>
                </Activities>
            </TrainingCenterDatabase>
            XML;
        $this->upload = fn (string $xml): UploadedFile => UploadedFile::fake()->createWithContent('ride.tcx', $xml);
    });

    it('requires authentication to browse workouts or upload files', function (): void {
        $this->get(route('cardioImport.create'))->assertRedirectToRoute('login');
        $this->post(route('cardioImport.store'), ['activity' => ($this->upload)($this->xml)])
            ->assertRedirectToRoute('login');

        $this->assertDatabaseCount('cardio_entries', 0);
    });

    it('combines lap summaries and deduplicates each person’s activity by start time', function (): void {
        config(['app.timezone' => 'Australia/Brisbane']);
        $this->actingAs($this->user)->get(route('history.index'))->assertSee(route('cardioImport.create'));

        $response = $this->post(route('cardioImport.store'), ['activity' => ($this->upload)($this->xml)]);
        $response->assertSessionHasNoErrors();
        $entry = CardioEntry::sole();
        $session = TrainingSession::sole();

        $response->assertRedirectToRoute('history.show', $session);
        expect($session->user_id)->toBe($this->user->id)
            ->and($session->started_at->format('Y-m-d H:i:s'))->toBe('2026-03-17 03:52:00')
            ->and($session->completed_at->format('H:i:s'))->toBe('04:07:00')
            ->and($entry->training_session_id)->toBe($session->id)
            ->and($entry->user_id)->toBe($this->user->id)
            ->and($entry->duration_seconds)->toBe(900)
            ->and($entry->distance)->toBe('3.15')
            ->and($entry->avg_heart_rate)->toBe(130)
            ->and($entry->max_heart_rate)->toBe(179)
            ->and($entry->calories_burned)->toBe(80);

        $this->get(route('history.show', $session))
            ->assertOk()
            ->assertSeeText(['Cardio activity imported.', 'Cycling', '3.15 km', 'Peak 179 bpm']);

        Livewire::test(SessionHistory::class)->set('search', 'Cycling')
            ->assertSee('3.15 km')
            ->set('search', 'Walking')->assertDontSee('3.15 km');

        $this->post(route('cardioImport.store'), ['activity' => ($this->upload)($this->xml)])
            ->assertRedirectToRoute('history.show', $session)
            ->assertSessionHas('cardioStatus', 'This activity is already in your history. No changes were made.');

        $this->assertDatabaseCount('cardio_entries', 1);
        $this->assertDatabaseCount('training_sessions', 1);

        $anotherUser = User::factory()->create();
        $this->actingAs($anotherUser)->post(route('cardioImport.store'), [
            'activity' => ($this->upload)($this->xml),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cardio_entries', ['user_id' => $anotherUser->id, 'distance' => 3.15]);
        $this->assertDatabaseCount('training_sessions', 2);
    });

    it('can link a sparse export to a selected workout without changing its times', function (): void {
        $session = TrainingSession::factory()->completed()->create(['user_id' => $this->user->id, 'session_plan_id' => null]);

        $this->actingAs($this->user)
            ->get(route('cardioImport.create', ['sessionId' => $session->id]))
            ->assertOk()
            ->assertSee('value="'.$session->id.'" selected', false);

        $xml = '<TrainingCenterDatabase><Activities><Activity Sport="Other"><Id>2026-03-13T10:00:00+10:00</Id>'.
            '<Lap><TotalTimeSeconds>90</TotalTimeSeconds></Lap></Activity></Activities></TrainingCenterDatabase>';
        $this->post(route('cardioImport.store'), ['activity' => ($this->upload)($xml)])
            ->assertSessionHasErrors('cardioType');

        $this->post(route('cardioImport.store'), [
            'activity' => ($this->upload)($xml),
            'cardioType' => 'rowing',
            'sessionId' => $session->id,
        ])->assertRedirectToRoute('history.show', $session);

        $this->assertDatabaseCount('training_sessions', 1);
        $this->assertDatabaseHas('cardio_entries', [
            'training_session_id' => $session->id,
            'cardio_type' => 'rowing',
            'duration_seconds' => 90,
            'distance' => null,
            'avg_heart_rate' => null,
        ]);
        expect($session->fresh()->completed_at->timestamp)->toBe($session->completed_at->timestamp);
    });

    it('prevents linking to somebody else’s workout', function (): void {
        $other = TrainingSession::factory()->completed()->create(['session_plan_id' => null]);
        $this->actingAs($this->user)->get(route('cardioImport.create'))->assertDontSee($other->id);

        $this->post(route('cardioImport.store'), [
            'activity' => ($this->upload)($this->xml),
            'sessionId' => $other->id,
        ])->assertNotFound();

        $this->assertDatabaseCount('cardio_entries', 0);
    });

    it('rejects unsafe or invalid files without a partial workout', function (string $from, string $to): void {
        $this->actingAs($this->user)->post(route('cardioImport.store'), [
            'activity' => ($this->upload)(str_replace($from, $to, $this->xml)),
        ])->assertSessionHasErrors('activity');

        $this->assertDatabaseCount('cardio_entries', 0);
        $this->assertDatabaseCount('training_sessions', 0);
    })->with([
        'document type' => ['<TrainingCenterDatabase ', '<!DOCTYPE TrainingCenterDatabase><TrainingCenterDatabase '],
        'malformed XML' => ['</Activity>', ''],
        'multiple activities' => ['</Activity>', '</Activity><Activity/>'],
        'invalid time' => ['2026-03-16', '2026-02-31'],
        'missing lap time' => ['<TotalTimeSeconds>600</TotalTimeSeconds>', ''],
        'negative length' => ['>600<', '>-1<'],
        'invalid calories' => ['>50<', '>1e100<'],
        'non-numeric distance' => ['>950<', '>missing<'],
    ]);
});
