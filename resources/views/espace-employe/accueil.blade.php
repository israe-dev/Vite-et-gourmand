@extends('layouts.equipe')

@section('titre', 'Espace employé')

@section('page')
    <h1>Espace employé</h1>
    <p>Connecté avec le rôle : {{ auth()->user()->role->libelle }}.</p>
    <p>Choisissez une rubrique dans le menu ci-dessus pour suivre les commandes, modérer les avis ou mettre à jour la carte.</p>
    <a class="btn bouton-principal" href="{{ route('employe.commandes') }}">Voir les commandes</a>
@endsection
