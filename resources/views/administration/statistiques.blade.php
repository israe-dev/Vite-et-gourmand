@extends('layouts.equipe')

@section('titre', 'Dashboard')

@push('scripts')
    <script src="{{ asset('vendor/chartjs/chart-4.6.4.umd.min.js') }}" defer></script>
    <script src="{{ asset('js/statistiques.js') }}" defer></script>
@endpush

@section('page')
    <h1>Dashboard</h1>
    <h2 class="h4">Statistiques par menu</h2>
    <p>Montants des menus, remise comprise. La livraison et les commandes annulées ne sont pas comptées. La période porte sur la date de la commande.</p>

    <form class="carte filtres" method="get" action="{{ route('admin.statistiques') }}" aria-label="Filtrer les statistiques" data-statistiques="{{ route('admin.statistiques.filtrer') }}">
        <x-champ nom="menu" libelle="Menu" type="select" :options="['' => 'Tous'] + ($resultat['menus'] ?? [])" :valeur="$filtres['menu'] ?? ''" :obligatoire="false" />
        <x-champ nom="debut" libelle="Du" type="date" :valeur="$filtres['debut'] ?? ''" :obligatoire="false" />
        <x-champ nom="fin" libelle="Au (jour compris)" type="date" :valeur="$filtres['fin'] ?? ''" :obligatoire="false" />
        <div class="filtres-actions">
            <button class="btn bouton-principal" type="submit">Filtrer</button>
            <a href="{{ route('admin.statistiques') }}">Effacer les filtres</a>
        </div>
    </form>

    {{-- Cette zone reste en place : son changement de texte est lu à voix haute. --}}
    <p class="annonce" id="annonce-statistiques" role="status" aria-live="polite"></p>

    {{-- Affichés par statistiques.js. Sans JavaScript, le tableau donne les mêmes chiffres. --}}
    <div class="row g-4" id="graphiques" hidden>
        <section class="col-12 col-lg-6" aria-labelledby="titre-nombre">
            <h2 id="titre-nombre" class="h4">Nombre de commandes</h2>
            <div class="graphique"><canvas data-graphique="nombre" role="img" aria-label="Barres comparant le nombre de commandes de chaque menu. Les mêmes chiffres sont dans le tableau."></canvas></div>
        </section>
        <section class="col-12 col-lg-6" aria-labelledby="titre-ca">
            <h2 id="titre-ca" class="h4">Chiffre d'affaires (€)</h2>
            <div class="graphique"><canvas data-graphique="ca" role="img" aria-label="Barres comparant le chiffre d'affaires de chaque menu. Les mêmes chiffres sont dans le tableau."></canvas></div>
        </section>
    </div>

    <div id="tableau-statistiques">
        @include('administration.tableau')
    </div>
@endsection
