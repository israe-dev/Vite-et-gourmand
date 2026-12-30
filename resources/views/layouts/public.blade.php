<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre') | Vite &amp; Gourmand</title>
    <meta name="description" content="@yield('description')">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <a class="lien-evitement" href="#contenu">Aller au contenu</a>

    <header class="entete">
        <nav class="container entete-nav" aria-label="Navigation principale">
            <a class="marque" href="{{ route('accueil') }}">Vite &amp; Gourmand</a>
            <ul class="menu-principal list-unstyled">
                <li>
                    <a href="{{ route('accueil') }}" @if (request()->routeIs('accueil')) aria-current="page" @endif>Accueil</a>
                </li>
            </ul>
        </nav>
    </header>

    <main id="contenu" tabindex="-1">
        @yield('contenu')
    </main>

    <footer class="pied">
        <div class="container">
            <p class="mb-0">Vite &amp; Gourmand, traiteur à Bordeaux</p>
        </div>
    </footer>
</body>
</html>
