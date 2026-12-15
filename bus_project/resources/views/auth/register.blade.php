@extends('layouts.auth')

@section('title', 'Create account')

@section('content')
<div class="auth-container">
    <h2 class="auth-heading">Create your account</h2>
    <p class="auth-description">A few details and you’ll be ready for your next journey.</p>

    <form class="auth-form" method="POST" action="{{ route('register') }}">
        @csrf

        <div class="auth-field">
            <label class="auth-label" for="name">Full name</label>
            <input
                class="auth-input"
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                autocomplete="name"
                required
                autofocus
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
            >
            @error('name')
                <p class="auth-error" id="name-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label class="auth-label" for="email">Email address</label>
            <input
                class="auth-input"
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="email"
                required
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p class="auth-error" id="email-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label class="auth-label" for="password">Password</label>
            <input
                class="auth-input"
                id="password"
                name="password"
                type="password"
                autocomplete="new-password"
                required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
            >
            @error('password')
                <p class="auth-error" id="password-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label class="auth-label" for="password_confirmation">Confirm password</label>
            <input
                class="auth-input"
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
            >
        </div>

        <button class="auth-button" type="submit">Create account</button>
    </form>

    @if (Route::has('login'))
        <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    @endif
</div>
@endsection