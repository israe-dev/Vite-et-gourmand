@use('App\Enums\FourchettePrix')
@extends('layouts.public')

@section('titre', 'Nos menus')
@section('description', 'Tous les menus de Vite & Gourmand, à filtrer par prix, thème, régime et nombre de personnes.')

@push('scripts')
    <script src="{{ asset('js/filtres.js') }}" defer></script>
@endpush

@php
    $fourchettes = collect(FourchettePrix::cases())->mapWithKeys(fn ($f) => [$f->value => $f->libelle()]);
@endphp

@section('contenu')
    <div class="container section">
        <h1>Nos menus</h1>
        <p>Choisissez vos filtres : la liste se met à jour toute seule.</p>

        <form class="carte filtres" method="get" action="{{ route('menus') }}" aria-label="Filtrer les menus"
            data-filtres="{{ route('menus.filtrer') }}">
            <x-champ nom="prix_max" libelle="Prix maximum par personne (€)" type="number" min="1" max="1000" step="0.01" :valeur="$filtres['prix_max'] ?? ''" :obligatoire="false" />
            <x-champ nom="fourchette" libelle="Fourchette de prix" type="select" :options="['' => 'Toutes'] + $fourchettes->all()" :valeur="$filtres['fourchette'] ?? ''" :obligatoire="false" />
            <x-champ nom="theme" libelle="Thème" type="select" :options="['' => 'Tous'] + $themes->pluck('libelle', 'id')->all()" :valeur="$filtres['theme'] ?? ''" :obligatoire="false" />
            <x-champ nom="regime" libelle="Régime" type="select" :options="['' => 'Tous'] + $regimes->pluck('libelle', 'id')->all()" :valeur="$filtres['regime'] ?? ''" :obligatoire="false" />
            <x-champ nom="personnes" libelle="Nombre de personnes" type="number" min="1" max="1000" :valeur="$filtres['personnes'] ?? ''" :obligatoire="false" />
            <div class="filtres-actions">
                <button class="btn bouton-principal" type="submit">Filtrer</button>
                <a href="{{ route('menus') }}">Effacer les filtres</a>
            </div>
        </form>

        {{-- Cette zone reste en place : son changement de texte est lu à voix haute. --}}
        <p class="annonce" id="annonce-menus" role="status" aria-live="polite">{{ $annonce }}</p>
        <div id="liste-menus">
            @include('menus.liste')
        </div>
    </div>
@endsection
