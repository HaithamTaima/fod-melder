<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'type' => 'fod',
            'priority' => 'high',
            'latitude' => 51.2895123,
            'longitude' => 6.7668456,
            'description' => 'Schraube auf Rollweg B',
        ], $overrides);
    }

    public function test_employee_creates_report_with_photo(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/meldungen', $this->validData([
            'photo' => UploadedFile::fake()->image('fod.jpg', 800, 600),
            'status' => 'resolved',
            'user_id' => 999,
        ]));

        $report = Report::sole();
        $response->assertRedirect("/meldungen/{$report->id}");

        // Status und Melder setzt der Server, nicht das Formular.
        $this->assertSame(ReportStatus::Open, $report->status);
        $this->assertSame($user->id, $report->user_id);
        $this->assertEqualsWithDelta(51.2895123, $report->latitude, 0.0000001);
        Storage::disk('local')->assertExists($report->photo_path);
        $this->assertStringNotContainsString('fod.jpg', $report->photo_path);
    }

    public function test_report_needs_valid_fields(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/meldungen', ['type' => 'ufo', 'priority' => 'egal'])
            ->assertSessionHasErrors(['type', 'priority', 'latitude', 'longitude', 'description']);

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_location_must_be_on_the_airport(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/meldungen', $this->validData(['latitude' => 52.52, 'longitude' => 13.40]))
            ->assertSessionHasErrors(['latitude', 'longitude']);
    }

    public function test_only_real_small_images_are_accepted(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $files = [
            UploadedFile::fake()->create('bericht.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->create('bild.svg', 5, 'image/svg+xml'),
            UploadedFile::fake()->create('shell.php.jpg', 5, 'text/x-php'),
            UploadedFile::fake()->image('riesig.jpg')->size(6000),
        ];

        foreach ($files as $file) {
            $this->actingAs($user)
                ->post('/meldungen', $this->validData(['photo' => $file]))
                ->assertSessionHasErrors('photo');
        }

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_map_data_returns_json_and_can_hide_resolved(): void
    {
        $user = User::factory()->create();
        Report::factory()->create(['description' => 'Offene Meldung']);
        $done = Report::factory()->create(['description' => 'Fertige Meldung']);
        $done->status = ReportStatus::Resolved;
        $done->save();

        $this->actingAs($user)->getJson('/karte/daten')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonStructure([['id', 'lat', 'lng', 'type', 'priority', 'status', 'weight', 'url']]);

        $this->actingAs($user)->getJson('/karte/daten?hide_resolved=1')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.description', 'Offene Meldung');
    }

    public function test_photo_is_private(): void
    {
        Storage::fake('local');
        $report = Report::factory()->create();
        $report->photo_path = UploadedFile::fake()->image('a.jpg')->store('reports', 'local');
        $report->save();

        $this->get("/meldungen/{$report->id}/foto")->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get("/meldungen/{$report->id}/foto")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_employee_cannot_change_status_or_open_dashboard(): void
    {
        $employee = User::factory()->create();
        $report = Report::factory()->create();

        $this->actingAs($employee)->patch("/meldungen/{$report->id}/status", ['status' => 'resolved'])->assertForbidden();
        $this->actingAs($employee)->get('/leitung')->assertForbidden();
        $this->actingAs($employee)->get("/meldungen/{$report->id}")->assertOk()->assertDontSee('Status ändern');

        $this->assertSame(ReportStatus::Open, $report->fresh()->status);
    }

    public function test_manager_changes_status_and_filters_dashboard(): void
    {
        $manager = User::factory()->manager()->create();
        $report = Report::factory()->create(['type' => 'fod', 'description' => 'Fremdkörper Alpha']);
        Report::factory()->create(['type' => 'damage', 'description' => 'Schaden Beta']);

        $this->actingAs($manager)->get('/leitung?type=fod')
            ->assertOk()->assertSee('Fremdkörper Alpha')->assertDontSee('Schaden Beta');

        $this->actingAs($manager)->patch("/meldungen/{$report->id}/status", ['status' => 'resolved'])
            ->assertRedirect()->assertSessionHas('success');

        $report->refresh();
        $this->assertSame(ReportStatus::Resolved, $report->status);
        $this->assertNotNull($report->resolved_at);

        $this->actingAs($manager)->patch("/meldungen/{$report->id}/status", ['status' => 'kaputt'])->assertSessionHasErrors('status');
    }

    public function test_reports_are_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 10) as $i) {
            $this->actingAs($user)->post('/meldungen', $this->validData())->assertRedirect();
        }

        $this->actingAs($user)->post('/meldungen', $this->validData())->assertStatus(429);
    }
}
