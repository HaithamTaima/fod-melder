<?php

namespace App\Http\Controllers;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    // Übersicht für die Leitung: Zahlen, Filter und Liste aller Meldungen.
    public function __invoke(Request $request): View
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
}
