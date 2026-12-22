@extends('layouts.admin')

@section('title', 'Détails du voyage | EssaouiraBus')

@section('content')
<section class="bus-page bus-page-small">
    <a class="auth-link" href="{{ route('voyages.index') }}">← Liste des voyages</a>
    <h1>Détails du voyage</h1>

    @if (session('success'))
        <p class="auth-notice" role="status">{{ session('success') }}</p>
    @endif

    <div class="bus-panel bus-form">
        <dl class="bus-details">
            <dt>Trajet</dt>
            <dd>{{ $voyage->trajet->ville_depart }} → {{ $voyage->trajet->destination }}</dd>
            <dt>Départ</dt>
            <dd>{{ $voyage->date_depart->timezone('Africa/Casablanca')->format('d/m/Y à H:i') }}</dd>
            <dt>Bus</dt>
            <dd>{{ $voyage->bus->immatriculation }} · {{ $voyage->bus->categorie }}</dd>
            <dt>Places libres</dt>
            <dd>{{ $voyage->placesDisponibles() }} sur {{ $voyage->bus->capacite }}</dd>
            <dt>Prix par place</dt>
            <dd>{{ number_format($voyage->prix, 2, ',', ' ') }} DH</dd>
            <dt>Statut</dt>
            <dd>{{ $voyage::STATUTS[$voyage->statut] ?? $voyage->statut }}</dd>
        </dl>
        <div class="bus-actions">
            <a class="register-btn" href="{{ route('voyages.edit', $voyage) }}">Modifier le voyage</a>
        </div>
    </div>

    <h2 class="section-title">Horaires et arrêts</h2>
    <ol class="itinerary">
        @foreach ($voyage->arrets as $arret)
            <li>
                <time>
                    {{ $arret->date_heure?->timezone('Africa/Casablanca')->format('H:i') ?? 'À confirmer' }}
                </time>
                <div>
                    <strong>{{ $arret->lieu }}</strong>
                    <span>{{ $arret->distance_km }} km depuis le départ</span>
                </div>
            </li>
        @endforeach
    </ol>
</section>
@endsection
