@extends('layouts.auth')

@section('title', 'Choose a new password')

@section('content')
<div class="auth-container">
    <h2 class="auth-heading">Choose a new password</h2>
    <p class="auth-description">Use a new password to get back into your account.</p>

    <form class="auth-form" method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="auth-field">
            <label class="auth-label" for="email">Email address</label>
            <input
                class="auth-input"
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $request->email) }}"
                autocomplete="email"
                required
                autofocus
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p class="auth-error" id="email-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label class="auth-label" for="password">New password</label>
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
            <label class="auth-label" for="password_confirmation">Confirm new password</label>
            <input
                class="auth-input"
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
            >
        </div>
        <button class="auth-button" type="submit">Update password</button>
    </form>
</div>
@endsection