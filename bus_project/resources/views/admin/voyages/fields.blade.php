@php
    $trajetId = old('trajet_id', $voyage->trajet_id ?? $trajets->first()?->id);
@endphp

<div class="auth-field">
    <label class="auth-label" for="trajet_id">Trajet</label>
    <select class="auth-input" id="trajet_id" name="trajet_id"
            onchange="document.getElementById('nouveau-trajet').disabled = this.value !== ''">
        @foreach ($trajets as $trajet)
            <option value="{{ $trajet->id }}" data-destination="{{ $trajet->destination }}"
                    data-distance="{{ $trajet->distance_km }}" @selected($trajetId == $trajet->id)>
                {{ $trajet->ville_depart }} → {{ $trajet->destination }}
            </option>
        @endforeach
        <option value="" @selected(!$trajetId)>Nouveau trajet</option>
    </select>
    @error('trajet_id') <p class="auth-error">{{ $message }}</p> @enderror
</div>

<fieldset id="nouveau-trajet" @disabled($trajetId)>
    <div class="auth-field">
        <label class="auth-label" for="ville_depart">Ville de départ</label>
        <input class="auth-input" id="ville_depart" name="ville_depart" required maxlength="255"
               value="{{ old('ville_depart') }}" placeholder="Ex. Essaouira">
        @error('ville_depart') <p class="auth-error">{{ $message }}</p> @enderror
    </div>
    <div class="auth-field">
        <label class="auth-label" for="destination">Destination</label>
        <input class="auth-input" id="destination" name="destination" required maxlength="255"
               value="{{ old('destination') }}" placeholder="Ex. Essaouira Gare routière">
        @error('destination') <p class="auth-error">{{ $message }}</p> @enderror
    </div>
    <div class="auth-field">
        <label class="auth-label" for="distance_km">Distance (km)</label>
        <input class="auth-input" type="number" id="distance_km" name="distance_km" required
               min="1" max="65535" value="{{ old('distance_km') }}">
        @error('distance_km') <p class="auth-error">{{ $message }}</p> @enderror
    </div>
</fieldset>

<section class="itinerary-editor">
    <div class="bus-heading">
        <h2>Horaires et arrêts</h2>
        <button class="auth-link-button" type="button" id="add-itinerary-stop">Ajouter un arrêt</button>
    </div>
    <p class="booking-note">Ajoutez les arrêts dans l'ordre. Le dernier doit être la destination. L'heure et la distance sont cumulées depuis le départ.</p>
    @error('arrets') <p class="auth-error" role="alert">{{ $message }}</p> @enderror

    <div id="itinerary-stops">
        @foreach ($arrets as $index => $arret)
            <fieldset class="itinerary-stop" data-itinerary-stop data-index="{{ $index }}"
                      @if ($loop->last) data-final-stop @endif>
                <legend>{{ $loop->last ? 'Destination' : 'Arrêt '.($index + 1) }}</legend>
                <div class="auth-field">
                    <label class="auth-label" for="arrets_{{ $index }}_lieu">Lieu</label>
                    <input class="auth-input" id="arrets_{{ $index }}_lieu" name="arrets[{{ $index }}][lieu]"
                           value="{{ old('arrets.'.$index.'.lieu', $arret['lieu']) }}" required maxlength="255"
                           @if ($loop->last) data-final-location @endif>
                    @error('arrets.'.$index.'.lieu') <p class="auth-error">{{ $message }}</p> @enderror
                </div>
                <div class="auth-field">
                    <label class="auth-label" for="arrets_{{ $index }}_date_heure">Heure de passage (Maroc)</label>
                    <input class="auth-input" type="datetime-local" id="arrets_{{ $index }}_date_heure"
                           name="arrets[{{ $index }}][date_heure]"
                           value="{{ old('arrets.'.$index.'.date_heure', $arret['date_heure']) }}" required>
                    @error('arrets.'.$index.'.date_heure') <p class="auth-error">{{ $message }}</p> @enderror
                </div>
                <div class="auth-field">
                    <label class="auth-label" for="arrets_{{ $index }}_distance_km">Distance cumulée (km)</label>
                    <input class="auth-input" type="number" id="arrets_{{ $index }}_distance_km"
                           name="arrets[{{ $index }}][distance_km]"
                           value="{{ old('arrets.'.$index.'.distance_km', $arret['distance_km']) }}"
                           min="1" max="65535" required @if ($loop->last) data-final-distance @endif>
                    @error('arrets.'.$index.'.distance_km') <p class="auth-error">{{ $message }}</p> @enderror
                </div>
                @unless ($loop->last)
                    <button class="auth-link-button" type="button" data-remove-stop>Retirer cet arrêt</button>
                @endunless
            </fieldset>
        @endforeach
    </div>
</section>

<template id="itinerary-stop-template">
    <fieldset class="itinerary-stop" data-itinerary-stop>
        <legend>Arrêt intermédiaire</legend>
        <div class="auth-field">
            <label class="auth-label" for="arrets___INDEX___lieu">Lieu</label>
            <input class="auth-input" id="arrets___INDEX___lieu" name="arrets[__INDEX__][lieu]" required maxlength="255">
        </div>
        <div class="auth-field">
            <label class="auth-label" for="arrets___INDEX___date_heure">Heure de passage (Maroc)</label>
            <input class="auth-input" type="datetime-local" id="arrets___INDEX___date_heure"
                   name="arrets[__INDEX__][date_heure]" required>
        </div>
        <div class="auth-field">
            <label class="auth-label" for="arrets___INDEX___distance_km">Distance cumulée (km)</label>
            <input class="auth-input" type="number" id="arrets___INDEX___distance_km"
                   name="arrets[__INDEX__][distance_km]" min="1" max="65535" required>
        </div>
        <button class="auth-link-button" type="button" data-remove-stop>Retirer cet arrêt</button>
    </fieldset>
</template>

<div class="auth-field">
    <label class="auth-label" for="bus_id">Bus</label>
    <select class="auth-input" name="bus_id" id="bus_id" required>
        @foreach ($buses as $bus)
            <option value="{{ $bus->id }}" @selected(old('bus_id', $voyage->bus_id) == $bus->id)>
                {{ $bus->immatriculation }} · {{ $bus->categorie }} · {{ $bus->capacite }} places
            </option>
        @endforeach
    </select>
    @error('bus_id') <p class="auth-error">{{ $message }}</p> @enderror
</div>

<div class="auth-field">
    <label class="auth-label" for="date_depart">Date et heure de départ (Maroc)</label>
    <input class="auth-input" type="datetime-local" name="date_depart" id="date_depart" required
           value="{{ old('date_depart', $voyage->date_depart?->timezone('Africa/Casablanca')->format('Y-m-d\TH:i')) }}">
    @error('date_depart') <p class="auth-error">{{ $message }}</p> @enderror
</div>

<div class="auth-field">
    <label class="auth-label" for="prix">Prix par place (DH)</label>
    <input class="auth-input" type="number" id="prix" name="prix" required
           min="0" max="999999.99" step="0.01" value="{{ old('prix', $voyage->prix) }}">
    @error('prix') <p class="auth-error">{{ $message }}</p> @enderror
</div>

<div class="auth-field">
    <label class="auth-label" for="statut">Statut</label>
    <select class="auth-input" name="statut" id="statut" required>
        @foreach ($voyage::STATUTS as $valeur => $libelle)
            <option value="{{ $valeur }}" @selected(old('statut', $voyage->statut ?? 'programme') === $valeur)>
                {{ $libelle }}
            </option>
        @endforeach
    </select>
    @error('statut') <p class="auth-error">{{ $message }}</p> @enderror
</div>

<script>
    const itineraryStops = document.getElementById('itinerary-stops');
    const addStopButton = document.getElementById('add-itinerary-stop');
    const routeSelect = document.getElementById('trajet_id');
    const finalStop = () => itineraryStops.querySelector('[data-final-stop]');

    addStopButton.addEventListener('click', () => {
        const indices = Array.from(itineraryStops.querySelectorAll('[data-itinerary-stop]'))
            .map((stop) => Number(stop.dataset.index));
        const index = Math.max(-1, ...indices) + 1;
        const newStop = document.getElementById('itinerary-stop-template').content.cloneNode(true);

        newStop.querySelector('[data-itinerary-stop]').dataset.index = String(index);
        newStop.querySelectorAll('[name], [id], [for]').forEach((element) => {
            ['name', 'id', 'for'].forEach((attribute) => {
                if (element.hasAttribute(attribute)) {
                    element.setAttribute(attribute, element.getAttribute(attribute).replaceAll('__INDEX__', String(index)));
                }
            });
        });
        itineraryStops.insertBefore(newStop, finalStop());
    });

    itineraryStops.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-stop]');
        if (removeButton) {
            removeButton.closest('[data-itinerary-stop]').remove();
        }
    });

    const syncDestination = () => {
        const stop = finalStop();
        if (!stop) {
            return;
        }

        const selectedRoute = routeSelect.selectedOptions[0];
        const destination = routeSelect.value
            ? selectedRoute.dataset.destination
            : document.getElementById('destination').value;
        const distance = routeSelect.value
            ? selectedRoute.dataset.distance
            : document.getElementById('distance_km').value;

        stop.querySelector('[data-final-location]').value = destination || '';
        stop.querySelector('[data-final-distance]').value = distance || '';
    };

    routeSelect.addEventListener('change', syncDestination);
    document.getElementById('destination').addEventListener('input', syncDestination);
    document.getElementById('distance_km').addEventListener('input', syncDestination);
</script>
