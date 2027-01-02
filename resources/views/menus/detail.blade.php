@use('App\Enums\RoleUtilisateur')
@use('App\Enums\TypePlat')
@use('App\Support\Affichage')
@extends('layouts.public')

@section('titre', $menu->titre)
@section('description', $menu->description)

@php
    $photos = $menu->images->map(fn ($image) => ['adresse' => asset($image->chemin), 'texte' => $image->texte_alternatif, 'largeur' => 1200, 'hauteur' => 800])->values()->all();
@endphp

@if (count($photos) > 1)
    @push('scripts')
        <script src="{{ asset('js/carrousel.js') }}" defer blocking="render"></script>
    @endpush
@endif

@section('contenu')
    <div class="container section">
        <p><a href="{{ route('menus') }}">Retour à tous les menus</a></p>
        <h1>{{ $menu->titre }}</h1>
        <p class="etiquettes"><span>Thème : {{ $menu->theme->libelle }}</span> <span>Régime : {{ $menu->regime->libelle }}</span></p>

        <div class="row gy-4 gx-lg-5">
            <div class="col-12 col-lg-7">
                <x-carrousel class="carrousel-menu" :nom="'Photos : '.$menu->titre" :photos="$photos" />
                <p class="mt-4">{{ $menu->description }}</p>
            </div>

            <div class="col-12 col-lg-5">
                <section class="conditions" aria-labelledby="titre-conditions">
                    <h2 id="titre-conditions" class="h4">Conditions à lire avant de commander</h2>
                    <p class="mb-0">{{ $menu->conditions }}</p>
                </section>

                <section class="carte carte-commande" aria-labelledby="titre-commande">
                    <h2 id="titre-commande" class="h4">Prix et commande</h2>
                    <dl class="faits">
                        <div><dt>Prix par personne</dt><dd>{{ Affichage::euros($menu->prix_par_personne) }}</dd></div>
                        <div><dt>Nombre minimum</dt><dd>{{ $menu->nb_personnes_minimum }} personnes</dd></div>
                        <div><dt>Délai de commande</dt><dd>{{ $menu->delai_commande_jours }} jours</dd></div>
                        <div><dt>Commandes encore possibles</dt><dd>{{ $menu->stock_commandes }}</dd></div>
                    </dl>
                    <p>Remise de 10 % sur le menu à partir de {{ $menu->nb_personnes_minimum + 5 }} personnes.</p>
                    @if (! $menu->disponible())
                        <p class="epuise">Épuisé pour le moment</p>
                    @elseif (auth()->user()?->aRole(RoleUtilisateur::Employe, RoleUtilisateur::Administrateur))
                        <p class="mb-0">Pour commander, utilisez un compte client.</p>
                    @else
                        <a class="btn bouton-principal" href="{{ route('commande.creer', $menu->id) }}">Commander</a>
                        @guest
                            <p class="champ-aide">Vous devrez d'abord vous connecter.</p>
                        @endguest
                    @endif
                </section>
            </div>
        </div>

        <h2 class="mt-5">Composition du menu</h2>
        <div class="row g-4">
            @foreach (TypePlat::cases() as $type)
                @php $plats = $menu->plats->where('type', $type); @endphp
                @if ($plats->isNotEmpty())
                    <section class="col-12 col-md-4" aria-labelledby="titre-{{ $type->value }}">
                        <div class="carte">
                            <h3 id="titre-{{ $type->value }}" class="h4">{{ $type->titre() }}</h3>
                            <ul class="plats list-unstyled">
                                @foreach ($plats as $plat)
                                    <li>
                                        <strong>{{ $plat->nom }}</strong>
                                        <p>{{ $plat->description }}</p>
                                        <p class="allergenes">Allergènes : {{ $plat->allergenes->pluck('libelle')->implode(', ') ?: 'aucun déclaré' }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </section>
                @endif
            @endforeach
        </div>
    </div>
@endsection
