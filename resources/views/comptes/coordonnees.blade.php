{{-- Champs communs à l'inscription et au profil. $utilisateur est vide à l'inscription. --}}
<div class="row">
    <div class="col-12 col-md-6">
        <x-champ nom="prenom" libelle="Prénom" :valeur="$utilisateur?->prenom" :obligatoire="$obligatoire" maxlength="100" autocomplete="given-name" />
    </div>
    <div class="col-12 col-md-6">
        <x-champ nom="nom" libelle="Nom" :valeur="$utilisateur?->nom" :obligatoire="$obligatoire" maxlength="100" autocomplete="family-name" />
    </div>
</div>
<x-champ nom="telephone" libelle="Téléphone mobile (GSM)" type="tel" :valeur="$utilisateur?->telephone" :obligatoire="$obligatoire" autocomplete="tel" aide="10 chiffres, par exemple 06 12 34 56 78." />
<x-champ nom="adresse" libelle="Adresse (numéro et rue)" :valeur="$utilisateur?->adresse" :obligatoire="$obligatoire" maxlength="255" autocomplete="street-address" />
<div class="row">
    <div class="col-12 col-md-4">
        <x-champ nom="code_postal" libelle="Code postal" :valeur="$utilisateur?->code_postal" :obligatoire="$obligatoire" inputmode="numeric" maxlength="5" autocomplete="postal-code" />
    </div>
    <div class="col-12 col-md-8">
        <x-champ nom="ville" libelle="Ville" :valeur="$utilisateur?->ville" :obligatoire="$obligatoire" maxlength="100" autocomplete="address-level2" />
    </div>
</div>
