@extends('layouts.auth')

@section('title', 'Confirm your password')

@section('content')
<div class="auth-container">
    <h2 class="auth-heading">Confirm it’s you</h2>
    <p class="auth-description">For your security, enter your password to continue.</p>

    <form class="auth-form" method="POST" action="{{ route('password.confirm.store') }}">
        @csrf

        <div class="auth-field">
            <label class="auth-label" for="password">Password</label>
            <input
                class="auth-input"
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                autofocus
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
            >
            @error('password')
                <p class="auth-error" id="password-error">{{ $message }}</p>
            @enderror
        </div>

        <button class="auth-button" type="submit">Confirm password</button>
    </form>
</div>
@endsection
