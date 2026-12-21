@extends('payment.layout')
@section('title', 'Suivi des paiements')
@section('body')
<div class="grid stats">
    <section class="card"><strong>Recettes simulées</strong><output>{{ $income / 100 }} <em>DH</em></output>Recharges et billets payés par banque</section>
    <section><label>Passages NFC</label><output>{{ $rides }}</output>Trajets validés</section>
</div>
<section class="history">
    <h2>Associer une carte NFC</h2>
    <p>Scannez la carte avec le lecteur pour obtenir son UID, puis associez-le au voyageur. Une carte déjà liée sera remplacée.</p>
    <form class="row" method="post" action="{{ route('payment.link') }}">
        @csrf
        <input type="hidden" name="reference" value="{{ Str::uuid() }}">
        <select name="account" aria-label="Voyageur" required>
            <option value="">Choisir un voyageur</option>
            @foreach ($accounts as $card)
                <option value="{{ $card->id }}">{{ $card->user->name }} · {{ $card->user->email }} · {{ $card->uid }}</option>
            @endforeach
        </select>
        <input name="uid" placeholder="UID · ex. 04AB92CD" aria-label="UID" required maxlength="20">
        <button>Associer la carte</button>
    </form>
</section>
@endsection
