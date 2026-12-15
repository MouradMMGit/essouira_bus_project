<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Essouira Bus')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="auth-page">
    <div class="auth-layout">
        <a class="auth-brand" href="/" aria-label="Essouira Bus home">
            <span class="auth-brand-mark">E</span>
            <span>Essouira<span class="auth-brand-accent">Bus</span></span>
        </a>

        <main class="auth-main">
            @yield('content')
        </main>

        <footer class="auth-layout-footer">
            <a href="/">Back to home</a>
            <span>&copy; {{ date('Y') }} Essouira Bus</span>
        </footer>
    </div>
</body>
</html>
