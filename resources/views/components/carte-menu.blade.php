@props(['menu', 'niveau' => 'h2'])
@use('App\Support\Affichage')

<article class="carte-menu">
    @if ($image = $menu->images->first())
        <img src="{{ asset($image->chemin) }}" alt="{{ $image->texte_alternatif }}" width="1200" height="800" loading="lazy">
    @endif
    <div class="carte-menu-texte">
        <p class="etiquettes"><span>Thème : {{ $menu->theme->libelle }}</span> <span>Régime : {{ $menu->regime->libelle }}</span></p>
        <{{ $niveau }} class="carte-menu-titre">{{ $menu->titre }}</{{ $niveau }}>
        <p>{{ $menu->description }}</p>
        <p class="carte-menu-prix"><strong>{{ Affichage::euros($menu->prix_par_personne) }}</strong> par personne<br>À partir de {{ $menu->nb_personnes_minimum }} personnes</p>
        @unless ($menu->disponible())
            <p class="epuise">Épuisé pour le moment</p>
        @endunless
        <a class="btn bouton-vert" href="{{ route('menus.detail', $menu->id) }}">Voir le détail<span class="visually-hidden"> : {{ $menu->titre }}</span></a>
    </div>
</article>
