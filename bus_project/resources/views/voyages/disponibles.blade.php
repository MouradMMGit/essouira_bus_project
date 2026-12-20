@extends('layouts.app')

@section('title', 'Voyages disponibles | EssaouiraBus')

@section('content')
<section class="bus-page">
    @if (session('success'))
        <p class="auth-notice" role="status">{{ session('success') }}</p>
    @endif
    <div class="bus-heading">
        <div>
            <h1>Départs disponibles demain à Essaouira</h1>
            <p class="departure-summary">
                @if ($filtres['lieu'])
                    Bus desservant « {{ $filtres['lieu'] }} » dans Essaouira
                @else
                    Choisissez un bus pour consulter ses arrêts et horaires.
                @endif
            </p>
        </div>
        <div class="bus-actions">
            @if ($filtres['lieu'])
                <a class="auth-link" href="{{ route('voyages.disponibles') }}">Tous les départs</a>
            @endif
            <a class="register-btn" href="{{ route('home') }}#reservation">Nouvelle recherche</a>
        </div>
    </div>

    @include('voyages._departure-list', ['lieu' => $filtres['lieu']])

    <div class="bus-pagination">
        {{ $voyages->links() }}
    </div>
</section>
@endsection
