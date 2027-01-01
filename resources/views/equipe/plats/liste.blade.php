@extends('layouts.equipe')

@section('titre', 'Gérer les plats')

@section('page')
    <h1>Gérer les plats</h1>
    <p>Un plat utilisé dans un menu ne peut pas être supprimé : il est désactivé. Il n'apparaît plus sur la fiche de ses menus.</p>
    <p><a class="btn bouton-principal" href="{{ route('employe.plats.creer') }}">Créer un plat</a></p>

    <ul class="lignes list-unstyled">
        @foreach ($plats as $plat)
            <li>
                <div>
                    <h2 class="h5">{{ $plat->nom }}</h2>
                    <p>Allergènes : {{ $plat->allergenes->pluck('libelle')->implode(', ') ?: 'aucun déclaré' }}</p>
                </div>
                <p>{{ $plat->type->libelle() }}<br>État : <strong>{{ $plat->actif ? 'visible' : 'désactivé' }}</strong><br>Menus : {{ $plat->menus_count }}</p>
                <div class="actions">
                    <a href="{{ route('employe.plats.modifier', $plat->id) }}">Modifier<span class="visually-hidden"> : {{ $plat->nom }}</span></a>
                    @if (! $plat->actif)
                        <form method="post" action="{{ route('employe.plats.reactiver', $plat->id) }}">
                            @csrf
                            <button class="btn bouton-vert" type="submit">Réactiver<span class="visually-hidden"> : {{ $plat->nom }}</span></button>
                        </form>
                    @endif
                    @if ($plat->menus_count === 0)
                        <x-confirmation :action="route('employe.plats.supprimer', $plat->id)" methode="DELETE" titre="Supprimer" :precision="$plat->nom" bouton="Confirmer la suppression">
                            <p>Ce plat sera supprimé définitivement.</p>
                        </x-confirmation>
                    @elseif ($plat->actif)
                        <x-confirmation :action="route('employe.plats.supprimer', $plat->id)" methode="DELETE" titre="Désactiver" :precision="$plat->nom" bouton="Confirmer la désactivation">
                            <p>Ce plat est utilisé dans un menu. Il ne sera plus visible sur le site, et vous pourrez le réactiver.</p>
                        </x-confirmation>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
@endsection
