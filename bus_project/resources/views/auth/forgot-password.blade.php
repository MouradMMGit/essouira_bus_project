@extends('layouts.auth')

@section('title', 'Reset your password')

@section('content')
<div class="auth-container">
    <h2 class="auth-heading">Forgot your password?</h2>
    <p class="auth-description">Enter the email address on your account and we’ll send you a reset link.</p>

    <form class="auth-form" method="POST" action="{{ route('password.email') }}">
        @csrf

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
                autofocus
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p class="auth-error" id="email-error">{{ $message }}</p>
            @enderror
        </div>

        <button class="auth-button" type="submit">Send reset link</button>
    </form>

    @if (Route::has('login'))
        <p class="auth-switch"><a href="{{ route('login') }}">Back to sign in</a></p>
    @endif
</div>
@endsection
