<x-layout title="Sitzung abgelaufen">
    <section class="auth error-page">
        <p class="error-page__code">419</p>
        <h1>Sitzung abgelaufen</h1>
        <p class="muted">Ihre Sitzung ist abgelaufen. Bitte laden Sie die Seite neu und versuchen Sie es noch einmal.</p>
        <a class="btn" href="{{ url('/') }}">Zur Startseite</a>
    </section>
</x-layout>
