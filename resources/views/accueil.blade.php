@extends('layouts.public')

@section('titre', 'Accueil')
@section('description', 'Vite & Gourmand, traiteur à Bordeaux tenu par Julie et José.')

@section('contenu')
    <section class="bandeau" aria-labelledby="titre-page">
        <div class="container">
            <h1 id="titre-page">Vite &amp; Gourmand</h1>
            <p class="bandeau-texte">Des menus traiteur préparés à Bordeaux par Julie et José.</p>
            <a class="btn bouton-principal" href="#presentation">Découvrir la maison</a>
        </div>
    </section>

    <section id="presentation" class="container section" aria-labelledby="titre-presentation" tabindex="-1">
        <h2 id="titre-presentation">La maison</h2>
        <div class="row g-4">
            <div class="col-12 col-md-6">
                <article class="carte">
                    <h3>Julie et José</h3>
                    <p>Ils tiennent ensemble Vite &amp; Gourmand, à Bordeaux.</p>
                </article>
            </div>
            <div class="col-12 col-md-6">
                <article class="carte">
                    <h3>Des menus à commander</h3>
                    <p>La commande en ligne des menus est en cours de préparation.</p>
                </article>
            </div>
        </div>
    </section>
@endsection
