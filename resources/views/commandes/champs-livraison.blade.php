{{-- Champs communs à la commande et à sa modification. $valeurs contient les textes de départ. --}}
<x-champ nom="nombre_personnes" libelle="Nombre de personnes" type="number" :min="$menu->nb_personnes_minimum" max="1000" :valeur="$valeurs['nombre_personnes']"
    :aide="$menu->nb_personnes_minimum.' personnes minimum. Remise de 10 % sur le menu à partir de '.($menu->nb_personnes_minimum + 5).' personnes.'" />
<div class="row">
    <div class="col-12 col-md-6">
        <x-champ nom="date_prestation" libelle="Date de la prestation" type="date" :min="$dateMinimum" :valeur="$valeurs['date_prestation']"
            :aide="'À commander au moins '.$menu->delai_commande_jours.' jours avant.'" />
    </div>
    <div class="col-12 col-md-6">
        <x-champ nom="heure_livraison" libelle="Heure de livraison" type="time" :valeur="$valeurs['heure_livraison']" />
    </div>
</div>
<x-champ nom="adresse_livraison" libelle="Adresse de livraison (numéro et rue)" maxlength="255" autocomplete="street-address" :valeur="$valeurs['adresse_livraison']" />
<div class="row">
    <div class="col-12 col-md-4">
        <x-champ nom="code_postal_livraison" libelle="Code postal" inputmode="numeric" maxlength="5" autocomplete="postal-code" :valeur="$valeurs['code_postal_livraison']" />
    </div>
    <div class="col-12 col-md-8">
        <x-champ nom="ville_livraison" libelle="Ville" maxlength="100" autocomplete="address-level2" :valeur="$valeurs['ville_livraison']" />
    </div>
</div>
<section class="prix-direct" aria-labelledby="titre-prix">
    <h2 id="titre-prix" class="h4">Prix</h2>
    <div data-zone-prix role="status">
        <p class="mb-0">{{ $texteSansJavaScript }}</p>
    </div>
</section>
