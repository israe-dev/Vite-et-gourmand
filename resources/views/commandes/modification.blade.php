@extends('layouts.public')

@section('titre', 'Modifier la commande '.$commande->reference)

@push('scripts')
    <script src="{{ asset('js/commande.js') }}" defer></script>
@endpush

@section('contenu')
    <div class="container section formulaire">
        <p><a href="{{ route('commandes.detail', $commande->id) }}">Retour à la commande</a></p>
        <h1>Modifier la commande {{ $commande->reference }}</h1>
        <p>{{ $commande->menu->titre }}. Le menu ne peut pas être changé : pour un autre menu, annulez cette commande puis passez-en une nouvelle.</p>

        <form class="carte carte-commande" method="post" action="{{ route('commandes.enregistrer', $commande->id) }}" data-prix="{{ route('commandes.prix', $commande->id) }}">
            @csrf
            @method('PUT')
            @include('commandes.champs-livraison', [
                'menu' => $commande->menu,
                'dateMinimum' => min($commande->menu->premiereDatePossible(), $commande->date_prestation)->format('Y-m-d'),
                'texteSansJavaScript' => 'Le nouveau prix sera affiché sur la page de la commande.',
                'valeurs' => [
                    ...$commande->only(['nombre_personnes', 'adresse_livraison', 'code_postal_livraison', 'ville_livraison']),
                    'date_prestation' => $commande->date_prestation->format('Y-m-d'),
                    'heure_livraison' => $commande->heure(),
                ],
            ])
            <button class="btn bouton-principal" type="submit">Enregistrer les changements</button>
        </form>
    </div>
@endsection
