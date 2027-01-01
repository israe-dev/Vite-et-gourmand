@extends('layouts.public')

@section('titre', 'Contact')
@section('description', 'Contactez Vite & Gourmand, traiteur à Bordeaux, pour une question ou un événement.')

@section('contenu')
    <section class="container section formulaire">
        <h1>Une question ? Un événement à organiser ?</h1>
        <p>Écrivez-nous : Julie, José et leur équipe vous répondent par e-mail. Tous les champs sont obligatoires.</p>

        <form class="carte" method="post" action="{{ route('contact.envoyer') }}">
            @csrf
            <x-champ nom="titre" libelle="Titre de votre demande" maxlength="120" />
            <x-champ nom="description" libelle="Description" type="textarea" rows="7" minlength="10" maxlength="2000" aide="Pour un événement, précisez la date et le nombre de personnes." />
            <x-champ nom="email" libelle="Votre e-mail" type="email" :valeur="auth()->user()?->email" maxlength="191" autocomplete="email" />
            <p>Vos données servent seulement à répondre à votre demande. <a href="{{ route('confidentialite') }}">Lire la politique de confidentialité</a></p>
            <button class="btn bouton-principal" type="submit">Envoyer le message</button>
        </form>
    </section>
@endsection
