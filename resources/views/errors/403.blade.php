<x-layout title="Kein Zugriff">
    <section class="auth error-page">
        <p class="error-page__code">403</p>
        <h1>Kein Zugriff</h1>
        <p class="muted">Diese Seite ist nur für die Leitung oder die zuständige Person sichtbar.</p>
        <a class="btn" href="{{ url('/') }}">Zur Startseite</a>
    </section>
</x-layout>
