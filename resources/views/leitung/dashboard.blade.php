<x-layout title="Leitung">
    <div class="page__head">
        <h1>Übersicht der Meldungen</h1>
    </div>

    <div class="stats">
        @foreach ($statuses as $status)
            <a class="stat" href="{{ route('dashboard', ['status' => $status->value]) }}">
                <strong>{{ $counts[$status->value] ?? 0 }}</strong>
                <span>{{ $status->label() }}</span>
            </a>
        @endforeach
        <div class="stat stat--alert">
            <strong>{{ $openHigh }}</strong>
            <span>Hohe Priorität, nicht erledigt</span>
        </div>
    </div>

    <form method="GET" action="{{ route('dashboard') }}" class="filters card" aria-label="Filter">
        <label>Status
            <select name="status">
                <option value="">Alle</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </label>
        <label>Art
            <select name="type">
                <option value="">Alle</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </label>
        <label>Priorität
            <select name="priority">
                <option value="">Alle</option>
                @foreach ($priorities as $priority)
                    <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>{{ $priority->label() }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn--small">Filtern</button>
        <a class="btn btn--small btn--line" href="{{ route('dashboard') }}">Zurücksetzen</a>
        <a class="btn btn--small btn--line filters__export" href="{{ route('dashboard.export', $filters) }}">Als CSV exportieren</a>
    </form>

    <div class="card table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Art</th>
                    <th>Priorität</th>
                    <th>Beschreibung</th>
                    <th>Gemeldet</th>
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
                        <td>{{ $report->reporter->name }}<br><small class="muted">{{ $report->created_at->format('d.m.Y H:i') }}</small></td>
                        <td>
                            <form method="POST" action="{{ route('reports.status', $report) }}" class="inline-form">
                                @csrf
                                @method('PATCH')
                                <select name="status" aria-label="Status von Meldung #{{ $report->id }}">
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status->value }}" @selected($report->status === $status)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn--small btn--line">OK</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Keine Meldungen gefunden.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $reports->links('partials.pagination') }}
</x-layout>
