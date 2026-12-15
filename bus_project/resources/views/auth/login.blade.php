@extends('layouts.auth')

@section('title', 'Sign in')

@section('content')
<div class="auth-container">
    <h2 class="auth-heading">Welcome back</h2>
    <p class="auth-description">Sign in to continue to your account.</p>

    <form class="auth-form" method="POST" action="{{ route('login') }}">
        @csrf

        <div class="auth-field">
            <label class="auth-label" for="email">Email address</label>
            <input
                class="auth-input"
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="username"
                required
                autofocus
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p class="auth-error" id="email-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <div class="auth-row">
                <label class="auth-label" for="password">Password</label>
                @if (Route::has('password.request'))
                    <a class="auth-link" href="{{ route('password.request') }}">Forgot password?</a>
                @endif
            </div>
            <input
                class="auth-input"
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
            >
            @error('password')
                <p class="auth-error" id="password-error">{{ $message }}</p>
            @enderror
        </div>

        <label class="auth-checkbox" for="remember">
            <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
            Remember me
        </label>

        <button class="auth-button" type="submit">Sign in</button>
    </form>

    @if (Route::has('register'))
        <p class="auth-switch">New here? <a href="{{ route('register') }}">Create an account</a></p>
    @endif
</div>
@endsection