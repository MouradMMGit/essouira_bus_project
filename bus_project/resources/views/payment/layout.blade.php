<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title') · EssaouiraBus</title>
    <link rel="stylesheet" href="{{ asset('css/payment.css') }}">
</head>
<body>
<header class="payment-header">
    <div class="payment-header-inner">
        <a href="{{ route('home') }}" class="brand">
            <img src="{{ asset('images/essouira-bus-logo.jpg') }}" alt="">
            <span>Essaouira<span>Bus</span></span>
        </a>
        <nav class="payment-navigation" aria-label="Navigation principale">
            <a href="{{ route('home') }}">
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-7h6v7"/></svg>
                <span>Accueil</span>
            </a>
            <a href="{{ route('voyages.disponibles') }}">
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 17h14M5 17a2 2 0 0 1-2-2V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v8a2 2 0 0 1-2 2M7 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM17 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM3 11h18"/></svg>
                <span>Voyages</span>
            </a>
            <a href="{{ route('payment.index') }}" class="is-active" aria-current="page">
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="15" rx="2"/><path d="M3 10h18M7 15h4"/></svg>
                <span>Paiements</span>
            </a>
            <a href="{{ route('home') }}#about">
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                <span>À propos</span>
            </a>
        </nav>
        <div class="payment-header-actions">
            <span class="payment-user">
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                <span>{{ auth()->user()->name }}</span>
            </span>
            <form action="{{ route('logout') }}" method="post">
                @csrf
                <button class="quiet" type="submit">
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                    <span>Déconnexion</span>
                </button>
            </form>
        </div>
    </div>
</header>
<main>
    <div class="intro"><div><label>{{ auth()->user()->name }}</label><h1>@yield('title')</h1></div>
        <span class="live">Actualisation automatique</span></div>
    @if ($errors->any())
        <aside role="alert" class="error">{{ $errors->first() }}</aside>
    @endif
    @if ($receipt = session('receipt'))
        <aside role="status">
            <b>{{ $receipt::LABELS[$receipt->kind] }}</b>
            @if ($receipt->bank_delta) · Banque {{ $receipt->bank_delta / 100 }} DH @endif
            · Solde transport {{ $receipt->card_after / 100 }} DH
            <div>Réf. {{ $receipt->reference }}</div>
        </aside>
    @endif
    <div id="data" data-version="{{ $entries->first()?->id }}-{{ $entries->total() }}-{{ isset($accounts) ? $accounts->count() : $account->balance.'-'.$account->bank }}">
        @yield('body')
        <section class="history">
            <h2>Historique des opérations</h2>
            <div class="scroll"><table>
                <thead><tr><th>Date · Maroc</th><th>Opération</th>
                @isset($accounts)<th>Voyageur</th><th>Encaissé</th>@else<th>Banque</th>@endisset
                <th>Carte</th><th>Solde carte</th></tr></thead>
                <tbody>
                @forelse ($entries as $entry)
                    <tr>
                        <td>{{ $entry->created_at->timezone('Africa/Casablanca')->format('d/m/Y H:i:s') }}</td>
                        <td><b>{{ $entry::LABELS[$entry->kind] }}</b><div title="{{ $entry->reference }}">#{{ strtoupper(substr($entry->reference, 0, 8)) }}</div></td>
                        @isset($accounts)
                            <td>{{ $entry->account->user->name }}</td>
                            <td class="green">{{ $entry->bank_delta ? '+'.(-$entry->bank_delta / 100).' DH' : '—' }}</td>
                        @else
                            <td>{{ $entry->bank_delta ? ($entry->bank_delta / 100).' DH' : '—' }}</td>
                        @endisset
                        <td class="{{ $entry->card_delta > 0 ? 'green' : '' }}">{{ $entry->card_delta > 0 ? '+' : '' }}{{ $entry->card_delta / 100 }} DH</td>
                        <td>{{ $entry->card_after / 100 }} DH</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Aucune opération pour le moment.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if ($entries->hasPages())
                <div class="pager">
                @if ($entries->previousPageUrl()) <a href="{{ $entries->previousPageUrl() }}">Précédent</a> @endif
                {{ $entries->currentPage() }} / {{ $entries->lastPage() }}
                @if ($entries->nextPageUrl()) <a href="{{ $entries->nextPageUrl() }}">Suivant</a> @endif
                </div>
            @endif
        </section>
    </div>
</main>
    <footer class="payment-footer">
        <div class="payment-footer-inner">
            <div>
                <a class="payment-footer-brand" href="{{ route('home') }}">Essaouira<span>Bus</span></a>
                <p class="payment-footer-description">Horaires, réservations et paiement de démonstration pour vos déplacements à Essaouira.</p>
            </div>
            <nav class="payment-footer-navigation" aria-label="Navigation de pied de page">
                <a href="{{ route('home') }}">Accueil</a>
                <a href="{{ route('voyages.disponibles') }}">Voyages</a>
                <a href="{{ route('payment.index') }}">Paiements</a>
                <a href="{{ route('home') }}#about">À propos</a>
                <a href="{{ route('home') }}#contact">Contact</a>
            </nav>
            <p class="payment-footer-copy">Démo uniquement · Aucun débit bancaire réel · &copy; {{ date('Y') }} EssaouiraBus</p>
        </div>
    </footer>
<script>
const data = document.querySelector('#data');
let editing = false;
data.addEventListener('input', () => {
    editing = true;
    document.querySelector('.live').textContent = 'Actualisation suspendue pendant la saisie';
});
setInterval(async () => {
    if (document.hidden || editing || document.activeElement.closest('form')) return;
    try {
        const response = await fetch(location.href, {cache: 'no-store'});
        if (!response.ok || response.redirected) return;
        const next = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('#data');
        if (next && !editing && data.dataset.version !== next.dataset.version) {
            data.innerHTML = next.innerHTML;
            data.dataset.version = next.dataset.version;
            document.querySelector('aside')?.remove();
        }
    } catch {}
}, 5000);
</script>
</body></html>
