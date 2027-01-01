@extends('layouts.public')

@section('titre', 'Mentions légales')

@section('contenu')
    <article class="container section texte">
        <h1>Mentions légales</h1>

        <h2>Éditeur du site</h2>
        <p>Vite &amp; Gourmand, entreprise de traiteur représentée par Julie et José.</p>
        <ul>
            <li>Adresse : {{ config('atelier.adresse') }}, {{ config('atelier.code_postal') }} {{ config('atelier.ville') }}</li>
            <li>E-mail : {{ config('atelier.email') }}</li>
            <li>Téléphone : [À COMPLÉTER]</li>
            <li>Forme juridique et capital : [À COMPLÉTER]</li>
            <li>SIRET et registre du commerce : [À COMPLÉTER]</li>
            <li>Numéro de TVA : [À COMPLÉTER]</li>
            <li>Responsable de la publication : [À COMPLÉTER]</li>
        </ul>

        <h2>Hébergement</h2>
        <p>Nom, adresse et téléphone de l'hébergeur : [À COMPLÉTER]</p>

        <h2>Propriété intellectuelle</h2>
        <p>Les textes et le logo appartiennent à Vite &amp; Gourmand. Ils ne peuvent pas être repris sans son accord.</p>
        <p>Crédits des photos : [À COMPLÉTER]</p>

        <h2>Projet de formation</h2>
        <p>Ce site est réalisé pour une certification professionnelle. Les personnes, les commandes et les avis présentés sont fictifs.</p>
    </article>
@endsection
