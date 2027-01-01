{{-- data-annonce : filtres.js recopie ce texte dans la zone lue par les lecteurs d'écran. --}}
<div class="row g-4" data-annonce="{{ $annonce }}">
    @foreach ($menus as $menu)
        <div class="col-12 col-md-6 col-lg-4"><x-carte-menu :menu="$menu" /></div>
    @endforeach
</div>
