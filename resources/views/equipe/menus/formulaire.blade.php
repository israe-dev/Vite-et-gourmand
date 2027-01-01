@use('App\Enums\TypePlat')
@extends('layouts.equipe')

@section('titre', $menu ? 'Modifier un menu' : 'Créer un menu')

@php
    $choisis = $menu?->plats->pluck('id')->all() ?? [];
    // Un plat désactivé reste proposé s'il est déjà dans ce menu.
    $proposes = $plats->filter(fn ($plat) => $plat->actif || in_array($plat->id, $choisis, true));
@endphp

@section('page')
    <div class="formulaire">
        <p><a href="{{ route('employe.menus') }}">Retour aux menus</a></p>
        <h1>{{ $menu ? 'Modifier : '.$menu->titre : 'Créer un menu' }}</h1>
        <p>Tous les champs sont obligatoires.@if ($menu) Un nouveau prix s'applique seulement aux prochaines commandes.@endif</p>

        <form class="carte" method="post" action="{{ $menu ? route('employe.menus.enregistrer', $menu->id) : route('employe.menus.ajouter') }}">
            @csrf
            @if ($menu)
                @method('PUT')
                {{-- Toujours le stock de la base, jamais l'ancienne saisie : voir CatalogueService::modifierMenu. --}}
                <input type="hidden" name="stock_affiche" value="{{ $menu->stock_commandes }}">
            @endif
            <x-champ nom="titre" libelle="Titre" maxlength="120" :valeur="$menu?->titre" />
            <x-champ nom="description" libelle="Description" type="textarea" rows="3" maxlength="2000" :valeur="$menu?->description" />
            <x-champ nom="conditions" libelle="Conditions" type="textarea" rows="3" maxlength="2000" :valeur="$menu?->conditions" aide="Délai, conservation, matériel prêté. Ce texte est mis en évidence sur la fiche du menu." />
            <div class="row">
                <div class="col-12 col-md-6"><x-champ nom="theme_id" libelle="Thème" type="select" :options="['' => 'Choisir'] + $themes->pluck('libelle', 'id')->all()" :valeur="$menu?->theme_id" /></div>
                <div class="col-12 col-md-6"><x-champ nom="regime_id" libelle="Régime" type="select" :options="['' => 'Choisir'] + $regimes->pluck('libelle', 'id')->all()" :valeur="$menu?->regime_id" /></div>
                <div class="col-12 col-md-6"><x-champ nom="prix_par_personne" libelle="Prix par personne (€)" type="number" min="0.01" max="9999.99" step="0.01" :valeur="$menu?->prix_par_personne" /></div>
                <div class="col-12 col-md-6"><x-champ nom="nb_personnes_minimum" libelle="Nombre minimum de personnes" type="number" min="1" max="1000" :valeur="$menu?->nb_personnes_minimum" /></div>
                <div class="col-12 col-md-6"><x-champ nom="delai_commande_jours" libelle="Délai de commande (jours)" type="number" min="0" max="365" :valeur="$menu?->delai_commande_jours" /></div>
                <div class="col-12 col-md-6"><x-champ nom="stock_commandes" libelle="Stock (commandes possibles)" type="number" min="0" max="10000" :valeur="$menu?->stock_commandes" /></div>
            </div>
            <h2 class="h4">Plats du menu</h2>
            <p>Les allergènes se règlent sur la page de chaque plat.</p>
            @foreach (TypePlat::cases() as $type)
                <x-cases nom="plats" :groupe="'-'.$type->value" :legende="$type->titre()" :choisis="$choisis"
                    :options="$proposes->where('type', $type)->mapWithKeys(fn ($plat) => [$plat->id => $plat->nom.($plat->actif ? '' : ' (désactivé)')])" />
            @endforeach
            <button class="btn bouton-principal" type="submit">{{ $menu ? 'Enregistrer les changements' : 'Créer le menu' }}</button>
        </form>
    </div>
@endsection
