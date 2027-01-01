@extends('layouts.public')

@section('titre', 'Créer un compte')

@section('contenu')
    <section class="container section formulaire">
        <h1>Créer un compte</h1>
        <p>Votre compte garde votre adresse de livraison et vous permet de suivre vos commandes. Tous les champs sont obligatoires.</p>

        <form class="carte" method="post" action="{{ route('inscription.enregistrer') }}">
            @csrf
            @include('comptes.coordonnees', ['utilisateur' => null, 'obligatoire' => true])
            <x-champ nom="email" libelle="E-mail" type="email" maxlength="191" autocomplete="email" />
            <x-champ nom="password" libelle="Mot de passe" type="password" autocomplete="new-password" aide="10 caractères minimum, avec une majuscule, une minuscule, un chiffre et un caractère spécial." />
            <x-champ nom="password_confirmation" libelle="Confirmer le mot de passe" type="password" autocomplete="new-password" />
            <p>Vos données servent à gérer votre compte et vos commandes. <a href="{{ route('confidentialite') }}">Lire la politique de confidentialité</a></p>
            <button class="btn bouton-principal" type="submit">Créer mon compte</button>
        </form>

        <p class="formulaire-suite">Déjà un compte ? <a href="{{ route('connexion') }}">Se connecter</a></p>
    </section>
@endsection
