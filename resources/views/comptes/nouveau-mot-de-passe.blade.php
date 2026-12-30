@extends('layouts.public')

@section('titre', 'Nouveau mot de passe')

@section('contenu')
    <section class="container section formulaire">
        <h1>Nouveau mot de passe</h1>

        <form class="carte" method="post" action="{{ route('mot-de-passe.enregistrer') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $jeton }}">
            <x-champ nom="email" libelle="E-mail" type="email" :valeur="$email" maxlength="191" autocomplete="username" />
            <x-champ nom="password" libelle="Nouveau mot de passe" type="password" autocomplete="new-password" aide="10 caractères minimum, avec une majuscule, une minuscule, un chiffre et un caractère spécial." />
            <x-champ nom="password_confirmation" libelle="Confirmer le mot de passe" type="password" autocomplete="new-password" />
            <button class="btn bouton-principal" type="submit">Enregistrer</button>
        </form>

        <p class="formulaire-suite"><a href="{{ route('mot-de-passe.demander') }}">Demander un nouveau lien</a></p>
    </section>
@endsection
