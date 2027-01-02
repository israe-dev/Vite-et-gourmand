@use('App\Enums\StatutCommande')
@use('App\Support\Affichage')
@extends('layouts.equipe')

@section('titre', 'Commandes des clients')

@php
    $statuts = collect(StatutCommande::cases())->mapWithKeys(fn ($statut) => [$statut->value => $statut->libelle()]);
@endphp

@section('page')
    <h1>Commandes des clients</h1>

    <form class="carte filtres filtres-commandes" method="get" action="{{ route('employe.commandes') }}" aria-label="Filtrer les commandes">
        <x-champ nom="statut" libelle="Statut" type="select" :options="['' => 'Tous'] + $statuts->all()" :valeur="$filtres['statut'] ?? ''" :obligatoire="false" />
        <x-champ nom="client" libelle="Client (nom ou e-mail)" maxlength="100" :valeur="$filtres['client'] ?? ''" :obligatoire="false" />
        <div class="filtres-actions">
            <button class="btn bouton-principal" type="submit">Filtrer</button>
            <a href="{{ route('employe.commandes') }}">Effacer les filtres</a>
        </div>
    </form>

    <p class="annonce">Nombre de commandes : {{ $commandes->total() }}</p>

    @if ($commandes->isEmpty())
        <p class="carte carte-bloc">Aucune commande à afficher.</p>
    @else
        {{-- Sur petit écran, le CSS montre chaque ligne comme une carte. Les rôles gardent alors la table pour les lecteurs d'écran. --}}
        <table class="table-commandes" role="table">
            <caption class="visually-hidden">Commandes des clients, de la plus récente à la plus ancienne</caption>
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">Référence</th>
                    <th scope="col" role="columnheader">Client</th>
                    <th scope="col" role="columnheader">Menu</th>
                    <th scope="col" role="columnheader">Prestation</th>
                    <th class="col-total" scope="col" role="columnheader">Total</th>
                    <th scope="col" role="columnheader">Statut</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @foreach ($commandes as $commande)
                    <tr role="row">
                        <th class="col-reference" scope="row" role="rowheader"><a href="{{ route('employe.commandes.detail', $commande->id) }}">{{ $commande->reference }}</a></th>
                        <td class="col-client coupure" role="cell">{{ $commande->utilisateur->nomAffiche() }}</td>
                        <td class="col-menu" role="cell"><span>{{ $commande->menu->titre }}</span><span class="virgule">, </span><span class="discret">{{ $commande->nombre_personnes }} personnes</span></td>
                        <td class="col-prestation" role="cell"><span>{{ Affichage::date($commande->date_prestation) }}</span><span class="virgule">, </span><span>{{ Affichage::heure($commande->heure_livraison) }}</span></td>
                        <td class="col-total" role="cell">{{ Affichage::euros($commande->total) }}</td>
                        <td class="col-statut" role="cell"><x-badge-statut :statut="$commande->statut" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{ $commandes->links('partiels.pagination') }}
@endsection
