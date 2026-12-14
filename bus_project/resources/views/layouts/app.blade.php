<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Account') · {{ config('app.name', 'Essouira Bus') }}</title>
    @vite(['resources/css/auth.css', 'resources/js/app.js'])
</head>
<body>
    <main class="auth-shell">
        <aside class="auth-aside" aria-label="{{ config('app.name', 'Essouira Bus') }}">
            <a class="auth-brand" href="{{ url('/') }}">
                <span class="auth-brand-mark" aria-hidden="true">B</span>
                <span>{{ config('app.name', 'Essouira Bus') }}</span>
            </a>
            <div class="auth-aside-copy">
                <p class="auth-eyebrow">YOUR JOURNEY STARTS HERE</p>
                <h1>Travel with ease.</h1>
                <p>Sign in or create an account to manage your bus journeys.</p>
            </div>
            <span class="auth-aside-route" aria-hidden="true">Essaouira <span>→</span> everywhere</span>
        </aside>

        <section class="auth-panel">
            <div class="auth-panel-inner">
                <a class="auth-mobile-brand" href="{{ url('/') }}">
                    <span class="auth-brand-mark" aria-hidden="true">B</span>
                    <span>{{ config('app.name', 'Essouira Bus') }}</span>
                </a>

                @if (session('status'))
                    <div class="auth-notice" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="auth-alert" role="alert">Please check the highlighted fields and try again.</div>
                @endif

                @yield('content')
            </div>
            <footer class="auth-footer">
                <a href="{{ url('/') }}">Back to home</a>
                <span>© {{ date('Y') }} {{ config('app.name', 'Essouira Bus') }}</span>
            </footer>
        </section>
    </main>
</body>
</html>