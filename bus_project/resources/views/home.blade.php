
@extends('layouts.app')

@section('title', 'Accueil | Essouira Bus')

@section('content')

<section class="hero">

    <div class="hero-content">
        <span class="hero-label">VOTRE VOYAGE COMMENCE ICI</span>

        <h1>Voyagez en toute simplicité avec Essouira Bus.</h1>

        <p>
            Découvrez une nouvelle façon de voyager.
            Réservez vos trajets en bus facilement et profitez
            d'un voyage confortable.
        </p>

        <a href="#reservation" class="hero-btn">
            Trouver un voyage
        </a>
    </div>

    <div class="booking-card" id="reservation">
        <h2>Planifiez votre voyage</h2>
        <p>Où souhaitez-vous aller ?</p>

        <form>
            <div class="form-group">
                <label>Ville de départ</label>
                <input type="text" placeholder="Ex : Essaouira">
            </div>

            <div class="form-group">
                <label>Ville d'arrivée</label>
                <input type="text" placeholder="Ex : Marrakech">
            </div>

            <div class="form-group">
                <label>Date de départ</label>
                <input type="date">
            </div>

            <button type="button">Rechercher un bus</button>
        </form>
    </div>

</section>

<section class="about" id="about">
    <h2>Voyagez avec confiance</h2>
    <p>
        Essouira Bus vous accompagne pour rendre
        vos déplacements plus simples et agréables.
    </p>
</section>

<section id="contact" class="contact">
    <h2>Besoin d'aide ?</h2>
    <p>Nous sommes là pour vous accompagner.</p>
</section>

@endsection
