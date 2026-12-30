@use('App\Enums\RoleUtilisateur')

<header class="entete">
    <nav class="container entete-nav" aria-label="Navigation principale">
        <a class="marque" href="{{ route('accueil') }}">Vite &amp; Gourmand</a>
        <ul class="menu-principal list-unstyled">
            <li><x-lien-menu route="accueil">Accueil</x-lien-menu></li>
            @guest
                <li><x-lien-menu route="connexion">Connexion</x-lien-menu></li>
                <li><x-lien-menu route="inscription">Créer un compte</x-lien-menu></li>
            @endguest
            @auth
                @if (auth()->user()->aRole(RoleUtilisateur::Employe, RoleUtilisateur::Administrateur))
                    <li><x-lien-menu route="employe.accueil">Espace employé</x-lien-menu></li>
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
