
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

        <a href="{{ route('voyages.disponibles') }}" class="hero-btn">
            Voir les voyages disponibles
        </a>
    </div>

    <div class="booking-card" id="reservation">
        <h2>Planifiez votre voyage</h2>
        <p>Où souhaitez-vous aller ?</p>

        <form action="{{ route('voyages.disponibles') }}" method="GET">
            <div class="form-group">
                <label for="trajet_id">Trajet</label>
                <select name="trajet_id" id="trajet_id" @disabled($trajets->isEmpty())>
                    <option value="">{{ $trajets->isEmpty() ? 'Aucun trajet disponible' : 'Tous les trajets' }}</option>
                    @foreach ($trajets as $trajet)
                        <option value="{{ $trajet->id }}" @selected(old('trajet_id') == $trajet->id)>
                            {{ $trajet->ville_depart }} → {{ $trajet->destination }}
                        </option>
                    @endforeach
                </select>
                @error('trajet_id') <span class="auth-error" role="alert">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="date_depart">Date de départ</label>
                <input type="date" name="date_depart" id="date_depart" min="{{ now('Africa/Casablanca')->toDateString() }}"
                       value="{{ old('date_depart') }}">
                @error('date_depart') <span class="auth-error" role="alert">{{ $message }}</span> @enderror
            </div>

            <button type="submit" @disabled($trajets->isEmpty())>Rechercher un voyage</button>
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
