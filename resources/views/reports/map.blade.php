<x-layout title="Karte" :map="true">
    <div class="page__head">
        <div>
            <h1>Lagekarte {{ config('fod.airport') }}</h1>
            <p class="muted">Klicken Sie auf die Karte, um einen Fremdkörper oder Schaden zu melden.</p>
        </div>
        <div class="map-tools" role="group" aria-label="Kartenansicht">
            <label class="check"><input type="checkbox" id="toggle-heat"> Heatmap</label>
            <label class="check"><input type="checkbox" id="toggle-resolved" checked> Erledigte ausblenden</label>
        </div>
    </div>

    <div class="map-layout">
        <div id="map" class="map" aria-label="Karte des Flughafens mit Meldungen"></div>

        <form method="POST" action="{{ route('reports.store') }}" enctype="multipart/form-data" class="card form" id="report-form">
            @csrf
            <h2>Neue Meldung</h2>

            <div class="field">
                <span>Ort</span>
                <p class="coords" id="coords-text">{{ old('latitude') ? old('latitude').', '.old('longitude') : 'Noch kein Ort gewählt – bitte auf die Karte klicken.' }}</p>
                <button type="button" class="btn btn--small btn--line" id="locate-me">Meinen Standort verwenden</button>
                <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
                <x-error name="latitude" />
                <x-error name="longitude" />
            </div>

            <label class="field">
                <span>Art</span>
                <select name="type" required>
                    @foreach (\App\Enums\ReportType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <x-error name="type" />
            </label>

            <label class="field">
                <span>Priorität</span>
                <select name="priority" required>
                    @foreach (\App\Enums\ReportPriority::cases() as $priority)
                        <option value="{{ $priority->value }}" @selected(old('priority', 'medium') === $priority->value)>{{ $priority->label() }}</option>
                    @endforeach
                </select>
                <x-error name="priority" />
            </label>

            <label class="field">
                <span>Beschreibung</span>
                <textarea name="description" rows="4" required maxlength="2000" placeholder="z. B. Metallteil auf Rollweg B, ca. 10 cm">{{ old('description') }}</textarea>
                <x-error name="description" />
            </label>

            <label class="field">
                <span>Foto (optional, JPG/PNG/WebP, max. 5 MB)</span>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment">
                <x-error name="photo" />
            </label>

            <button class="btn" id="submit-report">Meldung senden</button>
        </form>
    </div>

    <ul class="legend" aria-label="Legende">
        <li><span class="dot dot--high"></span> Hoch</li>
        <li><span class="dot dot--medium"></span> Mittel</li>
        <li><span class="dot dot--low"></span> Niedrig</li>
        <li><span class="dot dot--resolved"></span> Erledigt</li>
    </ul>

    <x-slot:scripts>
        {{-- Einstellungen für das Karten-Skript, sicher als JSON ausgegeben --}}
        <script id="map-config" type="application/json">@json($mapConfig)</script>
        <script src="{{ asset('js/karte.js') }}"></script>
    </x-slot:scripts>
</x-layout>
