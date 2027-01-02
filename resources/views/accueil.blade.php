@extends('layouts.public')

@section('titre', 'Traiteur à Bordeaux')
@section('description', 'Vite & Gourmand, traiteur à Bordeaux : des menus de fête, classiques, végétariens et vegan livrés chez vous.')

@push('scripts')
    <script src="{{ asset('js/carrousel.js') }}" defer blocking="render"></script>
@endpush

@php
    $photos = [
        ['adresse' => asset('images/accueil/carrousel-1.jpg'), 'texte' => 'Buffet de réception avec chauffe-plats et grands bouquets de fleurs', 'largeur' => 1600, 'hauteur' => 800],
        ['adresse' => asset('images/accueil/carrousel-2.jpg'), 'texte' => 'Tartelettes aux myrtilles et à la crème sur une table en extérieur', 'largeur' => 1600, 'hauteur' => 800],
        ['adresse' => asset('images/accueil/carrousel-3.jpg'), 'texte' => 'Verrines aux fruits rouges et bonbons sur un buffet de desserts', 'largeur' => 1600, 'hauteur' => 800],
    ];
@endphp

@section('contenu')
    <section class="bandeau" aria-labelledby="titre-page">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-12 col-lg-5">
                    <h1 id="titre-page">Des plats frais, gourmands et adaptés à vos envies</h1>
                    <p class="bandeau-texte">Des menus préparés avec soin et livrés pour vos événements, vos repas du quotidien et vos besoins alimentaires.</p>
                    <a class="btn bouton-principal" href="{{ route('menus') }}">Découvrir nos menus</a>
                </div>
                <div class="col-12 col-lg-7">
                    <x-carrousel nom="Nos buffets en photos" :photos="$photos" />
                </div>
            </div>
        </div>
    </section>

    <section class="container section" aria-label="Nos atouts">
        <div class="row g-4">
            <div class="col-12 col-md-4"><div class="carte atout"><x-icone nom="horloge" /><h2 class="h4">Livraison à l'heure</h2><p>Vos repas arrivent frais, au moment prévu.</p></div></div>
            <div class="col-12 col-md-4"><div class="carte atout"><x-icone nom="coeur" /><h2 class="h4">Adapté à vos besoins</h2><p>Des menus classiques, végétariens, vegan ou sans gluten.</p></div></div>
            <div class="col-12 col-md-4"><div class="carte atout"><x-icone nom="medaille" /><h2 class="h4">Une expérience reconnue</h2><p>25 ans de savoir-faire à Bordeaux.</p></div></div>
        </div>
    </section>

    <section class="container section" aria-labelledby="titre-histoire">
        <div class="row gy-4 gx-lg-5 align-items-center">
            <div class="col-12 col-md-7">
                <h2 id="titre-histoire">Notre histoire</h2>
                <p>Depuis 25 ans, Vite &amp; Gourmand accompagne vos événements à Bordeaux avec une cuisine de traiteur authentique et raffinée.</p>
                <p>Julie et José partagent une passion : proposer des menus gourmands, adaptés à chaque occasion et renouvelés au fil des saisons.</p>
                <p>Avec ce site, nos menus deviennent accessibles à tous et la commande est plus simple.</p>
            </div>
            <div class="col-12 col-md-5">
                <img class="photo-histoire" src="{{ asset('images/accueil/histoire.jpg') }}" alt="Une personne en veste de cuisine termine le dressage d'une dizaine d'assiettes" width="900" height="1100" loading="lazy">
            </div>
        </div>
    </section>

    @if ($menus->isNotEmpty())
        <section class="fond-carte" aria-labelledby="titre-menus">
            <div class="container section">
                <h2 id="titre-menus">Quelques-uns de nos menus</h2>
                <div class="row g-4">
                    @foreach ($menus as $menu)
                        <div class="col-12 col-md-6 col-lg-4"><x-carte-menu :menu="$menu" niveau="h3" /></div>
                    @endforeach
                </div>
                <p class="formulaire-suite"><a href="{{ route('menus') }}">Voir tous les menus</a></p>
            </div>
        </section>
    @endif

    <section class="container section" aria-labelledby="titre-engagements">
        <div class="row gy-4 gx-lg-5 align-items-center">
            <div class="col-12 col-lg-6">
                <img class="photo-engagement" src="{{ asset('images/accueil/engagement.jpg') }}" alt="Un cuisinier en veste blanche fait flamber un plat dans une cuisine professionnelle" width="1000" height="800" loading="lazy">
            </div>
            <div class="col-12 col-lg-6">
                <h2 id="titre-engagements">Notre engagement professionnel</h2>
                <p>Pour la réussite de votre événement, l'équipe de Julie et José s'engage sur trois points :</p>
                <ul class="engagements list-unstyled">
                    <li><x-icone nom="coche" /><span><strong>Produits locaux :</strong> des ingrédients de la région bordelaise, en circuits courts.</span></li>
                    <li><x-icone nom="coche" /><span><strong>Allergènes :</strong> ils sont indiqués pour chaque plat, sur la fiche du menu.</span></li>
                    <li><x-icone nom="coche" /><span><strong>Respect des délais :</strong> une livraison à Bordeaux et dans les environs, à l'heure choisie.</span></li>
                </ul>
            </div>
        </div>
    </section>

    <section class="container section" aria-labelledby="titre-avis">
        <h2 id="titre-avis">Ce que disent nos clients</h2>
        <p>Avis laissés après une commande et relus par notre équipe.</p>
        <div class="row g-4">
            @forelse ($avis as $unAvis)
                <div class="col-12 col-md-6">
                    <figure class="carte avis">
                        <p class="avis-note"><span aria-hidden="true">{{ str_repeat('★', $unAvis->note) }}{{ str_repeat('☆', 5 - $unAvis->note) }}</span> {{ $unAvis->note }} sur 5</p>
                        <blockquote>{{ $unAvis->commentaire }}</blockquote>
                        <figcaption>{{ $unAvis->auteur() }}, le {{ $unAvis->created_at->translatedFormat('j F Y') }}</figcaption>
                    </figure>
                </div>
            @empty
                <p>Aucun avis pour le moment.</p>
            @endforelse
        </div>
    </section>
@endsection
