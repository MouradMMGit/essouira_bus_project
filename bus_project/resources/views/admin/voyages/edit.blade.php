@extends('layouts.admin')

@section('title', 'Modifier un voyage | EssaouiraBus')

@section('content')
<section class="bus-page bus-page-small">
    <a class="auth-link" href="{{ route('voyages.index') }}">← Liste des voyages</a>
    <h1>Modifier le voyage</h1>

    <form class="bus-panel bus-form" method="POST" action="{{ route('voyages.update', $voyage) }}">
        @csrf
        @method('PUT')
        @include('admin.voyages.fields')
        <div class="bus-actions">
            <button type="submit" class="register-btn">Enregistrer les modifications</button>
            <a class="login-link" href="{{ route('voyages.show', $voyage) }}">Annuler</a>
        </div>
    </form>
</section>
@endsection
