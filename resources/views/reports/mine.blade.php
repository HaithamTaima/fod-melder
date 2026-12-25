<x-layout title="Meine Meldungen">
    <div class="page__head">
        <div>
            <h1>Meine Meldungen</h1>
            <p class="muted">Hier sehen Sie, was aus Ihren Meldungen geworden ist.</p>
        </div>
        <a class="btn btn--small" href="{{ route('map') }}">Neue Meldung</a>
    </div>

    <div class="card table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Art</th>
                    <th>Priorität</th>
                    <th>Beschreibung</th>
                    <th>Gemeldet am</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reports as $report)
                    <tr>
                        <td><a href="{{ route('reports.show', $report) }}">#{{ $report->id }}</a></td>
                        <td>{{ $report->type->label() }}</td>
                        <td><x-badge :value="$report->priority->value" :label="$report->priority->label()" /></td>
                        <td>{{ str($report->description)->limit(60) }}</td>
                        <td>{{ $report->created_at->format('d.m.Y H:i') }}</td>
                        <td><x-badge :value="$report->status->value" :label="$report->status->label()" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Sie haben noch nichts gemeldet. Klicken Sie auf der Karte auf den Ort, um eine Meldung anzulegen.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $reports->links('partials.pagination') }}
</x-layout>
