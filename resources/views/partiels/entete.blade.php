@use('App\Enums\RoleUtilisateur')

@php
    $compte = auth()->user();

    // Boutons de droite : route => texte. Simple affichage, les routes contrôlent elles-mêmes le rôle.
    $boutons = match (true) {
        $compte === null => ['connexion' => 'Connexion', 'inscription' => "S'inscrire"],
        $compte->aRole(RoleUtilisateur::Administrateur) => ['employe.accueil' => 'Espace administrateur', 'profil' => 'Mon profil'],
        $compte->aRole(RoleUtilisateur::Employe) => ['employe.accueil' => 'Espace employé', 'profil' => 'Mon profil'],
        default => ['commandes.liste' => 'Mes commandes', 'profil' => 'Mon profil'],
    };
    $couleurs = ['connexion' => 'entete-bouton-terracotta', 'inscription' => 'entete-bouton-plein'];
@endphp

<header class="entete">
    <div class="container entete-barre">
        <a class="marque" href="{{ route('accueil') }}"><img class="logo" src="{{ asset('images/logo/logo-vite-gourmand.svg') }}" alt="Vite &amp; Gourmand, accueil" width="227" height="32"></a>
        {{-- Montré par menu.js. Sans JavaScript, le menu reste ouvert. --}}
        <button class="entete-bouton entete-menu" type="button" aria-expanded="true" aria-controls="menu-site" hidden>
            <span class="entete-ouvrir"><x-icone nom="menu" />Menu</span>
            <span class="entete-fermer"><x-icone nom="fermer" />Fermer</span>
        </button>
        <div class="entete-liens" id="menu-site">
            <nav aria-label="Navigation principale">
                <ul class="entete-pages list-unstyled">
                    <li><x-lien-menu route="accueil">Accueil</x-lien-menu></li>
                    <li><x-lien-menu route="menus">Menus</x-lien-menu></li>
                    <li><x-lien-menu route="contact">Contact</x-lien-menu></li>
                </ul>
            </nav>
            <ul class="entete-compte list-unstyled" aria-label="Compte">
                @foreach ($boutons as $route => $texte)
                    <li><a class="entete-bouton {{ $couleurs[$route] ?? '' }}" href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $texte }}</a></li>
                @endforeach
                @auth
                    <li>
                        <form method="post" action="{{ route('deconnexion') }}">
                            @csrf
                            <button class="entete-bouton entete-bouton-terracotta" type="submit">Déconnexion</button>
                        </form>
                    </li>
                @endauth
            </ul>
        </div>
    </div>
</header>
