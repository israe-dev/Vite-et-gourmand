<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre') | Vite &amp; Gourmand</title>
    <meta name="description" content="@yield('description', 'Vite & Gourmand, traiteur à Bordeaux.')">
    <link rel="icon" href="{{ asset('images/logo/favicon.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/menu.js') }}" defer blocking="render"></script>
    @stack('scripts')
</head>
<body>
    <a class="lien-evitement" href="#contenu">Aller au contenu</a>

    @include('partiels.entete')

    <main id="contenu" tabindex="-1">
        @include('partiels.messages')
        @yield('contenu')
    </main>

    @include('partiels.pied')
</body>
</html>
