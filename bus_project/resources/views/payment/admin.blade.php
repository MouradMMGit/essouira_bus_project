@extends('layouts.admin')

@section('title', 'Suivi des paiements | EssaouiraBus')

@section('content')
<div class="admin-page-heading">
    <div>
        <span class="admin-kicker">PAIEMENTS &amp; NFC</span>
        <h1>Suivi des paiements</h1>
        <p>Consultez les recettes simulées, les validations NFC et les cartes associées.</p>
    </div>
</div>

<div class="admin-stat-grid admin-payment-stats">
    <article class="admin-stat-card">
        <div class="admin-stat-heading"><span>Recettes simulées</span><span class="admin-stat-icon">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/></svg>
        </span></div>
        <strong>{{ number_format($income / 100, 2, ',', ' ') }} <small>DH</small></strong>
        <span class="admin-stat-caption">recharges et billets payés par banque</span>
    </article>
    <article class="admin-stat-card">
        <div class="admin-stat-heading"><span>Passages NFC</span><span class="admin-stat-icon">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M8 8a6 6 0 0 1 8 0M5 5a10 10 0 0 1 14 0M11 11a2 2 0 0 1 2 0M12 13v8"/></svg>
        </span></div>
        <strong>{{ number_format($rides, 0, ',', ' ') }}</strong>
        <span class="admin-stat-caption">trajets validés</span>
    </article>
</div>

<section class="admin-panel admin-recent-panel">
    <div class="admin-panel-heading">
        <div>
            <h2>Associer une carte NFC</h2>
            <p>Scannez la carte avec le lecteur pour obtenir son UID, puis associez-la au voyageur.</p>
        </div>
    </div>
    @if ($errors->any())
        <p class="admin-form-error" role="alert">{{ $errors->first() }}</p>
    @endif
    <form class="admin-form" method="post" action="{{ route('payment.link') }}">
        @csrf
        <input type="hidden" name="reference" value="{{ Str::uuid() }}">
        <select name="account" aria-label="Voyageur" required>
            <option value="">Choisir un voyageur</option>
            @foreach ($accounts as $card)
                <option value="{{ $card->id }}">{{ $card->user->name }} · {{ $card->user->email }} · {{ $card->uid }}</option>
            @endforeach
        </select>
        <input name="uid" placeholder="UID · ex. 04AB92CD" aria-label="UID" required maxlength="20">
        <button type="submit">Associer la carte</button>
    </form>
</section>

<section class="admin-panel admin-recent-panel">
    <div class="admin-panel-heading">
        <div>
            <h2>Historique des opérations</h2>
            <p>Les opérations les plus récentes en premier.</p>
        </div>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Date · Maroc</th>
                    <th scope="col">Voyageur</th>
                    <th scope="col">Opération</th>
                    <th scope="col">Banque</th>
                    <th scope="col">Carte</th>
                    <th scope="col">Solde carte</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($entries as $entry)
                    <tr>
                        <td>{{ $entry->created_at->timezone('Africa/Casablanca')->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $entry->account->user->name }}</td>
                        <td><strong>{{ \App\Models\TransitEntry::LABELS[$entry->kind] }}</strong><br><small>#{{ strtoupper(substr($entry->reference, 0, 8)) }}</small></td>
                        <td>{{ $entry->bank_delta ? ($entry->bank_delta < 0 ? '+' : '−').number_format(abs($entry->bank_delta) / 100, abs($entry->bank_delta) % 100 === 0 ? 0 : 2, ',', ' ').' DH' : '—' }}</td>
                        <td>{{ $entry->card_delta ? ($entry->card_delta > 0 ? '+' : '').number_format($entry->card_delta / 100, 2, ',', ' ').' DH' : '—' }}</td>
                        <td>{{ number_format($entry->card_after / 100, 2, ',', ' ') }} DH</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="admin-empty">Aucune opération pour le moment.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($entries->hasPages())
        <div class="admin-pagination">
            {{ $entries->links() }}
        </div>
    @endif
</section>
@endsection
