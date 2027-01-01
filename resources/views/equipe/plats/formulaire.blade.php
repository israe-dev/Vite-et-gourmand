@use('App\Enums\TypePlat')
@extends('layouts.equipe')

@section('titre', $plat ? 'Modifier un plat' : 'Créer un plat')

@php
    $types = collect(TypePlat::cases())->mapWithKeys(fn ($type) => [$type->value => $type->libelle()]);
@endphp

@section('page')
    <div class="formulaire">
        <p><a href="{{ route('employe.plats') }}">Retour aux plats</a></p>
        <h1>{{ $plat ? 'Modifier : '.$plat->nom : 'Créer un plat' }}</h1>

        <form class="carte" method="post" action="{{ $plat ? route('employe.plats.enregistrer', $plat->id) : route('employe.plats.ajouter') }}">
            @csrf
            @if ($plat)
                @method('PUT')
            @endif
            <x-champ nom="nom" libelle="Nom du plat" maxlength="120" :valeur="$plat?->nom" />
            <x-champ nom="type" libelle="Type" type="select" :options="['' => 'Choisir'] + $types->all()" :valeur="$plat?->type->value" />
            <x-champ nom="description" libelle="Description" type="textarea" rows="3" maxlength="2000" :valeur="$plat?->description" :obligatoire="false" />
            <x-cases nom="allergenes" legende="Allergènes présents dans le plat" :options="$allergenes->pluck('libelle', 'id')" :choisis="$plat?->allergenes->pluck('id')->all() ?? []" />
            <button class="btn bouton-principal" type="submit">{{ $plat ? 'Enregistrer les changements' : 'Créer le plat' }}</button>
        </form>
    </div>
@endsection
