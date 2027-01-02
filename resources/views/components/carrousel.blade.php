{{-- Photos à faire défiler. "photos" : liste de [adresse, texte, largeur, hauteur]. Animé par carrousel.js. --}}
{{-- Sans JavaScript, les photos défilent au doigt ou avec les flèches du clavier. Une seule photo : une simple image. --}}
@props(['nom', 'photos'])

@if (count($photos) === 1)
    <div {{ $attributes->class('carrousel') }}>
        <img class="carrousel-seule" src="{{ $photos[0]['adresse'] }}" alt="{{ $photos[0]['texte'] }}" width="{{ $photos[0]['largeur'] }}" height="{{ $photos[0]['hauteur'] }}">
    </div>
@elseif (count($photos) > 1)
    <div {{ $attributes->class('carrousel') }} role="group" aria-roledescription="carrousel" aria-label="{{ $nom }}" data-carrousel>
        <div class="carrousel-cadre">
            <ul class="carrousel-piste list-unstyled" tabindex="0" aria-label="Photos, à faire défiler">
                @foreach ($photos as $photo)
                    <li><img src="{{ $photo['adresse'] }}" alt="{{ $photo['texte'] }}" width="{{ $photo['largeur'] }}" height="{{ $photo['hauteur'] }}" @if (! $loop->first) loading="lazy" @endif></li>
                @endforeach
            </ul>
            <button class="carrousel-fleche" type="button" data-pas="-1" aria-label="Photo précédente" hidden><x-icone nom="gauche" /></button>
            <button class="carrousel-fleche" type="button" data-pas="1" aria-label="Photo suivante" hidden><x-icone nom="droite" /></button>
            <div class="carrousel-bas" hidden>
                <div class="carrousel-traits">
                    @foreach ($photos as $photo)
                        <button class="carrousel-trait" type="button" data-photo="{{ $loop->index }}" aria-label="Photo {{ $loop->iteration }} sur {{ $loop->count }}" @if ($loop->first) aria-current="true" @endif></button>
                    @endforeach
                </div>
                <button class="carrousel-pause" type="button" aria-label="Mettre en pause" title="Mettre en pause">
                    <span data-si="actif"><x-icone nom="pause" /></span>
                    <span data-si="arrete" hidden><x-icone nom="lecture" /></span>
                </button>
            </div>
        </div>
        {{-- Caché à l'écran, lu à voix haute quand la personne change de photo. --}}
        <p class="carrousel-position visually-hidden" role="status" aria-live="off">Photo 1 sur {{ count($photos) }}</p>
    </div>
@endif
