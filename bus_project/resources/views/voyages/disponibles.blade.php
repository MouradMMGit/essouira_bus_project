@extends('layouts.app')

@section('title', 'Voyages disponibles | Essouira Bus')

@section('content')
<section class="bus-page">
    <div class="bus-heading">
        <h1>Voyages disponibles</h1>
        <div class="bus-actions">
            @if (array_filter($filtres))
                <a class="auth-link" href="{{ route('voyages.disponibles') }}">Tous les départs</a>
            @endif
            <a class="register-btn" href="/#reservation">Nouvelle recherche</a>
        </div>
    </div>

    <p class="departure-summary">
        {{ $filtres['ville_depart'] ?? 'Toutes les villes' }} → {{ $filtres['destination'] ?? 'Toutes les destinations' }}
        @if (!empty($filtres['date_depart']))
            · {{ date('d/m/Y', strtotime($filtres['date_depart'])) }}
        @endif
    </p>

    <div class="bus-panel">
        @forelse ($voyages as $voyage)
            @php
                $depart = $voyage->date_depart->timezone('Africa/Casablanca');
                $places = $voyage->placesDisponibles();
            @endphp
            <article class="departure">
                <time datetime="{{ $depart->toIso8601String() }}">
                    <strong>{{ $depart->format('H:i') }}</strong>
                    {{ $depart->format('d/m/Y') }}
                </time>
                <div>
                    <h2>{{ $voyage->trajet->ville_depart }} → {{ $voyage->trajet->destination }}</h2>
                    {{ $voyage->bus->categorie }}
                </div>
                <span class="departure-seats">{{ $places }} {{ $places === 1 ? 'place libre' : 'places libres' }}</span>
                <strong>{{ number_format($voyage->prix, 2, ',', ' ') }} DH</strong>
            </article>
        @empty
            <p class="departure-empty">
                {{ array_filter($filtres) ? 'Aucun voyage disponible pour cette recherche.' : 'Aucun départ avec des places libres pour le moment.' }}
            </p>
        @endforelse
    </div>
</section>
@endsection
