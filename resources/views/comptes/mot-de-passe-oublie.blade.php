@extends('layouts.public')

@section('titre', 'Mot de passe oublié')

@section('contenu')
    <section class="container section formulaire">
        <h1>Mot de passe oublié</h1>
        <p>Saisissez votre e-mail. Vous recevrez un lien pour choisir un nouveau mot de passe.</p>

        <form class="carte" method="post" action="{{ route('mot-de-passe.envoyer') }}">
            @csrf
            <x-champ nom="email" libelle="E-mail" type="email" maxlength="191" autocomplete="email" />
            <button class="btn bouton-principal" type="submit">Recevoir le lien</button>
        </form>

        <p class="formulaire-suite"><a href="{{ route('connexion') }}">Retour à la connexion</a></p>
    </section>
@endsection
