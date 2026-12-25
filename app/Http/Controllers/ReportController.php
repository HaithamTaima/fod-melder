<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Http\Requests\StoreReportRequest;
use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    // Karte mit allen Meldungen und dem Formular für eine neue Meldung.
    public function map(): View
    {
        return view('reports.map', [
            'mapConfig' => [
                'center' => config('fod.center'),
                'zoom' => config('fod.zoom'),
                'radius' => config('fod.radius_deg'),
                'dataUrl' => route('reports.data'),
            ],
        ]);
    }

    // JSON für Leaflet. Optional gefiltert, z. B. ?status=open
    public function data(Request $request): JsonResponse
    {
        $reports = Report::query()
            ->filter($request->only('status', 'type', 'priority'))
            ->when($request->boolean('hide_resolved'), fn ($q) => $q->where('status', '!=', ReportStatus::Resolved))
            ->latest()
            ->limit(1000)
            ->get();

        return response()->json($reports->map->toMapArray());
    }

    // Eigene Meldungen der angemeldeten Person mit aktuellem Status.
    public function mine(Request $request): View
    {
        return view('reports.mine', [
            'reports' => $request->user()->reports()->latest()->paginate(15),
        ]);
    }

    public function store(StoreReportRequest $request): RedirectResponse
    {
        $report = new Report($request->safe()->except('photo'));
        $report->reporter()->associate($request->user());

        if ($request->hasFile('photo')) {
            // Privater Speicher (storage/app/private), nicht öffentlich erreichbar.
            // Laravel vergibt einen zufälligen Dateinamen, der Originalname wird nicht verwendet.
            $report->photo_path = $request->file('photo')->store('reports', 'local');
        }

        $report->save();

        return redirect()->route('reports.show', $report)->with('success', 'Danke! Ihre Meldung wurde gespeichert.');
    }

    public function show(Report $report): View
    {
        $this->authorize('view', $report);

        return view('reports.show', [
            'report' => $report->load('reporter', 'statusChanges.user'),
            'statuses' => ReportStatus::cases(),
        ]);
    }

    // Foto nur für angemeldete Personen ausliefern.
    public function photo(Report $report): StreamedResponse
    {
        $this->authorize('view', $report);
        abort_unless($report->photo_path && Storage::disk('local')->exists($report->photo_path), 404);

        return Storage::disk('local')->response($report->photo_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function updateStatus(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('updateStatus', $report);

        $data = $request->validate([
            'status' => ['required', Rule::enum(ReportStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $new = ReportStatus::from($data['status']);

        if ($new === $report->status && empty($data['note'])) {
            return back()->with('success', "Meldung #{$report->id} hat bereits den Status „{$new->label()}“.");
        }

        // Status und Verlaufseintrag gemeinsam speichern: entweder beides oder nichts.
        DB::transaction(function () use ($report, $new, $data, $request) {
            $report->statusChanges()->create([
                'user_id' => $request->user()->id,
                'from_status' => $report->status,
                'to_status' => $new,
                'note' => $data['note'] ?? null,
            ]);

            $report->status = $new;
            $report->resolved_at = $new === ReportStatus::Resolved ? ($report->resolved_at ?? now()) : null;
            $report->save();
        });

        return back()->with('success', "Status von Meldung #{$report->id} geändert: {$new->label()}.");
    }
}
