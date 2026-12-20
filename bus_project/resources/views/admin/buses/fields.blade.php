<div class="auth-field">
    <label class="auth-label" for="immatriculation">Immatriculation</label>
    <input class="auth-input" id="immatriculation" name="immatriculation" required maxlength="50"
           value="{{ old('immatriculation', $bus->immatriculation ?? '') }}">
    @error('immatriculation') <p class="auth-error">{{ $message }}</p> @enderror
</div>

<div class="auth-field">
    <label class="auth-label" for="categorie">Catégorie</label>
    <input class="auth-input" id="categorie" name="categorie" required maxlength="100"
           value="{{ old('categorie', $bus->categorie ?? '') }}" placeholder="Ex. Confort">
    @error('categorie') <p class="auth-error">{{ $message }}</p> @enderror
</div>

<div class="auth-field">
    <label class="auth-label" for="capacite">Nombre de sièges</label>
    <input class="auth-input" type="number" id="capacite" name="capacite" required min="1" max="65535"
           value="{{ old('capacite', $bus->capacite ?? '') }}">
    @error('capacite') <p class="auth-error">{{ $message }}</p> @enderror
</div>
