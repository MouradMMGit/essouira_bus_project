@extends('layouts.app')

@section('title', 'Réservation | EssaouiraBus')

@section('content')
<section class="bus-page bus-page-small">
    <div class="bus-panel booking-confirmation">
        <span class="hero-label">DEMANDE ENREGISTRÉE</span>
        <h1>Votre réservation est en attente</h1>
        <p>Gardez cette référence pour retrouver votre demande :</p>
        <strong class="reservation-reference">{{ $reservation->reference }}</strong>

        <dl class="bus-details">
            <dt>Trajet</dt>
            <dd>{{ $reservation->departArret->lieu }} → {{ $reservation->arriveeArret->lieu }}</dd>
            <dt>Départ</dt>
            <dd>{{ $reservation->departArret->date_heure->timezone('Africa/Casablanca')->format('d/m/Y H:i') }}</dd>
            <dt>Bus</dt>
            <dd>{{ $reservation->voyage->bus->categorie }}</dd>
            <dt>Places</dt>
            <dd>{{ $reservation->nombre_places }}</dd>
            <dt>Total</dt>
            <dd>{{ number_format($reservation->montant_total, 2, ',', ' ') }} DH</dd>
            <dt>Statut</dt>
            <dd>{{ $reservation::STATUTS[$reservation->statut] ?? $reservation->statut }}</dd>
        </dl>

        <p class="booking-note">Le paiement n'est pas encore intégré. Votre demande occupe ces places jusqu'à son annulation ou sa confirmation.</p>
        @error('reservation') <p class="auth-error" role="alert">{{ $message }}</p> @enderror
        @if ($reservation->statut === 'en_attente')
            <form method="POST" action="{{ route('reservations.cancel', $reservation) }}">
                @csrf
                @method('DELETE')
                <button class="auth-link-button" type="submit">Annuler ma demande</button>
            </form>
        @endif
        <a class="register-btn" href="{{ route('voyages.disponibles') }}">Retour aux départs</a>
    </div>
</section>
@endsection
