@extends('payment.layout')
@section('title', 'Mon espace transport')
@section('body')
<div class="grid">
    <section class="card">
        <div class="row"><strong>ESSAOUIRA BUS</strong><span class="waves">)))</span></div>
        <p>Solde transport</p>
        <output>{{ $account->balance / 100 }} <em>DH</em></output>
        <div class="row"><code>{{ trim(chunk_split($account->uid, 2, ' ')) }}</code><b>NFC</b></div>
    </section>
    <section>
        <label>Banque virtuelle · Compte {{ str_pad($account->id, 4, '0', STR_PAD_LEFT) }}</label>
        <output>{{ $account->bank / 100 }} <em>DH</em></output>
        <form method="post" action="{{ route('payment.pay') }}">
            @csrf
            <input type="hidden" name="reference" value="{{ Str::uuid() }}">
            <label for="amount">Montant à transférer sur la carte (DH)</label>
            <div class="row"><input id="amount" name="amount" type="number" required min="1" max="500" value="50">
            <button name="action" value="credit">Recharger</button></div>
        </form>
    </section>
    <section>
        <label>Validateur NFC</label>
        <h2>{{ $account->active() ? 'Trajet inclus' : config('transit.fare') / 100 .' DH par trajet' }}</h2>
        <p>Présentez votre carte au lecteur ou simulez ici une montée dans le bus.</p>
        <form method="post" action="{{ route('payment.pay') }}">
            @csrf
            <input type="hidden" name="reference" value="{{ Str::uuid() }}">
            <button name="action" value="tap">Simuler un passage NFC</button>
        </form>
    </section>
    <section>
        <label>Forfait étudiant · {{ $account->active() ? 'Actif' : 'Inactif' }}</label>
        <h2>{{ config('transit.monthly') / 100 }} DH par mois</h2>
        @if ($account->active())
            <p>Trajets illimités. {{ $account->renew ? 'Prochain débit' : 'Fin du forfait' }} le {{ $account->expires_at->timezone('Africa/Casablanca')->format('d/m/Y à H:i') }}.</p>
        @else
            <p>Trajets illimités. Débit immédiat puis mensuel sur la banque virtuelle. Résiliable à tout moment.</p>
        @endif
        @if (! $account->active() || $account->renew)
            <form method="post" action="{{ route('payment.pay') }}">
                @csrf
                <input type="hidden" name="reference" value="{{ Str::uuid() }}">
                <button class="secondary" name="action" value="{{ $account->active() ? 'cancel' : 'pass' }}">{{ $account->active() ? 'Arrêter le renouvellement' : 'Souscrire et payer '.config('transit.monthly') / 100 .' DH' }}</button>
            </form>
        @endif
    </section>
</div>
<section class="history">
    <div class="row"><h2>Mes dernières réservations</h2><a href="{{ route('voyages.disponibles') }}">Voir les départs</a></div>
    @forelse ($bookings as $booking)
        <a class="booking" href="{{ route('reservations.show', $booking) }}">
            <span>{{ $booking->departArret?->lieu }} → {{ $booking->arriveeArret?->lieu }}
                · {{ $booking->departArret?->date_heure?->timezone('Africa/Casablanca')->format('d/m H:i') }}</span>
            <b>{{ $booking->statut === 'confirmee' ? 'Voir le billet' : 'Régler' }}</b>
        </a>
    @empty
        <p>Vous n’avez pas encore de réservation.</p>
    @endforelse
</section>
@endsection
