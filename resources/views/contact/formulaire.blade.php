@extends('layouts.public')

@section('titre', 'Contact')
@section('description', 'Contactez Vite & Gourmand, traiteur à Bordeaux, pour une question ou un événement.')

@php
    $compte = auth()->user();
    // 05 36 49 00 00 devient +33536490000 : le lien fonctionne aussi depuis l'étranger.
    $telephone = config('atelier.telephone');
    $lienTelephone = 'tel:+33'.substr(preg_replace('/\D/', '', $telephone), 1);
@endphp

@section('contenu')
    <div class="container section">
        <div class="contact-entete">
            <h1>Une question ? Un événement à organiser ?</h1>
            <p>L'équipe de Vite &amp; Gourmand est à votre écoute pour régaler vos convives, à Bordeaux et dans ses environs.</p>
        </div>

        <div class="row g-4 gx-xl-5">
            <section class="col-12 col-lg-7" aria-labelledby="titre-message">
                <form class="carte contact-message" method="post" action="{{ route('contact.envoyer') }}">
                    @csrf
                    <h2 id="titre-message">Envoyez-nous un message</h2>
                    <p class="contact-intro">Nous vous répondons par e-mail.</p>
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <x-champ nom="nom" libelle="Nom" :valeur="$compte?->nom" :obligatoire="false" maxlength="100" autocomplete="family-name" placeholder="Votre nom" />
                        </div>
                        <div class="col-12 col-md-6">
                            <x-champ nom="prenom" libelle="Prénom" :valeur="$compte?->prenom" :obligatoire="false" maxlength="100" autocomplete="given-name" placeholder="Votre prénom" />
                        </div>
                        <div class="col-12 col-md-6">
                            <x-champ nom="email" libelle="E-mail" type="email" :valeur="$compte?->email" maxlength="191" autocomplete="email" placeholder="nom@example.com" />
                        </div>
                        <div class="col-12 col-md-6">
                            <x-champ nom="telephone" libelle="Téléphone" type="tel" :valeur="$compte?->telephone" :obligatoire="false" autocomplete="tel" placeholder="06 39 98 00 00" />
                        </div>
                    </div>
                    <x-champ nom="titre" libelle="Titre de votre demande" maxlength="120" placeholder="Par exemple : devis pour un événement" />
                    <x-champ nom="description" libelle="Votre message" type="textarea" rows="6" minlength="10" maxlength="2000" aide="Pour un événement, précisez la date et le nombre de personnes." />
                    <p>Vos données servent seulement à répondre à votre demande. <a href="{{ route('confidentialite') }}">Lire la politique de confidentialité</a></p>
                    <div class="contact-envoi">
                        <button class="btn bouton-principal" type="submit"><x-icone nom="envoyer" />Envoyer le message</button>
                    </div>
                </form>
            </section>

            <section class="col-12 col-lg-5" aria-labelledby="titre-coordonnees">
                <div class="carte contact-coordonnees">
                    <h2 id="titre-coordonnees">Nos coordonnées</h2>
                    <p>Julie et José vous accueillent dans leur atelier pour préparer vos projets culinaires.</p>
                    <ul class="contact-liste list-unstyled">
                        <li>
                            <span class="contact-icone"><x-icone nom="lieu" /></span>
                            <p>
                                <strong>Notre atelier</strong><br>
                                {{ config('atelier.adresse') }}<br>
                                {{ config('atelier.code_postal') }} {{ config('atelier.ville') }}
                            </p>
                        </li>
                        <li>
                            <span class="contact-icone"><x-icone nom="telephone" /></span>
                            <p><strong>Téléphone</strong><br><a href="{{ $lienTelephone }}">{{ $telephone }}</a></p>
                        </li>
                        <li>
                            <span class="contact-icone"><x-icone nom="courrier" /></span>
                            <p><strong>E-mail</strong><br><a href="mailto:{{ config('atelier.email') }}">{{ config('atelier.email') }}</a></p>
                        </li>
                        <li>
                            <span class="contact-icone"><x-icone nom="heures" /></span>
                            <div>
                                <p><strong>Horaires d'ouverture</strong></p>
                                <dl class="contact-horaires">
                                    @foreach ($horaires as $horaire)
                                        <div>
                                            <dt>{{ $horaire->nomDuJour() }}</dt>
                                            <dd>{{ $horaire->plage() }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </div>
                        </li>
                    </ul>
                    <img class="contact-photo" src="{{ asset('images/contact/atelier.jpg') }}" alt="Salle aux grandes lampes en métal, avec un buffet de pains et de plats au fond" width="1000" height="600" loading="lazy">
                </div>
            </section>
        </div>
    </div>
@endsection
