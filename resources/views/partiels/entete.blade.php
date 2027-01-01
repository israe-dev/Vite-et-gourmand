@use('App\Enums\RoleUtilisateur')

<header class="entete">
    <nav class="container entete-nav" aria-label="Navigation principale">
        <a class="marque" href="{{ route('accueil') }}"><img class="logo" src="{{ asset('images/logo/logo-vite-gourmand.svg') }}" alt="Vite &amp; Gourmand, accueil" width="227" height="32"></a>
        <ul class="menu-principal list-unstyled">
            <li><x-lien-menu route="accueil">Accueil</x-lien-menu></li>
            <li><x-lien-menu route="menus">Nos menus</x-lien-menu></li>
            <li><x-lien-menu route="contact">Contact</x-lien-menu></li>
            @guest
                <li><x-lien-menu route="connexion">Connexion</x-lien-menu></li>
                <li><x-lien-menu route="inscription">Créer un compte</x-lien-menu></li>
            @endguest
            @auth
                @if (auth()->user()->aRole(RoleUtilisateur::Employe, RoleUtilisateur::Administrateur))
                    <li><x-lien-menu route="employe.accueil">Espace employé</x-lien-menu></li>
                    @if (auth()->user()->aRole(RoleUtilisateur::Administrateur))
                        <li><x-lien-menu route="admin.statistiques">Administration</x-lien-menu></li>
                    @endif
                @else
                    <li><x-lien-menu route="commandes.liste">Mes commandes</x-lien-menu></li>
                @endif
                <li><x-lien-menu route="profil">Mon profil</x-lien-menu></li>
                <li>
                    <form method="post" action="{{ route('deconnexion') }}">
                        @csrf
                        <button class="bouton-lien" type="submit">Déconnexion</button>
                    </form>
                </li>
            @endauth
        </ul>
    </nav>
</header>
