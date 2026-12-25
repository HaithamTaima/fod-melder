<?php

namespace App\Http\Controllers;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    // Übersicht für die Leitung: Zahlen, Filter und Liste aller Meldungen.
    public function index(Request $request): View
    {
        $filters = $request->only('status', 'type', 'priority');

        $counts = Report::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('leitung.dashboard', [
            'reports' => Report::query()->with('reporter')->filter($filters)->latest()->paginate(15)->withQueryString(),
            'counts' => $counts,
            'openHigh' => Report::where('status', '!=', ReportStatus::Resolved)->where('priority', ReportPriority::High)->count(),
            'filters' => $filters,
            'statuses' => ReportStatus::cases(),
            'types' => ReportType::cases(),
            'priorities' => ReportPriority::cases(),
        ]);
    }

    // CSV-Datei mit den gefilterten Meldungen, z. B. für Excel oder einen Bericht.
    public function export(Request $request): StreamedResponse
    {
        $query = Report::query()->with('reporter')->filter($request->only('status', 'type', 'priority'))->latest();

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM, damit Excel die Umlaute richtig anzeigt
            fputcsv($out, ['Nr.', 'Art', 'Priorität', 'Status', 'Breitengrad', 'Längengrad', 'Beschreibung', 'Gemeldet von', 'Gemeldet am', 'Erledigt am'], ';');

            $query->chunk(500, function ($reports) use ($out) {
                foreach ($reports as $report) {
                    fputcsv($out, array_map([self::class, 'safeCell'], [
                        $report->id,
                        $report->type->label(),
                        $report->priority->label(),
                        $report->status->label(),
                        number_format($report->latitude, 7, ',', ''),
                        number_format($report->longitude, 7, ',', ''),
                        $report->description,
                        $report->reporter->name,
                        $report->created_at->format('d.m.Y H:i'),
                        $report->resolved_at?->format('d.m.Y H:i') ?? '',
                    ]), ';');
                }
            });

            fclose($out);
        }, 'meldungen-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Schutz vor CSV-Injection: Zellen, die mit = + - @ beginnen, würde Excel als Formel ausführen.
    public static function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
