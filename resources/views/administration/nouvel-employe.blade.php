@extends('layouts.equipe')

@section('titre', 'Créer un compte employé')

@section('page')
    <div class="formulaire">
        <p><a href="{{ route('admin.employes') }}">Retour aux employés</a></p>
        <h1>Créer un compte employé</h1>
        <p>L'employé reçoit un e-mail qui annonce son compte. Le mot de passe n'y est pas écrit : vous le donnez vous-même.</p>

        <form class="carte" method="post" action="{{ route('admin.employes.ajouter') }}">
            @csrf
            <x-champ nom="email" libelle="E-mail (identifiant)" type="email" maxlength="191" autocomplete="off" />
            <x-champ nom="password" libelle="Mot de passe" type="password" autocomplete="new-password" aide="10 caractères minimum, avec une majuscule, une minuscule, un chiffre et un caractère spécial." />
            <x-champ nom="password_confirmation" libelle="Confirmer le mot de passe" type="password" autocomplete="new-password" />
            <button class="btn bouton-principal" type="submit">Créer le compte</button>
        </form>
    </div>
@endsection
