@extends('layouts.app')

@section('title', 'Accueil | EssaouiraBus')

@section('content')
<section class="hero">
    <div class="hero-content">
        <span class="hero-label">VOS DÉPLACEMENTS À ESSAOUIRA</span>

        <h1>La ville d'Essaouira, simplement.</h1>

        <p>
            Consultez les horaires des bus de ville et trouvez facilement votre arrêt à Essaouira.
            Le tarif indicatif est de 5 DH par trajet.
        </p>

        <a href="{{ route('voyages.disponibles') }}" class="hero-btn">Explorer les voyages</a>
    </div>

    <div class="hero-image" role="group" aria-label="Images de transport et d'Essaouira">
        <div class="hero-photo-main">
            <img src="{{ asset('images/hero-essaouira-coastal-bus.jpeg') }}" alt="Autocar bleu sur une route côtière près d'Essaouira">
        </div>
        <div class="hero-photo-secondary">
            <img src="{{ asset('images/hero-transit-traveler.jpg') }}" alt="Voyageur debout à bord d'un transport collectif">
        </div>
        <p class="hero-image-caption">En route vers Essaouira</p>
    </div>
</section>

<section class="home-search" id="reservation" aria-label="Rechercher un bus">
    <div class="booking-card">
        <h2>Rechercher un bus</h2>
        <p>Recherchez un arrêt, un trajet ou un numéro de bus.</p>

        <form action="{{ route('home') }}" method="GET">
            <div class="form-group">
                <label for="bus-search">Arrêt, trajet ou numéro du bus</label>
                <input type="search" name="lieu" id="bus-search" maxlength="255"
                       value="{{ $lieu }}" placeholder="Ex. Médina, Centre-ville, DEMO-ESS-01" autocomplete="off">
            </div>

            <p class="booking-note">Les horaires affichés concernent les départs de demain.</p>
            <button type="submit">Rechercher</button>
        </form>
    </div>
</section>

<section class="bus-page home-voyages" id="voyages">
    <div class="bus-heading">
        <div>
            <h2 class="home-voyages-title">Départs disponibles demain à Essaouira</h2>
            <p class="departure-summary">
                @if ($filtres['lieu'])
                    Bus desservant « {{ $filtres['lieu'] }} » dans Essaouira
                @else
                    Choisissez un bus pour consulter ses arrêts et horaires.
                @endif
            </p>
        </div>
        <a class="auth-link" href="{{ route('voyages.disponibles') }}">Voir tous les départs</a>
    </div>

    @include('voyages._departure-list', ['lieu' => $filtres['lieu']])

    <div class="bus-pagination">
        {{ $voyages->links() }}
    </div>
</section>

<section class="about" id="about">
    <div class="about-image">
        <img src="{{ asset('images/about-community.jpg') }}" alt="Illustration d'une équipe qui collabore autour d'un ordinateur">
    </div>
    <div class="about-content">
        <span class="hero-label">À PROPOS D'ESSAOUIRABUS</span>
        <h2>Une mobilité plus simple à Essaouira</h2>
        <p>
            EssaouiraBus est une plateforme de démonstration conçue pour rendre les informations sur les déplacements
            urbains à Essaouira plus faciles à trouver. Elle rassemble les horaires du lendemain, les itinéraires,
            les arrêts desservis et les renseignements utiles pour préparer un trajet.
        </p>
        <p>
            Depuis la page Voyages, vous pouvez parcourir les départs disponibles, rechercher un arrêt ou un numéro de bus
            et consulter les horaires détaillés de chaque ligne. Le tarif indicatif affiché est de 5 DH par trajet.
        </p>
        <p>
            Notre objectif est de proposer une expérience claire et accessible aux habitants comme aux visiteurs,
            tout en mettant en valeur les quartiers et les points de repère d'Essaouira.
        </p>
        <p>
            Le site sert actuellement de démonstration : les horaires et les paiements présentés ne constituent pas
            un service de transport en temps réel, et aucun compte bancaire réel n'est débité.
        </p>
    </div>
</section>

@endsection
