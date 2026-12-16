@php
    $trajetId = old('trajet_id', $voyage->trajet_id ?? $trajets->first()?->id);
@endphp

<div class="auth-field">
    <label class="auth-label" for="trajet_id">Trajet</label>
    <select class="auth-input" id="trajet_id" name="trajet_id"
            onchange="document.getElementById('nouveau-trajet').disabled = this.value !== ''">
        @foreach ($trajets as $trajet)
            <option value="{{ $trajet->id }}" @selected($trajetId == $trajet->id)>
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
               value="{{ old('destination') }}" placeholder="Ex. Smimou">
        @error('destination') <p class="auth-error">{{ $message }}</p> @enderror
    </div>
    <div class="auth-field">
        <label class="auth-label" for="distance_km">Distance (km)</label>
        <input class="auth-input" type="number" id="distance_km" name="distance_km" required
               min="1" max="65535" value="{{ old('distance_km') }}">
        @error('distance_km') <p class="auth-error">{{ $message }}</p> @enderror
    </div>
</fieldset>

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
