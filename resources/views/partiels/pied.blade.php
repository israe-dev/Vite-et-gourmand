<footer class="pied">
    <div class="container">
        <div class="pied-colonnes">
            <div>
                <img class="logo" src="{{ asset('images/logo/logo-vite-gourmand-clair.svg') }}" alt="Vite &amp; Gourmand" width="227" height="32" loading="lazy">
                <p class="pied-discret">Traiteur à Bordeaux, par Julie et José.</p>
                <address>
                    {{ config('atelier.adresse') }}<br>
                    {{ config('atelier.code_postal') }} {{ config('atelier.ville') }}<br>
                    <a href="mailto:{{ config('atelier.email') }}">{{ config('atelier.email') }}</a>
                </address>
                {{-- Pas encore d'adresse : de simples dessins, sans lien, cachés aux lecteurs d'écran. --}}
                <div class="pied-reseaux" aria-hidden="true">
                    <span><x-icone nom="facebook" /></span>
                    <span><x-icone nom="instagram" /></span>
                    <span><x-icone nom="x" /></span>
                    <span><x-icone nom="youtube" /></span>
                </div>
            </div>
            <nav aria-labelledby="titre-liens">
                <h2 class="pied-titre" id="titre-liens">Liens rapides</h2>
                <ul class="pied-liens list-unstyled">
                    <li><a href="{{ route('accueil') }}">Accueil</a></li>
                    <li><a href="{{ route('menus') }}">Menus</a></li>
                    <li><a href="{{ route('contact') }}">Contact</a></li>
                </ul>
            </nav>
            <div>
                <h2 class="pied-titre">Horaires</h2>
                <dl class="horaires">
                    @foreach ($horaires as $horaire)
                        <div>
                            <dt>{{ $horaire->nomDuJour() }}</dt>
                            <dd>{{ $horaire->plage() }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
            <nav aria-labelledby="titre-legal">
                <h2 class="pied-titre" id="titre-legal">Mentions légales</h2>
                <ul class="pied-liens list-unstyled">
                    <li><a href="{{ route('mentions') }}">Mentions légales</a></li>
                    <li><a href="{{ route('cgv') }}">Conditions générales de vente</a></li>
                    <li><a href="{{ route('confidentialite') }}">Politique de confidentialité</a></li>
                </ul>
            </nav>
        </div>
        <div class="pied-bas pied-discret">
            <p>© {{ now()->year }} Vite &amp; Gourmand. Tous droits réservés.</p>
            <p>Créé avec <x-icone nom="coeur" class="pied-coeur" /><span class="visually-hidden">cœur</span> pour les passionnés de cuisine.</p>
        </div>
    </div>
</footer>
