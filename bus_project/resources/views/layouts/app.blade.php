
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Essouira Bus')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
    <header>
        <nav class="navbar">
            <a href="/" class="logo">Essouira<span>Bus</span></a>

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
                    <span class="account-name">{{ auth()->user()->name }}</span>
                    @if (auth()->user()->role === 'admin')
                        <a href="{{ route('voyages.index') }}" class="auth-link">Gestion des voyages</a>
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
</body>
</html>
