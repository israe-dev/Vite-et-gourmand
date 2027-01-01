@extends('layouts.equipe')

@section('titre', 'Photos du menu')

@section('page')
    <p><a href="{{ route('employe.menus') }}">Retour aux menus</a></p>
    <h1>Photos : {{ $menu->titre }}</h1>
    <p>La première photo est affichée sur la carte du menu.</p>

    <ul class="row g-4 list-unstyled">
        @forelse ($menu->images as $photo)
            <li class="col-12 col-md-6 col-lg-4">
                <div class="carte photo-equipe">
                    <img src="{{ asset($photo->chemin) }}" alt="{{ $photo->texte_alternatif }}" width="1200" height="800" loading="lazy">
                    <p class="coupure">Photo {{ $loop->iteration }}. Texte alternatif : {{ $photo->texte_alternatif }}</p>
                    <div class="actions">
                        <a href="{{ route('employe.menus.photos.modifier', [$menu->id, $photo->id]) }}">Modifier<span class="visually-hidden"> la photo {{ $loop->iteration }}</span></a>
                        @unless ($loop->first)
                            <form method="post" action="{{ route('employe.menus.photos.avancer', [$menu->id, $photo->id]) }}">
                                @csrf
                                <button class="btn bouton-vert" type="submit">Avancer<span class="visually-hidden"> la photo {{ $loop->iteration }}</span></button>
                            </form>
                        @endunless
                        <x-confirmation :action="route('employe.menus.photos.supprimer', [$menu->id, $photo->id])" methode="DELETE" titre="Supprimer" :precision="'photo '.$loop->iteration" bouton="Confirmer la suppression">
                            <p>Cette photo sera retirée du menu.</p>
                        </x-confirmation>
                    </div>
                </div>
            </li>
        @empty
            <li class="col-12">Ce menu n'a pas encore de photo.</li>
        @endforelse
    </ul>

    <section class="suite formulaire" aria-labelledby="titre-ajout">
        <h2 id="titre-ajout" class="h4">Ajouter une photo</h2>
        <form class="carte" method="post" action="{{ route('employe.menus.photos.ajouter', $menu->id) }}" enctype="multipart/form-data">
            @csrf
            @include('equipe.photos.champs', ['photo' => null])
            <button class="btn bouton-principal" type="submit">Ajouter la photo</button>
        </form>
    </section>
@endsection
