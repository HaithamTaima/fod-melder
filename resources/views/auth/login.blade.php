<x-layout title="Anmelden">
    <section class="auth">
        <h1>Anmelden</h1>
        <p class="muted">Melden Sie Fremdkörper (FOD) und Schäden direkt auf der Karte.</p>

        <form method="POST" action="{{ route('login') }}" class="card form">
            @csrf
            <label class="field">
                <span>E-Mail</span>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                <x-error name="email" />
            </label>
            <label class="field">
                <span>Passwort</span>
                <input type="password" name="password" required autocomplete="current-password">
                <x-error name="password" />
            </label>
            <label class="check"><input type="checkbox" name="remember"> Angemeldet bleiben</label>
            <button class="btn">Anmelden</button>
        </form>

        <p class="muted">Noch kein Konto? <a href="{{ route('register') }}">Registrieren</a></p>
    </section>
</x-layout>
