<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard')</title>
    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar" aria-label="Navigation principale">
            <p class="sidebar-brand">Gestion des ordures</p>
            <nav class="sidebar-nav">
                <a
                    class="sidebar-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
                    href="{{ route('dashboard') }}"
                    @if(request()->routeIs('dashboard')) aria-current="page" @endif
                >
                    Dashboard
                </a>
                <a
                    class="sidebar-link {{ request()->routeIs('dashboard.zones.*') ? 'is-active' : '' }}"
                    href="{{ route('dashboard.zones.index') }}"
                    @if(request()->routeIs('dashboard.zones.*')) aria-current="page" @endif
                >
                    Zones
                </a>
                <a
                    class="sidebar-link {{ request()->routeIs('dashboard.users.*') ? 'is-active' : '' }}"
                    href="{{ route('dashboard.users.index') }}"
                    @if(request()->routeIs('dashboard.users.*')) aria-current="page" @endif
                >
                    Comptes
                </a>
            </nav>
        </aside>

        <main class="app-main">
            <header class="header">
                <h1 class="header-title">@yield('title', 'Dashboard')</h1>
                <div class="header-account">
                    <span class="header-account-name">{{ Auth::user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-secondary" type="submit">Se déconnecter</button>
                    </form>
                </div>
            </header>

            <div class="content">
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
