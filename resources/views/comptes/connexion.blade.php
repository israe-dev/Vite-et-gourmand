@extends('layouts.public')

@section('titre', 'Connexion')

@section('contenu')
    <section class="container section formulaire">
        <h1>Connexion</h1>

        <form class="carte" method="post" action="{{ route('connexion.verifier') }}">
            @csrf
            <x-champ nom="email" libelle="E-mail" type="email" maxlength="191" autocomplete="username" />
            <x-champ nom="password" libelle="Mot de passe" type="password" autocomplete="current-password" />
            <button class="btn bouton-principal" type="submit">Se connecter</button>
            <p class="formulaire-suite"><a href="{{ route('mot-de-passe.demander') }}">Mot de passe oublié ?</a></p>
        </form>

        <p class="formulaire-suite">Pas encore de compte ? <a href="{{ route('inscription') }}">Créer un compte</a></p>
    </section>
@endsection
