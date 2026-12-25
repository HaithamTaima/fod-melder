<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_change_is_written_to_history(): void
    {
        $manager = User::factory()->manager()->create(['name' => 'Lena Leitung']);
        $report = Report::factory()->create();

        $this->actingAs($manager)->patch("/meldungen/{$report->id}/status", [
            'status' => 'in_progress', 'note' => 'Team ist unterwegs',
        ])->assertSessionHas('success');

        $this->actingAs($manager)->patch("/meldungen/{$report->id}/status", ['status' => 'resolved']);

        $this->assertDatabaseHas('report_status_changes', [
            'report_id' => $report->id, 'user_id' => $manager->id,
            'from_status' => 'open', 'to_status' => 'in_progress', 'note' => 'Team ist unterwegs',
        ]);
        $this->assertSame(2, $report->statusChanges()->count());

        $this->actingAs($manager)->get("/meldungen/{$report->id}")
            ->assertOk()
            ->assertSee('Team ist unterwegs')
            ->assertSee('Offen → In Bearbeitung')
            ->assertSee('Lena Leitung');
    }

    public function test_same_status_without_note_adds_no_history(): void
    {
        $manager = User::factory()->manager()->create();
        $report = Report::factory()->create();

        $this->actingAs($manager)->patch("/meldungen/{$report->id}/status", ['status' => 'open'])->assertRedirect();

        $this->assertDatabaseCount('report_status_changes', 0);
    }

    public function test_reopening_clears_resolved_date(): void
    {
        $manager = User::factory()->manager()->create();
        $report = Report::factory()->create();

        $this->actingAs($manager)->patch("/meldungen/{$report->id}/status", ['status' => 'resolved']);
        $this->assertNotNull($report->fresh()->resolved_at);

        $this->actingAs($manager)->patch("/meldungen/{$report->id}/status", ['status' => 'open']);
        $this->assertNull($report->fresh()->resolved_at);
        $this->assertSame(ReportStatus::Open, $report->fresh()->status);
    }

    public function test_employee_sees_only_own_reports_in_my_reports(): void
    {
        $me = User::factory()->create();
        Report::factory()->for($me, 'reporter')->create(['description' => 'Meine Schraube']);
        Report::factory()->create(['description' => 'Fremde Folie']);

        $this->actingAs($me)->get('/meine-meldungen')
            ->assertOk()
            ->assertSee('Meine Schraube')
            ->assertDontSee('Fremde Folie');
    }

    public function test_manager_exports_filtered_csv_safely(): void
    {
        $manager = User::factory()->manager()->create();
        Report::factory()->create(['type' => 'fod', 'description' => '=HYPERLINK("http://boese.example")']);
        Report::factory()->create(['type' => 'damage', 'description' => 'Schlagloch']);

        $response = $this->actingAs($manager)->get('/leitung/export?type=fod');
        $response->assertOk()->assertDownload('meldungen-'.now()->format('Y-m-d').'.csv');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Nr.;Art;Priorität', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Schlagloch', $csv);
    }

    public function test_only_manager_can_export_and_manage_users(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)->get('/leitung/export')->assertForbidden();
        $this->actingAs($employee)->get('/benutzer')->assertForbidden();
        $this->actingAs($employee)->patch("/benutzer/{$employee->id}", ['role' => 'manager'])->assertForbidden();

        $this->assertSame(UserRole::Employee, $employee->fresh()->role);
    }

    public function test_manager_promotes_user_but_not_self(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->create(['name' => 'Max']);

        $this->actingAs($manager)->get('/benutzer')->assertOk()->assertSee('Max');

        $this->actingAs($manager)->patch("/benutzer/{$employee->id}", ['role' => 'manager'])->assertSessionHas('success');
        $this->assertSame(UserRole::Manager, $employee->fresh()->role);

        $this->actingAs($manager)->patch("/benutzer/{$manager->id}", ['role' => 'employee'])->assertSessionHasErrors('role');
        $this->assertSame(UserRole::Manager, $manager->fresh()->role);
    }

    public function test_error_pages_are_german(): void
    {
        $this->actingAs(User::factory()->create())->get('/meldungen/9999')->assertNotFound()->assertSee('Seite nicht gefunden');
        $this->actingAs(User::factory()->create())->get('/leitung')->assertForbidden()->assertSee('Kein Zugriff');
    }
}
