<?php

namespace Database\Seeders;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Demo-Daten: zwei Konten und einige Meldungen rund um das Vorfeld.
    public function run(): void
    {
        $manager = User::factory()->manager()->create([
            'name' => 'Lena Leitung',
            'email' => 'leitung@fod.test',
        ]);

        $employees = collect([
            ['name' => 'Max Mitarbeiter', 'email' => 'mitarbeiter@fod.test'],
            ['name' => 'Sara Vorfeld', 'email' => 'sara@fod.test'],
        ])->map(fn ($data) => User::factory()->create($data));

        $examples = [
            ['fod', 'high', 'Metallschraube auf dem Rollweg, ca. 5 cm lang.'],
            ['fod', 'medium', 'Plastikfolie am Rand der Abstellposition.'],
            ['fod', 'low', 'Kleine Steine nach Bauarbeiten auf dem Vorfeld.'],
            ['damage', 'high', 'Tiefes Schlagloch in der Rollbahnmarkierung.'],
            ['damage', 'medium', 'Befeuerung (Randlicht) ausgefallen.'],
            ['damage', 'low', 'Bodenmarkierung verblasst.'],
            ['fod', 'high', 'Gepäckanhänger-Teil auf Rollweg liegen gelassen.'],
            ['fod', 'medium', 'Getränkedose neben der Fluggastbrücke.'],
        ];

        foreach (range(1, 24) as $i) {
            [$type, $priority, $text] = $examples[$i % count($examples)];

            $report = Report::factory()->for($employees->random(), 'reporter')->create([
                'type' => $type,
                'priority' => $priority,
                'description' => $text,
                'created_at' => now()->subHours($i * 5),
            ]);

            // Ein Teil der Meldungen ist schon bearbeitet.
            if ($i % 3 === 0) {
                $this->changeStatus($report, $manager, ReportStatus::Resolved, 'Erledigt, Bereich wieder frei.', $i * 4);
            } elseif ($i % 4 === 0) {
                $this->changeStatus($report, $manager, ReportStatus::InProgress, 'Team ist unterwegs.', $i * 4);
            }
        }
    }

    private function changeStatus(Report $report, User $manager, ReportStatus $status, string $note, int $hoursAgo): void
    {
        $report->statusChanges()->forceCreate([
            'user_id' => $manager->id,
            'from_status' => $report->status,
            'to_status' => $status,
            'note' => $note,
            'created_at' => now()->subHours($hoursAgo),
        ]);

        $report->status = $status;
        $report->resolved_at = $status === ReportStatus::Resolved ? now()->subHours($hoursAgo) : null;
        $report->save();
    }
}
