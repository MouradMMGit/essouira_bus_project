@extends('layouts.app')

@section('title', 'Itinéraire du bus | EssaouiraBus')

@section('content')
<section class="bus-page">
    <div class="bus-heading">
        <div>
            <p class="departure-summary">{{ $voyage->date_depart->timezone('Africa/Casablanca')->format('d/m/Y') }}</p>
            <h1>{{ $voyage->arrets->first()->lieu }} → {{ $voyage->arrets->last()->lieu }}</h1>
            <a class="google-map-link" target="_blank" rel="noopener noreferrer"
               href="https://www.google.com/maps/dir/?{{ http_build_query([
                   'api' => '1',
                   'origin' => $voyage->arrets->first()->lieu.', Essaouira, Morocco',
                   'destination' => $voyage->arrets->last()->lieu.', Essaouira, Morocco',
                   'travelmode' => 'transit',
               ]) }}">
                Voir l'itinéraire sur Google Maps
            </a>
        </div>
        <a class="auth-link" href="{{ route('voyages.disponibles') }}">Retour aux départs</a>
    </div>

    <div class="bus-panel trip-overview">
        <div>
            <span>Bus</span>
            <strong>{{ $voyage->bus->immatriculation }} · {{ $voyage->bus->categorie }}</strong>
        </div>
        <div>
            <span>Départ</span>
            <strong>{{ $voyage->date_depart->timezone('Africa/Casablanca')->format('H:i') }}</strong>
        </div>
        <div>
            <span>Capacité</span>
            <strong>{{ $voyage->bus->capacite }} places</strong>
        </div>
        <div>
            <span>Tarif fixe par personne</span>
            <strong>{{ number_format((float) $voyage->prix, 0, ',', ' ') }} DH</strong>
        </div>
    </div>

    <h2 class="section-title">Horaires complets du bus pour demain</h2>
    <p class="booking-note">Chaque départ comprend tous les arrêts prévus sur le trajet.</p>
    <div class="bus-day-schedule">
        @foreach ($voyagesDuJour as $voyageDuJour)
            <section class="bus-panel bus-run">
                <div class="bus-run-heading">
                    <h3>Départ {{ $voyageDuJour->date_depart->timezone('Africa/Casablanca')->format('H:i') }}</h3>
                    @if ($voyageDuJour->is($voyage))
                        <a class="bus-run-action" href="#booking">Réserver ce départ</a>
                    @else
                        <a class="bus-run-action" href="{{ route('buses.show', $voyageDuJour) }}#booking">
                            Choisir ce départ
                        </a>
                    @endif
                </div>
                <ol class="itinerary">
                    @foreach ($voyageDuJour->arrets as $arret)
                        <li @class(['itinerary-next' => $arret->id === $prochainArretId])>
                            <time datetime="{{ $arret->date_heure->toIso8601String() }}">
                                {{ $arret->date_heure->timezone('Africa/Casablanca')->format('H:i') }}
                            </time>
                            <div>
                                <strong>{{ $arret->lieu }}</strong>
                                <span>{{ $loop->first ? 'Départ' : ($loop->last ? 'Arrivée' : 'Arrêt') }}</span>
                                @if ($arret->id === $prochainArretId)
                                    <span class="next-stop-badge">Prochain arrêt</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endforeach
    </div>

    <section class="bus-panel booking-panel" id="booking">
        @if ($reserver)
            <h2>Réserver le départ de {{ $voyage->date_depart->timezone('Africa/Casablanca')->format('H:i') }}</h2>
            <p class="booking-note">
                Réservation pour le bus {{ $voyage->bus->immatriculation }} à cette heure uniquement.
                Les places sont comptées sur la portion choisie, au tarif fixe de
                {{ number_format((float) $voyage->prix, 0, ',', ' ') }} DH par personne.
            </p>

            <form class="bus-form" method="POST" action="{{ route('orders.store', $voyage) }}">
                @csrf
                @error('voyage')
                    <p class="auth-error" role="alert">{{ $message }}</p>
                @enderror
                <div class="auth-field">
                    <label class="auth-label" for="depart_arret_id">Monter à</label>
                    <select class="auth-input" id="depart_arret_id" name="depart_arret_id" required>
                        @foreach ($voyage->arrets->slice(0, -1) as $arret)
                            <option value="{{ $arret->id }}" data-position="{{ $arret->position }}"
                                data-date-time="{{ $arret->date_heure->toIso8601String() }}"
                                data-display-time="{{ $arret->date_heure->timezone('Africa/Casablanca')->format('H:i') }}"
                                @selected(old('depart_arret_id', $voyage->arrets->first()->id) == $arret->id)>
                                {{ $arret->lieu }} · {{ $arret->date_heure->timezone('Africa/Casablanca')->format('d/m H:i') }}
                            </option>
                        @endforeach
                    </select>
                    @error('depart_arret_id')
                        <p class="auth-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="arrivee_arret_id">Descendre à</label>
                    <select class="auth-input" id="arrivee_arret_id" name="arrivee_arret_id" required>
                        @foreach ($voyage->arrets->skip(1) as $arret)
                            <option value="{{ $arret->id }}" data-position="{{ $arret->position }}"
                                data-date-time="{{ $arret->date_heure->toIso8601String() }}"
                                data-display-time="{{ $arret->date_heure->timezone('Africa/Casablanca')->format('H:i') }}"
                                @selected(old('arrivee_arret_id', $voyage->arrets->last()->id) == $arret->id)>
                                {{ $arret->lieu }} · {{ $arret->date_heure->timezone('Africa/Casablanca')->format('d/m H:i') }}
                            </option>
                        @endforeach
                    </select>
                    @error('arrivee_arret_id')
                        <p class="auth-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <p class="booking-note" id="booking-duration" role="status" aria-live="polite">
                    La durée estimée s'affiche selon les arrêts sélectionnés.
                </p>

                <div class="auth-field">
                    <label class="auth-label" for="nombre_places">Nombre de places</label>
                    <input class="auth-input" type="number" id="nombre_places" name="nombre_places"
                           min="1" max="{{ $voyage->bus->capacite }}" value="{{ old('nombre_places', 1) }}" required>
                    <p class="booking-note">Maximum pour ce bus : {{ $voyage->bus->capacite }} places. Les places réellement libres seront vérifiées à la réservation.</p>
                    @error('nombre_places')
                        <p class="auth-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button class="register-btn" type="submit">Continuer la réservation</button>
            </form>
        @else
            <h2>Réserver le départ de {{ $voyage->date_depart->timezone('Africa/Casablanca')->format('H:i') }}</h2>
            <p>Connectez-vous pour choisir vos arrêts et réserver ce départ du bus {{ $voyage->bus->immatriculation }}.</p>
            <a class="register-btn" href="{{ route('orders.create', $voyage) }}">Se connecter pour réserver ce départ</a>
        @endif
    </section>
</section>

<script>
    const boardingSelect = document.getElementById('depart_arret_id');
    const arrivalSelect = document.getElementById('arrivee_arret_id');
    const bookingDuration = document.getElementById('booking-duration');

    if (boardingSelect && arrivalSelect && bookingDuration) {
        const updateBookingDuration = () => {
            const boardingOption = boardingSelect.selectedOptions[0];
            const arrivalOption = arrivalSelect.selectedOptions[0];
            const boardingTime = new Date(boardingOption.dataset.dateTime);
            const arrivalTime = new Date(arrivalOption.dataset.dateTime);
            const durationMinutes = Math.round((arrivalTime - boardingTime) / 60000);
            const hours = Math.floor(durationMinutes / 60);
            const minutes = durationMinutes % 60;
            const duration = hours > 0
                ? `${hours} h${minutes > 0 ? ` ${minutes} min` : ''}`
                : `${minutes} min`;

            bookingDuration.textContent = `Durée estimée entre ces arrêts : ${duration} (de ${boardingOption.dataset.displayTime} à ${arrivalOption.dataset.displayTime}).`;
        };

        const updateArrivalOptions = () => {
            const boardingPosition = Number(boardingSelect.selectedOptions[0].dataset.position);

            Array.from(arrivalSelect.options).forEach((option) => {
                option.hidden = Number(option.dataset.position) <= boardingPosition;
            });

            if (arrivalSelect.selectedOptions[0].hidden) {
                const nextAvailable = Array.from(arrivalSelect.options).find((option) => !option.hidden);
                if (nextAvailable) {
                    nextAvailable.selected = true;
                }
            }

            updateBookingDuration();
        };

        boardingSelect.addEventListener('change', updateArrivalOptions);
        arrivalSelect.addEventListener('change', updateBookingDuration);
        updateArrivalOptions();
    }
</script>
@endsection
