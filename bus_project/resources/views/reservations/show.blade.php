@extends('layouts.app')

@section('title', 'Réservation | EssaouiraBus')

@section('content')
<section class="bus-page bus-page-small">
    <div class="bus-panel booking-confirmation">
        <span class="hero-label">RÉSERVATION</span>
        <h1>{{ match ($reservation->statut) {
            'confirmee' => 'Votre réservation est confirmée',
            'annulee' => 'Votre réservation est annulée',
            default => 'Votre réservation est en attente',
        } }}</h1>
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

        @error('payment') <p class="auth-error" role="alert">{{ $message }}</p> @enderror
        @error('method') <p class="auth-error" role="alert">{{ $message }}</p> @enderror
        @if ($reservation->statut === 'confirmee' && $reservation->billet)
            <h2>Billet · {{ $reservation->nombre_places }} place(s)</h2>
            <strong class="reservation-reference">{{ $reservation->billet->code_unique }}</strong>
            <p>Montant réglé en simulation · {{ number_format($reservation->paiement->montant, 2, ',', ' ') }} DH</p>
            <p class="booking-note">Présentez ce billet à la montée. Le passage NFC séparé correspond à un autre trajet.</p>
        @endif
        @error('reservation') <p class="auth-error" role="alert">{{ $message }}</p> @enderror
        @if ($reservation->statut === 'en_attente')
            @if (auth()->user()->role === 'client')
                <form method="POST" action="{{ route('payment.checkout', $reservation) }}">
                    @csrf
                    <fieldset class="booking-payment">
                        <legend>Règlement simulé</legend>
                        <label><input type="radio" name="method" value="bank" required> Banque virtuelle</label>
                        <label><input type="radio" name="method" value="card"> Solde de la carte transport</label>
                        @if ($reservation->nombre_places === 1)
                            <label><input type="radio" name="method" value="student"> Forfait étudiant valide au départ · 0 DH</label>
                        @endif
                        <button type="submit" class="register-btn">Confirmer et régler</button>
                    </fieldset>
                </form>
                <a href="{{ route('payment.index') }}">Voir mon solde ou recharger ma carte</a>
            @endif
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
