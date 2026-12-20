<x-layout title="Meldung #{{ $report->id }}" :map="true">
    <p><a href="{{ route('map') }}">← Zurück zur Karte</a></p>

    <div class="page__head">
        <h1>Meldung #{{ $report->id }}: {{ $report->type->label() }}</h1>
        <div class="badges">
            <x-badge :value="$report->priority->value" :label="'Priorität: '.$report->priority->label()" />
            <x-badge :value="$report->status->value" :label="$report->status->label()" />
        </div>
    </div>

    <div class="detail">
        <div class="card">
            <dl class="facts">
                <dt>Gemeldet von</dt><dd>{{ $report->reporter->name }}</dd>
                <dt>Gemeldet am</dt><dd>{{ $report->created_at->format('d.m.Y, H:i') }} Uhr</dd>
                <dt>Koordinaten</dt><dd>{{ number_format($report->latitude, 6) }}, {{ number_format($report->longitude, 6) }}</dd>
                @if ($report->resolved_at)
                    <dt>Erledigt am</dt><dd>{{ $report->resolved_at->format('d.m.Y, H:i') }} Uhr</dd>
                @endif
            </dl>

            <h2>Beschreibung</h2>
            <p class="text">{{ $report->description }}</p>

            @if ($report->photo_path)
                <h2>Foto</h2>
                <a href="{{ route('reports.photo', $report) }}" target="_blank" rel="noopener">
                    <img class="photo" src="{{ route('reports.photo', $report) }}" alt="Foto zur Meldung #{{ $report->id }}">
                </a>
            @endif

            @can('updateStatus', $report)
                <form method="POST" action="{{ route('reports.status', $report) }}" class="inline-form">
                    @csrf
                    @method('PATCH')
                    <label for="status">Status ändern</label>
                    <select name="status" id="status">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($report->status === $status)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn--small">Speichern</button>
                </form>
            @endcan
        </div>

        <div id="mini-map" class="map map--small" data-lat="{{ $report->latitude }}" data-lng="{{ $report->longitude }}" aria-label="Ort der Meldung"></div>
    </div>

    <x-slot:scripts>
        <script>
            // Kleine Karte, die nur den Ort dieser Meldung zeigt.
            const el = document.getElementById('mini-map');
            const pos = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];
            const mini = L.map(el).setView(pos, 17);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            }).addTo(mini);
            L.marker(pos).addTo(mini);
        </script>
    </x-slot:scripts>
</x-layout>
