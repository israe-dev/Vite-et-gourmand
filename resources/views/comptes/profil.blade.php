@use('App\Enums\RoleUtilisateur')
@extends('layouts.public')

@section('titre', 'Mon profil')

@section('contenu')
    <section class="container section formulaire">
        <h1>Mon profil</h1>

        <form class="carte" method="post" action="{{ route('profil.modifier') }}">
            @csrf
            @method('PUT')
            @include('comptes.coordonnees', ['obligatoire' => $utilisateur->aRole(RoleUtilisateur::Utilisateur)])
            <x-champ nom="email" libelle="E-mail" type="email" :valeur="$utilisateur->email" maxlength="191" autocomplete="email" />
            <x-champ nom="mot_de_passe_actuel" libelle="Mot de passe actuel" type="password" :obligatoire="false" autocomplete="current-password" aide="À remplir seulement si vous changez votre e-mail." />
            <button class="btn bouton-principal" type="submit">Enregistrer</button>
        </form>
    </section>
@endsection
