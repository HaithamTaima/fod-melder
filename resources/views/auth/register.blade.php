<x-layout title="Registrieren">
    <section class="auth">
        <h1>Registrieren</h1>
        <p class="muted">Neue Konten erhalten die Rolle Mitarbeiter.</p>

        <form method="POST" action="{{ route('register') }}" class="card form">
            @csrf
            <label class="field">
                <span>Name</span>
                <input name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
                <x-error name="name" />
            </label>
            <label class="field">
                <span>E-Mail</span>
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
                <x-error name="email" />
            </label>
            <label class="field">
                <span>Passwort (mind. 8 Zeichen)</span>
                <input type="password" name="password" required autocomplete="new-password">
                <x-error name="password" />
            </label>
            <label class="field">
                <span>Passwort wiederholen</span>
                <input type="password" name="password_confirmation" required autocomplete="new-password">
            </label>
            <button class="btn">Konto anlegen</button>
        </form>

        <p class="muted">Schon registriert? <a href="{{ route('login') }}">Anmelden</a></p>
    </section>
</x-layout>
