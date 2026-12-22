@extends('layouts.admin')

@section('title', 'Modifier un bus | EssaouiraBus')

@section('content')
<section class="bus-page bus-page-small">
    <a class="auth-link" href="{{ route('admin.buses.index') }}">← Gestion des bus</a>
    <h1>Modifier {{ $bus->immatriculation }}</h1>

    <form class="bus-panel bus-form" method="POST" action="{{ route('admin.buses.update', $bus) }}">
        @csrf
        @method('PUT')
        @include('admin.buses.fields')
        <div class="bus-actions">
            <button type="submit" class="register-btn">Enregistrer les modifications</button>
            <a class="login-link" href="{{ route('admin.buses.index') }}">Annuler</a>
        </div>
    </form>
</section>
@endsection
