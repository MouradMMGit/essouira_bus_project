<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Administration | EssaouiraBus')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                <img src="{{ asset('images/essouira-bus-logo.jpg') }}" alt="">
                <span>Essaouira<span>Bus</span></span>
            </a>

            <p class="admin-sidebar-label">ESPACE ADMIN</p>
            <nav class="admin-sidebar-nav" aria-label="Menu d'administration">
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
                   @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="5" rx="1"/><rect x="13" y="10" width="8" height="11" rx="1"/><rect x="3" y="13" width="8" height="8" rx="1"/></svg>
                    <span>Vue d'ensemble</span>
                </a>
                <a href="{{ route('voyages.index') }}" class="{{ request()->routeIs('voyages.*') ? 'is-active' : '' }}"
                   @if (request()->routeIs('voyages.*')) aria-current="page" @endif>
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 17h14M5 17a2 2 0 0 1-2-2V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v8a2 2 0 0 1-2 2M7 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM17 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM3 11h18"/></svg>
                    <span>Voyages</span>
                </a>
                <a href="{{ route('admin.buses.index') }}" class="{{ request()->routeIs('admin.buses.*') ? 'is-active' : '' }}"
                   @if (request()->routeIs('admin.buses.*')) aria-current="page" @endif>
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M4 18h16a2 2 0 0 0 2-2V7a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v9a2 2 0 0 0 2 2ZM7 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM17 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM2 11h20"/></svg>
                    <span>Bus</span>
                </a>
            </nav>

            <div class="admin-sidebar-bottom">
                <a class="admin-public-link" href="{{ route('home') }}">
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6M9 12h12M3 3v18"/></svg>
                    <span>Retour au site</span>
                </a>
                <div class="admin-sidebar-user">
                    <span class="admin-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="admin-user-name">{{ auth()->user()->name }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="admin-logout" type="submit">
                        <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                        <span>Déconnexion</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="admin-workspace">
            <header class="admin-topbar">
                <div>
                    <span class="admin-topbar-label">Administration</span>
                    <p>Gestion du réseau EssaouiraBus</p>
                </div>
                <span class="admin-topbar-user">
                    <span class="admin-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    {{ auth()->user()->name }}
                </span>
            </header>
            <main class="admin-content">
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
