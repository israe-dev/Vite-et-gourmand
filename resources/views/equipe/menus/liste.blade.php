@use('App\Support\Affichage')
@extends('layouts.equipe')

@section('titre', 'Gérer les menus')

@section('page')
    <h1>Gérer les menus</h1>
    <p>Un menu déjà commandé ne peut pas être supprimé : il est désactivé. Il disparaît du site, mais les anciennes commandes le gardent.</p>
    <p><a class="btn bouton-principal" href="{{ route('employe.menus.creer') }}">Créer un menu</a></p>

    <ul class="lignes list-unstyled">
        @foreach ($menus as $menu)
            <li>
                <div>
                    <h2 class="h5">{{ $menu->titre }}</h2>
                    <p>{{ $menu->theme->libelle }}, {{ $menu->regime->libelle }}<br>{{ Affichage::euros($menu->prix_par_personne) }} par personne, {{ $menu->nb_personnes_minimum }} personnes minimum</p>
                </div>
                <p>État : <strong>{{ $menu->actif ? 'visible' : 'désactivé' }}</strong><br>Stock : {{ $menu->stock_commandes }}<br>Commandes passées : {{ $menu->commandes_count }}</p>
                <div class="actions">
                    <a href="{{ route('employe.menus.modifier', $menu->id) }}">Modifier<span class="visually-hidden"> : {{ $menu->titre }}</span></a>
                    <a href="{{ route('employe.menus.photos', $menu->id) }}">Photos ({{ $menu->images->count() }})<span class="visually-hidden"> : {{ $menu->titre }}</span></a>
                    @if (! $menu->actif)
                        <form method="post" action="{{ route('employe.menus.reactiver', $menu->id) }}">
                            @csrf
                            <button class="btn bouton-vert" type="submit">Réactiver<span class="visually-hidden"> : {{ $menu->titre }}</span></button>
                        </form>
                    @endif
                    @if ($menu->commandes_count === 0)
                        <x-confirmation :action="route('employe.menus.supprimer', $menu->id)" methode="DELETE" titre="Supprimer" :precision="$menu->titre" bouton="Confirmer la suppression">
                            <p>Ce menu et ses photos ajoutées seront supprimés définitivement.</p>
                        </x-confirmation>
                    @elseif ($menu->actif)
                        <x-confirmation :action="route('employe.menus.supprimer', $menu->id)" methode="DELETE" titre="Désactiver" :precision="$menu->titre" bouton="Confirmer la désactivation">
                            <p>Ce menu a déjà été commandé. Il ne sera plus visible sur le site, et vous pourrez le réactiver.</p>
                        </x-confirmation>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
@endsection
