@extends('layouts.admin')

@section('title', 'Ajouter un voyage | EssaouiraBus')

@section('content')
<section class="bus-page bus-page-small">
    <a class="auth-link" href="{{ route('voyages.index') }}">← Liste des voyages</a>
    <h1>Ajouter un voyage</h1>

    @if ($buses->isEmpty())
        <div class="auth-alert">
            <p>Aucun bus enregistré. Ajoutez un bus avant de programmer un voyage.</p>
            <a class="auth-link" href="{{ route('admin.buses.create') }}">Ajouter un bus</a>
        </div>
    @else
        <form class="bus-panel bus-form" method="POST" action="{{ route('voyages.store') }}">
            @csrf
            @include('admin.voyages.fields')
            <div class="bus-actions">
                <button type="submit" class="register-btn">Ajouter le voyage</button>
                <a class="login-link" href="{{ route('voyages.index') }}">Annuler</a>
            </div>
        </form>
    @endif
</section>
@endsection
