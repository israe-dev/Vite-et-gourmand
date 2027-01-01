@use('App\Enums\StatutCommande')
@use('App\Support\Affichage')
@extends('layouts.equipe')

@section('titre', 'Commandes des clients')

@php
    $statuts = collect(StatutCommande::cases())->mapWithKeys(fn ($statut) => [$statut->value => $statut->libelle()]);
@endphp

@section('page')
    <h1>Commandes des clients</h1>

    <form class="carte filtres" method="get" action="{{ route('employe.commandes') }}" aria-label="Filtrer les commandes">
        <x-champ nom="statut" libelle="Statut" type="select" :options="['' => 'Tous'] + $statuts->all()" :valeur="$filtres['statut'] ?? ''" :obligatoire="false" />
        <x-champ nom="client" libelle="Client (nom ou e-mail)" maxlength="100" :valeur="$filtres['client'] ?? ''" :obligatoire="false" />
        <div class="filtres-actions">
            <button class="btn bouton-principal" type="submit">Filtrer</button>
            <a href="{{ route('employe.commandes') }}">Effacer les filtres</a>
        </div>
    </form>

    <p class="annonce">Nombre de commandes : {{ $commandes->total() }}</p>

    <ul class="lignes list-unstyled">
        @foreach ($commandes as $commande)
            <li>
                <div>
                    <h2 class="h5"><a href="{{ route('employe.commandes.detail', $commande->id) }}">{{ $commande->reference }}</a></h2>
                    <p>{{ $commande->utilisateur->nomAffiche() }}<br>{{ $commande->menu->titre }}, {{ $commande->nombre_personnes }} personnes</p>
                </div>
                <p>Le {{ Affichage::date($commande->date_prestation) }} à {{ Affichage::heure($commande->heure_livraison) }}<br>{{ Affichage::euros($commande->total) }}</p>
                <p class="etiquettes"><span>{{ $commande->statut->libelle() }}</span></p>
            </li>
        @endforeach
    </ul>

    {{ $commandes->links('partiels.pagination') }}
@endsection
