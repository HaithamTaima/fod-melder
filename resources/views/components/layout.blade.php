@props(['title' => null, 'map' => false])
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' | FOD-Melder' : 'FOD-Melder' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=ibm-plex-sans:400,500,600,700&display=swap">
    @if ($map)
        {{-- Leaflet vom CDN, mit Integritätsprüfung (SRI) --}}
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
              integrity="sha384-sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H" crossorigin="">
    @endif
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <a class="skip" href="#main">Zum Inhalt springen</a>

    <header class="nav">
        <div class="wrap nav__row">
            <a class="logo" href="{{ route('map') }}"><span class="logo__mark" aria-hidden="true"></span>FOD-Melder</a>

            @auth
                <nav class="nav__links" aria-label="Hauptmenü">
                    <a href="{{ route('map') }}" @if (request()->routeIs('map')) aria-current="page" @endif>Karte</a>
                    <a href="{{ route('reports.mine') }}" @if (request()->routeIs('reports.mine')) aria-current="page" @endif>Meine Meldungen</a>
                    @can('manage')
                        <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Leitung</a>
                        <a href="{{ route('users.index') }}" @if (request()->routeIs('users.index')) aria-current="page" @endif>Benutzer</a>
                    @endcan
                </nav>
                <div class="nav__user">
                    <span class="nav__name">{{ auth()->user()->name }} <small>{{ auth()->user()->role->label() }}</small></span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn--small btn--line">Abmelden</button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main id="main" class="wrap page">
        @if (session('success'))
            <p class="notice" role="status">{{ session('success') }}</p>
        @endif
        {{ $slot }}
    </main>

    <footer class="footer">
        <div class="wrap">FOD-Melder · Meldesystem für Fremdkörper und Schäden auf dem Flughafengelände · Kartendaten © OpenStreetMap</div>
    </footer>

    @if ($map)
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
                integrity="sha384-cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH" crossorigin=""></script>
        <script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"
                integrity="sha384-mFKkGiGvT5vo1fEyGCD3hshDdKmW3wzXW/x+fWriYJArD0R3gawT6lMvLboM22c0" crossorigin=""></script>
    @endif
    {{ $scripts ?? '' }}
</body>
</html>
