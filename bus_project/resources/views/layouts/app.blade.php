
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
<body>
    <header>
        <nav class="navbar">
            <a href="/" class="logo">
                <img src="{{ asset('images/essouira-bus-logo.jpg') }}" alt="">
                <span>Essaouira<span>Bus</span></span>
            </a>

            <div class="nav-links">
                <a href="/">Accueil</a>
                <a href="{{ route('voyages.disponibles') }}">Voyages disponibles</a>
                <a href="/#about">À propos</a>
                <a href="/#contact">Contact</a>
            </div>

            <div class="nav-actions">
                @guest
                    <a href="{{ route('login') }}" class="login-link">Connexion</a>
                    <a href="{{ route('register') }}" class="register-btn">S'inscrire</a>
                @else
                    @php($currentUser = \Illuminate\Support\Facades\Auth::user())
                    <span class="account-name">{{ $currentUser->name }}</span>
                    <a href="{{ route('payment.index') }}" class="auth-link">Paiements</a>
                    @if ($currentUser->role === 'admin')
                        <a href="{{ route('voyages.index') }}" class="auth-link">Gestion des voyages</a>
                        <a href="{{ route('admin.buses.index') }}" class="auth-link">Gestion des bus</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="auth-text-button" type="submit">Déconnexion</button>
                    </form>
                @endguest
            </div>
        </nav>
    </header>

    <main>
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
                <a href="{{ route('home') }}">Accueil</a>
                <a href="{{ route('voyages.disponibles') }}">Voyages disponibles</a>
                <a href="{{ route('home') }}#about">À propos</a>
                <a href="{{ route('home') }}#contact">Contact</a>
            </nav>
            <p class="site-footer-copy">&copy; {{ date('Y') }} EssaouiraBus</p>
        </div>
    </footer>
</body>
</html>
