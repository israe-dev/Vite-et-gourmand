{{-- Sans menu ni horaires : cette page doit s'afficher même si la base est en panne. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre') | Vite &amp; Gourmand</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="entete">
        <div class="container entete-nav">
            <a class="marque" href="{{ route('accueil') }}">Vite &amp; Gourmand</a>
        </div>
    </header>
    <main>
        <section class="container section">
            <h1>@yield('titre')</h1>
            <p>@yield('message')</p>
            <a class="btn bouton-principal" href="{{ route('accueil') }}">Retour à l'accueil</a>
        </section>
    </main>
</body>
</html>
