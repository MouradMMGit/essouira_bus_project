@extends('payment.layout')
@section('title', 'Mon espace transport')
@section('body')
<div class="grid">
    <section class="card payment-card">
        <div class="row">
            <strong class="payment-card-brand">
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M7 15h3"/></svg>
                <span>CARTE DE TRANSPORT</span>
            </strong>
            <span class="nfc-badge">NFC</span>
        </div>
        <p>Solde transport</p>
        <output>{{ $account->balance / 100 }} <em>DH</em></output>
        <div class="payment-card-uid">
            <span>UID DE LA CARTE</span>
            <code>{{ trim(chunk_split($account->uid, 2, ' ')) }}</code>
        </div>
    </section>
    <section>
        <div class="payment-section-title">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M3 21h18M5 18V9m4 9V9m6 9V9m4 9V9M3 6l9-4 9 4v2H3z"/></svg>
            <label>Banque virtuelle · Compte {{ str_pad($account->id, 4, '0', STR_PAD_LEFT) }}</label>
        </div>
        <output>{{ $account->bank / 100 }} <em>DH</em></output>
        <form id="wallet-top-up" method="post" action="{{ route('payment.pay') }}">
            @csrf
            <input type="hidden" name="reference" value="{{ Str::uuid() }}">
            <label for="amount">Montant à transférer sur la carte (DH)</label>
            <div class="row"><input id="amount" name="amount" type="number" required min="1" max="500" value="50">
            <button name="action" value="credit">Recharger</button></div>
        </form>
    </section>
    <section class="nfc-section">
        <div class="payment-section-title">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M8 8a5 5 0 0 1 0 8M5 5a9 9 0 0 1 0 14M11 11a1.5 1.5 0 0 1 0 2M14 8a5 5 0 0 1 0 8M17 5a9 9 0 0 1 0 14"/></svg>
            <label>Validation de trajet · NFC</label>
        </div>
        <h2>{{ number_format(config('transit.fare') / 100, 0, ',', ' ') }} DH par trajet</h2>
        <p>Une validation NFC débite {{ number_format(config('transit.fare') / 100, 0, ',', ' ') }} DH du solde transport. Ce tarif correspond à un trajet, pas à une recharge ni au total d’une réservation.</p>
        <p class="nfc-note">Le bouton simule le lecteur. Un lecteur physique doit être configuré et associé à cette carte.</p>
        @if ($account->balance < config('transit.fare'))
            <p class="payment-warning">
                Solde insuffisant. Il manque
                {{ number_format((config('transit.fare') - $account->balance) / 100, 2, ',', ' ') }} DH.
                <a href="#wallet-top-up">Recharger la carte</a>
            </p>
        @endif
        <form method="post" action="{{ route('payment.pay') }}">
            @csrf
            <input type="hidden" name="reference" value="{{ Str::uuid() }}">
            <button class="secondary" name="action" value="tap" @disabled($account->balance < config('transit.fare'))>
                {{ $account->balance < config('transit.fare') ? 'Solde insuffisant' : 'Simuler une validation NFC' }}
            </button>
        </form>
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
