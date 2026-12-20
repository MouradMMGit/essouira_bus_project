<div class="bus-panel">
    @php
        $departureGroupCounts = $departureGroupCounts ?? collect();
    @endphp
    @forelse ($voyages as $voyage)
        @php
            $depart = $voyage->date_depart->timezone('Africa/Casablanca');
            $departureGroupKey = $voyage->trajet_id.'|'.$voyage->date_depart->toISOString();
            $sharedDepartureCount = $departureGroupCounts[$departureGroupKey] ?? 0;
            $matchingStop = $lieu === ''
                ? null
                : $voyage->arrets->first(fn ($arret): bool => str_contains(mb_strtolower($arret->lieu), mb_strtolower($lieu)));
            $nextStop = $matchingStop ?? $voyage->arrets->first();
            $nextArrival = $nextStop?->date_heure?->timezone('Africa/Casablanca') ?? $depart;
            $horairesArrets = $voyage->arrets->map(fn ($arret): array => [
                'lieu' => $arret->lieu,
                'heure' => $arret->date_heure?->timezone('Africa/Casablanca')->format('H:i'),
                'dateHeure' => $arret->date_heure?->toIso8601String(),
            ])->values()->all();
            $searchText = implode(' ', [
                $voyage->bus->immatriculation,
                $voyage->trajet->ville_depart,
                $voyage->trajet->destination,
                $voyage->arrets->pluck('lieu')->implode(' '),
            ]);
        @endphp
        <a class="departure-link" href="{{ route('buses.show', $voyage) }}"
           aria-label="Voir les horaires du bus {{ $voyage->bus->immatriculation }}"
           data-bus-card data-search="{{ $searchText }}"
           data-stop-times="{{ json_encode($horairesArrets, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}">
            <article class="departure">
                <img class="departure-bus-image" src="{{ asset('images/essouira-bus-logo.jpg') }}" alt="">
                <div class="departure-route">
                    <span class="bus-number-badge">Bus {{ $voyage->bus->immatriculation }}</span>
                    @if ($sharedDepartureCount > 1)
                        <span class="shared-departure-badge">{{ $sharedDepartureCount }} bus partent ensemble à {{ $depart->format('H:i') }}</span>
                    @endif
                    <h2>{{ $voyage->trajet->ville_depart }} → {{ $voyage->trajet->destination }}</h2>
                    <span>{{ $voyage->bus->categorie }} · {{ $voyage->bus->capacite }} places</span>
                </div>
                <div class="departure-arrival">
                    <span>Prochain passage</span>
                    <time datetime="{{ $nextArrival->toIso8601String() }}">
                        <strong data-next-arrival-time>{{ $nextArrival->format('H:i') }}</strong>
                        <span data-next-arrival-stop>{{ $nextStop?->lieu ?? 'Arrêt à confirmer' }}</span>
                    </time>
                </div>
                <span class="departure-seats">Voir l'horaire</span>
                <strong class="departure-fare">{{ number_format((float) $voyage->prix, 0, ',', ' ') }} DH</strong>
            </article>
        </a>
    @empty
        <p class="departure-empty">
            {{ $lieu ? 'Aucun bus de ville programmé demain ne dessert cet arrêt.' : 'Aucun départ disponible demain pour le moment.' }}
        </p>
    @endforelse
    @if ($voyages->isNotEmpty())
        <p class="departure-empty" data-search-empty role="status" aria-live="polite" hidden>
            Aucun bus ne correspond à votre recherche.
        </p>
    @endif
</div>
