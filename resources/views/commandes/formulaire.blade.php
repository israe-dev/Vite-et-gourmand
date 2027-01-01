@extends('layouts.public')

@section('titre', 'Commander : '.$menu->titre)

@push('scripts')
    <script src="{{ asset('js/commande.js') }}" defer></script>
@endpush

@section('contenu')
    <div class="container section formulaire">
        <p><a href="{{ route('menus.detail', $menu->id) }}">Retour au menu</a></p>
        <h1>Commander : {{ $menu->titre }}</h1>

        <section class="conditions" aria-labelledby="titre-conditions">
            <h2 id="titre-conditions" class="h4">Conditions de ce menu</h2>
            <p class="mb-0">{{ $menu->conditions }}</p>
        </section>

        <section class="carte carte-commande" aria-labelledby="titre-client">
            <h2 id="titre-client" class="h4">Vos coordonnées</h2>
            <p>{{ $client->prenom }} {{ $client->nom }}<br>{{ $client->email }}<br>{{ $client->telephone }}</p>
            <p class="mb-0"><a href="{{ route('profil') }}">Modifier mes coordonnées</a></p>
        </section>

        <form class="carte carte-commande" method="post" action="{{ route('commande.recapituler', $menu->id) }}" data-prix="{{ route('commande.prix', $menu->id) }}">
            @csrf
            @include('commandes.champs-livraison', [
                'dateMinimum' => $menu->premiereDatePossible()->format('Y-m-d'),
                'texteSansJavaScript' => 'Le prix détaillé est affiché à l\'étape suivante, avant la validation.',
                'valeurs' => [
                    'nombre_personnes' => $menu->nb_personnes_minimum,
                    'date_prestation' => '',
                    'heure_livraison' => '',
                    'adresse_livraison' => $client->adresse,
                    'code_postal_livraison' => $client->code_postal,
                    'ville_livraison' => $client->ville,
                ],
            ])
            <button class="btn bouton-principal" type="submit">Voir le récapitulatif</button>
        </form>
    </div>
@endsection
