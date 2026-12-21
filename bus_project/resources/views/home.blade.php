@extends('layouts.app')

@section('title', 'Accueil | EssaouiraBus')

@section('content')
<section class="hero">
    <div class="hero-content">
        <span class="hero-label">VOS DÉPLACEMENTS À ESSAOUIRA</span>

        <h1>La ville d'Essaouira, simplement.</h1>

        <p>
            Consultez les horaires des bus de ville, trouvez votre arrêt
            et réservez votre trajet au tarif de 5 DH.
        </p>

        <a href="#bus" class="hero-btn">Voir les bus de demain</a>
    </div>

    <div class="hero-image">
        <img src="{{ asset('images/essaouira-city-bus.svg') }}" alt="Illustration d'un bus de ville à Essaouira">
        <p>Votre bus pour Essaouira</p>
    </div>
</section>

<section class="home-search" id="reservation" aria-label="Rechercher un bus">
    <div class="booking-card">
        <h2>Rechercher un bus</h2>
        <p>Recherchez un arrêt, un trajet ou un numéro de bus.</p>

        <form action="{{ route('voyages.disponibles') }}" method="GET">
            <div class="form-group">
                <label for="bus-search">Arrêt, trajet ou numéro du bus</label>
                <input type="search" name="lieu" id="bus-search" maxlength="255"
                       value="{{ $lieu }}" placeholder="Ex. Médina, Centre-ville, DEMO-ESS-01" autocomplete="off">
            </div>

            <p class="booking-note">Les horaires et réservations affichés concernent demain.</p>
            <button type="submit">Rechercher</button>
        </form>
    </div>
</section>

<section class="bus-page home-bus-list" id="bus">
    @php
        $departureGroupCounts = $voyages->countBy(
            fn ($voyage): string => $voyage->trajet_id.'|'.$voyage->date_depart->toISOString(),
        );
    @endphp
    <div class="bus-heading">
        <div>
            <h2 class="section-title">Départs de demain à Essaouira</h2>
            <p class="departure-summary">
                {{ $lieu ? 'Résultats pour « '.$lieu.' »' : 'Départs locaux et arrêts desservis.' }}
            </p>
        </div>
        <strong data-result-count>{{ $voyages->count() }} bus</strong>
    </div>

    @include('voyages._departure-list', ['lieu' => $lieu, 'departureGroupCounts' => $departureGroupCounts])
</section>

<script>
    const busSearch = document.getElementById('bus-search');
    const busCards = Array.from(document.querySelectorAll('[data-bus-card]'));
    const emptySearchResults = document.querySelector('[data-search-empty]');
    const busResultCount = document.querySelector('[data-result-count]');
    const normalizeSearchText = (value) => value
        .toLocaleLowerCase('fr')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim();

    const filterBusCards = () => {
        const searchTerm = normalizeSearchText(busSearch.value);
        let visibleCount = 0;

        busCards.forEach((card) => {
            const matches = normalizeSearchText(card.dataset.search).includes(searchTerm);
            card.hidden = !matches;

            if (matches) {
                visibleCount++;
            }

            const stopTimes = JSON.parse(card.dataset.stopTimes);
            const nextStop = stopTimes.find((stop) => searchTerm !== ''
                && normalizeSearchText(stop.lieu).includes(searchTerm)) || stopTimes[0];

            if (nextStop) {
                const arrivalTime = card.querySelector('[data-next-arrival-time]');
                arrivalTime.textContent = nextStop.heure;
                arrivalTime.closest('time').dateTime = nextStop.dateHeure;
                card.querySelector('[data-next-arrival-stop]').textContent = nextStop.lieu;
            }
        });

        if (emptySearchResults) {
            emptySearchResults.hidden = visibleCount > 0;
        }

        if (busResultCount) {
            busResultCount.textContent = `${visibleCount} bus`;
        }
    };

    busSearch.addEventListener('input', filterBusCards);
    filterBusCards();
</script>

<section class="about" id="about">
    <h2>Voyagez avec confiance</h2>
    <p>
        EssaouiraBus est une plateforme de démonstration dédiée aux déplacements urbains à Essaouira.
        Retrouvez les horaires, les arrêts desservis et les départs du lendemain, puis réservez votre place en quelques étapes.
        Le tarif affiché est de 5 DH par trajet. Les paiements présentés sur le site sont simulés et ne débitent aucun compte bancaire réel.
    </p>
</section>

<section id="contact" class="contact">
    <h2>Besoin d'aide ?</h2>
    <p>Nous sommes là pour vous accompagner.</p>
</section>
@endsection
