<x-layout title="Zu viele Anfragen">
    <section class="auth error-page">
        <p class="error-page__code">429</p>
        <h1>Zu viele Anfragen</h1>
        <p class="muted">Bitte warten Sie eine Minute und versuchen Sie es dann erneut.</p>
        <a class="btn" href="{{ url('/') }}">Zur Startseite</a>
    </section>
</x-layout>
