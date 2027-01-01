@extends('layouts.equipe')

@section('titre', 'Modifier une photo')

@section('page')
    <div class="formulaire">
        <p><a href="{{ route('employe.menus.photos', $menu->id) }}">Retour aux photos</a></p>
        <h1>Modifier une photo : {{ $menu->titre }}</h1>

        <form class="carte photo-equipe" method="post" action="{{ route('employe.menus.photos.enregistrer', [$menu->id, $photo->id]) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <img src="{{ asset($photo->chemin) }}" alt="{{ $photo->texte_alternatif }}" width="1200" height="800">
            @include('equipe.photos.champs')
            <button class="btn bouton-principal" type="submit">Enregistrer les changements</button>
        </form>
    </div>
@endsection
