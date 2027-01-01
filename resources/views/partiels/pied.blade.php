<footer class="pied">
    <div class="container">
        <div class="row g-4">
            <div class="col-12 col-md-6 col-lg-4">
                <img class="logo" src="{{ asset('images/logo/logo-vite-gourmand-clair.svg') }}" alt="Vite &amp; Gourmand" width="227" height="32" loading="lazy">
                <p>Traiteur à Bordeaux, par Julie et José.</p>
                <address class="mb-0">
                    {{ config('atelier.adresse') }}<br>
                    {{ config('atelier.code_postal') }} {{ config('atelier.ville') }}<br>
                    <a href="mailto:{{ config('atelier.email') }}">{{ config('atelier.email') }}</a>
                </address>
            </div>
            <div class="col-12 col-md-6 col-lg-4">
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
            <nav class="col-12 col-lg-4" aria-labelledby="titre-liens">
                <h2 class="pied-titre" id="titre-liens">Liens utiles</h2>
                <ul class="pied-liens list-unstyled">
                    <li><a href="{{ route('menus') }}">Nos menus</a></li>
                    <li><a href="{{ route('contact') }}">Contact</a></li>
                    <li><a href="{{ route('mentions') }}">Mentions légales</a></li>
                    <li><a href="{{ route('cgv') }}">Conditions générales de vente</a></li>
                    <li><a href="{{ route('confidentialite') }}">Politique de confidentialité</a></li>
                </ul>
            </nav>
        </div>
    </div>
</footer>
