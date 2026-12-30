<footer class="pied">
    <div class="container">
        <div class="row g-4">
            <div class="col-12 col-md-6">
                <h2 class="pied-titre">Vite &amp; Gourmand</h2>
                <p class="mb-0">Traiteur à Bordeaux, par Julie et José.</p>
                <address class="mb-0">
                    {{ config('atelier.adresse') }}<br>
                    {{ config('atelier.code_postal') }} {{ config('atelier.ville') }}
                </address>
            </div>
            <div class="col-12 col-md-6">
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
        </div>
    </div>
</footer>
