@extends('layouts.auth')

@section('title', 'Verify your email')

@section('content')
<div class="auth-container">
    <h2 class="auth-heading">Verify your email</h2>
    <p class="auth-description">Check your inbox for a verification link to finish setting up your account.</p>

    @if (Route::has('verification.send'))
        <form class="auth-form" method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="auth-button" type="submit">Send another verification email</button>
        </form>
    @else
        <p class="auth-form-note">Email verification is not enabled for this application yet.</p>
    @endif

    @if (Route::has('logout'))
        <form class="auth-form auth-signout-form" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="auth-text-button" type="submit">Sign out</button>
        </form>
    @endif
</div>
@endsection