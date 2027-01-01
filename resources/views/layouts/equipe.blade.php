{{-- Cadre des espaces employé et administrateur : menu latéral sur ordinateur, menu à ouvrir sur téléphone. --}}
@use('App\Enums\RoleUtilisateur')
@php
    $compte = auth()->user();
    $groupes = [
        'Suivi' => ['employe.accueil' => 'Accueil', 'employe.commandes' => 'Commandes', 'employe.avis' => 'Avis'],
        'La carte' => ['employe.menus' => 'Menus', 'employe.plats' => 'Plats'],
        "L'établissement" => ['employe.horaires' => 'Horaires'],
    ];

    // Simple affichage : les routes contrôlent elles-mêmes le rôle.
    if ($compte->aRole(RoleUtilisateur::Administrateur)) {
        $groupes['Suivi'] = ['employe.accueil' => 'Accueil', 'admin.statistiques' => 'Dashboard'] + $groupes['Suivi'];
        $groupes['Administration'] = ['admin.employes' => 'Employés'];
    }

    // Une sous-page, comme le détail d'une commande, garde le lien de sa rubrique actif.
    $actif = collect($groupes)->collapse()->first(fn ($texte, $route) => request()->routeIs($route, $route.'.*'));
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre') | Vite &amp; Gourmand</title>
    <link rel="icon" href="{{ asset('images/logo/favicon.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/equipe.css') }}">
    {{-- blocking="render" : le menu est fermé avant le premier affichage, la page ne saute pas sur téléphone. --}}
    <script src="{{ asset('js/equipe.js') }}" defer blocking="render"></script>
    @stack('scripts')
</head>
<body class="equipe">
    <a class="lien-evitement" href="#contenu">Aller au contenu</a>

    <header class="cadre">
        <div class="cadre-barre">
            <a class="cadre-logo" href="{{ route('employe.accueil') }}"><img src="{{ asset('images/logo/logo-vite-gourmand-clair.svg') }}" alt="Vite &amp; Gourmand, accueil de l'équipe" width="227" height="32"></a>
            {{-- Montré par equipe.js. Sans JavaScript, le menu reste ouvert. --}}
            <button class="cadre-bouton" type="button" aria-expanded="true" aria-controls="cadre-menu" hidden>
                <span class="cadre-ouvrir"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 5h16M2 10h16M2 15h16"/></svg>Menu</span>
                <span class="cadre-fermer"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4l12 12M16 4L4 16"/></svg>Fermer</span>
            </button>
        </div>

        <div class="cadre-menu" id="cadre-menu">
            <div class="cadre-lateral">
                <p class="cadre-identite"><strong>{{ $compte->nomAffiche() }}</strong><br>{{ $compte->role->libelle }}</p>
                <nav aria-label="Espace de l'équipe">
                    @foreach ($groupes as $titre => $liens)
                        <p class="cadre-groupe" id="groupe-{{ $loop->iteration }}">{{ $titre }}</p>
                        <ul class="list-unstyled" aria-labelledby="groupe-{{ $loop->iteration }}">
                            @foreach ($liens as $route => $texte)
                                <li><a href="{{ route($route) }}" @if ($texte === $actif) aria-current="{{ request()->routeIs($route) ? 'page' : 'true' }}" @endif>{{ $texte }}</a></li>
                            @endforeach
                        </ul>
                    @endforeach
                </nav>
            </div>
            <ul class="cadre-compte list-unstyled" aria-label="Site et compte">
                <li><a href="{{ route('accueil') }}">Voir le site</a></li>
                <li><a href="{{ route('profil') }}">Mon profil</a></li>
                <li>
                    <form method="post" action="{{ route('deconnexion') }}">
                        @csrf
                        <button type="submit">Déconnexion</button>
                    </form>
                </li>
            </ul>
        </div>

        @if ($actif)
            <p class="cadre-ici">Vous êtes ici : <strong>{{ $actif }}</strong></p>
        @endif
    </header>

    <main id="contenu" tabindex="-1">
        @include('partiels.messages')
        <div class="container section-equipe">
            @yield('page')
        </div>
    </main>
</body>
</html>
