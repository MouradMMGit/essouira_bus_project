@extends('layouts.auth')

@section('title', 'Two-factor authentication')

@section('content')
<div class="auth-container">
    <h2 class="auth-heading">Two-factor authentication</h2>
    <p class="auth-description">Enter a code from your authenticator app, or use one of your recovery codes.</p>

    <form class="auth-form" method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf
        <div class="auth-field">
            <label class="auth-label" for="code">Authenticator code</label>
            <input
                class="auth-input"
                id="code"
                name="code"
                type="text"
                inputmode="numeric"
                autocomplete="one-time-code"
                autofocus
                @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
            >
            @error('code')
                <p class="auth-error" id="code-error">{{ $message }}</p>
            @enderror
        </div>
        <button class="auth-button" type="submit">Verify code</button>
    </form>

    <p class="auth-switch">Can’t access your authenticator?</p>

    <form class="auth-form" method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf
        <div class="auth-field">
            <label class="auth-label" for="recovery_code">Recovery code</label>
            <input
                class="auth-input"
                id="recovery_code"
                name="recovery_code"
                type="text"
                autocomplete="one-time-code"
                @error('recovery_code') aria-invalid="true" aria-describedby="recovery-code-error" @enderror
            >
            @error('recovery_code')
                <p class="auth-error" id="recovery-code-error">{{ $message }}</p>
            @enderror
        </div>
        <button class="auth-button" type="submit">Use recovery code</button>
    </form>
</div>
@endsection
