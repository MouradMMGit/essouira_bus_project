<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title') · EssaouiraBus</title>
    <link rel="stylesheet" href="{{ asset('css/payment.css') }}">
</head>
<body>
<header><nav>
    <a href="{{ route('home') }}" class="brand"><img src="{{ asset('images/essouira-bus-logo.jpg') }}" alt=""> Essaouira<span>Bus</span></a>
    <small>Simulation · MAD</small>
    <form action="{{ route('logout') }}" method="post">@csrf <button class="quiet">Déconnexion</button></form>
</nav></header>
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
    <div id="data" data-version="{{ $entries->first()?->id }}-{{ $entries->total() }}-{{ isset($accounts) ? $accounts->count().'-'.$passes : (int) $account->active() }}">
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
<footer class="payment-footer">Démonstration pédagogique · Aucun débit bancaire réel · Ne saisissez aucune donnée bancaire.</footer>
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
