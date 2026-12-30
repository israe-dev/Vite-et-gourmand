{{-- Un champ de formulaire : étiquette, aide et erreur sont reliées au champ pour les lecteurs d'écran. --}}
@props(['nom', 'libelle', 'type' => 'text', 'valeur' => '', 'aide' => null, 'obligatoire' => true])

@php
    // Un mot de passe n'est jamais réaffiché. Un tableau envoyé à la place d'un texte est ignoré.
    $saisie = $type === 'password' ? null : old($nom, $valeur);
    $saisie = is_scalar($saisie) ? $saisie : '';
    $descriptions = collect([
        $aide ? "{$nom}-aide" : null,
        $errors->has($nom) ? "{$nom}-erreur" : null,
    ])->filter()->implode(' ');
@endphp

<div class="champ">
    <label class="form-label" for="{{ $nom }}">{{ $libelle }}@unless ($obligatoire) <span class="facultatif">(facultatif)</span>@endunless</label>
    <input {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($nom)]) }}
        id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}" value="{{ $saisie }}"
        @required($obligatoire)
        @if ($descriptions) aria-describedby="{{ $descriptions }}" @endif
        @error($nom) aria-invalid="true" @enderror>
    @if ($aide)
        <p class="champ-aide" id="{{ $nom }}-aide">{{ $aide }}</p>
    @endif
    @error($nom)
        <p class="champ-erreur" id="{{ $nom }}-erreur">Erreur : {{ $message }}</p>
    @enderror
</div>
