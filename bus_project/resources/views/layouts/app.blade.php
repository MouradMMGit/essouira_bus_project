
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'EssaouiraBus')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="site-layout" @isset($nextRefreshAt) data-next-refresh-at="{{ $nextRefreshAt }}" @endisset>
    <header>
        <nav class="navbar" aria-label="Navigation principale">
            <a href="/" class="logo">
                <img src="{{ asset('images/essouira-bus-logo.jpg') }}" alt="">
                <span>Essaouira<span>Bus</span></span>
            </a>

            <div class="nav-links">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-active' : '' }}"
                   @if (request()->routeIs('home')) aria-current="page" @endif>
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-7h6v7"/></svg>
                    <span>Accueil</span>
                </a>
                <a href="{{ route('voyages.disponibles') }}" class="{{ request()->routeIs('voyages.disponibles') ? 'is-active' : '' }}"
                   @if (request()->routeIs('voyages.disponibles')) aria-current="page" @endif>
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 17h14M5 17a2 2 0 0 1-2-2V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v8a2 2 0 0 1-2 2M7 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM17 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM3 11h18"/></svg>
                    <span>Voyages</span>
                </a>
                @auth
                    <a href="{{ route('payment.index') }}" class="{{ request()->routeIs('payment.*') ? 'is-active' : '' }}"
                       @if (request()->routeIs('payment.*')) aria-current="page" @endif>
                        <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="15" rx="2"/><path d="M3 10h18M7 15h4"/></svg>
                        <span>Paiements</span>
                    </a>
                @endauth
                <a href="{{ route('home') }}#about">
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                    <span>À propos</span>
                </a>
            </div>

            <div class="nav-actions">
                @guest
                    <a href="{{ route('login') }}" class="login-link">
                        <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                        <span>Connexion</span>
                    </a>
                    <a href="{{ route('register') }}" class="register-btn">
                        <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM19 8v6M22 11h-6"/></svg>
                        <span>S'inscrire</span>
                    </a>
                @else
                    @php($currentUser = \Illuminate\Support\Facades\Auth::user())
                    <span class="account-name">
                        <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        <span>{{ $currentUser->name }}</span>
                    </span>
                    @if ($currentUser->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}" class="auth-link">
                            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="5" rx="1"/><rect x="13" y="10" width="8" height="11" rx="1"/><rect x="3" y="13" width="8" height="8" rx="1"/></svg>
                            <span>Administration</span>
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="auth-text-button" type="submit">
                            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                            <span>Déconnexion</span>
                        </button>
                    </form>
                @endguest
            </div>
        </nav>
    </header>

    <main class="site-main">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="site-footer-content">
            <div>
                <a class="site-footer-brand" href="{{ route('home') }}">
                    <img src="{{ asset('images/essouira-bus-logo.jpg') }}" alt="">
                    <span>Essaouira<span>Bus</span></span>
                </a>
                <p class="site-footer-description">
                    Horaires, arrêts et réservations pour vos déplacements à Essaouira.
                </p>
            </div>
            <nav class="site-footer-links" aria-label="Liens du pied de page">
                <a href="{{ route('home') }}">
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-7h6v7"/></svg>
                    <span>Accueil</span>
                </a>
                <a href="{{ route('voyages.disponibles') }}">
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 17h14M5 17a2 2 0 0 1-2-2V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v8a2 2 0 0 1-2 2M7 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM17 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM3 11h18"/></svg>
                    <span>Voyages</span>
                </a>
                @auth
                    <a href="{{ route('payment.index') }}">
                        <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="15" rx="2"/><path d="M3 10h18M7 15h4"/></svg>
                        <span>Paiements</span>
                    </a>
                @endauth
                <a href="{{ route('home') }}#about">
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                    <span>À propos</span>
                </a>
            </nav>
            <p class="site-footer-copy">&copy; {{ date('Y') }} EssaouiraBus</p>
        </div>
    </footer>
    @isset($nextRefreshAt)
        <script>
            (() => {
                const page = document.querySelector('[data-next-refresh-at]');
                if (!page) return;

                const refreshAt = Number(page.dataset.nextRefreshAt);
                let timeoutId;
                const refreshWhenDateChanges = () => {
                    if (Date.now() >= refreshAt) {
                        window.location.reload();

                        return;
                    }

                    window.clearTimeout(timeoutId);
                    timeoutId = window.setTimeout(
                        refreshWhenDateChanges,
                        Math.min(refreshAt - Date.now(), 60000),
                    );
                };

                refreshWhenDateChanges();
                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden) refreshWhenDateChanges();
                });
            })();
        </script>
    @endisset
</body>
</html>
