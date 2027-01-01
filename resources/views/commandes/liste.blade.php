@use('App\Support\Affichage')
@extends('layouts.public')

@section('titre', 'Mes commandes')

@section('contenu')
    <div class="container section">
        <h1 class="mb-4">Mes commandes</h1>
        @if ($commandes->isEmpty())
            <p>Vous n'avez pas encore de commande. <a href="{{ route('menus') }}">Voir nos menus</a></p>
        @else
            <ul class="row g-4 list-unstyled">
                @foreach ($commandes as $commande)
                    <li class="col-12 col-md-6 col-lg-4">
                        <div class="carte">
                            <p class="etiquettes"><span>{{ $commande->statut->libelle() }}</span></p>
                            <h2 class="h4">{{ $commande->menu->titre }}</h2>
                            <p>{{ $commande->reference }}<br>Le {{ Affichage::date($commande->date_prestation) }}, {{ $commande->nombre_personnes }} personnes<br><strong>{{ Affichage::euros($commande->total) }}</strong></p>
                            <a class="btn bouton-vert" href="{{ route('commandes.detail', $commande->id) }}">Voir la commande<span class="visually-hidden"> {{ $commande->reference }}</span></a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
