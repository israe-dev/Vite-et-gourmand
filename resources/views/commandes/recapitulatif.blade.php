@use('App\Support\Affichage')
@use('Illuminate\Support\Carbon')
@extends('layouts.public')

@section('titre', 'Récapitulatif de la commande')

@push('scripts')
    <script src="{{ asset('js/commande.js') }}" defer></script>
@endpush

@section('contenu')
    <div class="container section formulaire">
        <h1>Vérifiez votre commande</h1>

        <div class="carte carte-commande">
            <h2 class="h4">{{ $menu->titre }}</h2>
            <p>Le {{ Affichage::date(Carbon::parse($livraison['date_prestation'])) }} à {{ Affichage::heure($livraison['heure_livraison']) }}, pour {{ $livraison['nombre_personnes'] }} personnes.</p>
            <p>Livraison : {{ $livraison['adresse_livraison'] }}, {{ $livraison['code_postal_livraison'] }} {{ $livraison['ville_livraison'] }}</p>
            <p>Conditions : {{ $menu->conditions }}</p>
            @include('commandes.prix')

            {{-- Ces champs sont vérifiés une deuxième fois, et le prix est recalculé par le serveur. --}}
            <form method="post" action="{{ route('commande.enregistrer', $menu->id) }}" data-envoi-unique>
                @csrf
                <input type="hidden" name="cle" value="{{ $cle }}">
                @foreach ($livraison as $champ => $valeur)
                    <input type="hidden" name="{{ $champ }}" value="{{ $valeur }}">
                @endforeach
                <p>En validant, vous acceptez les <a href="{{ route('cgv') }}">conditions générales de vente</a>.</p>
                <div class="actions">
                    <button class="btn bouton-principal" type="submit">Valider la commande</button>
                    <a href="{{ route('commande.creer', $menu->id) }}">Corriger</a>
                </div>
            </form>
        </div>
    </div>
@endsection
