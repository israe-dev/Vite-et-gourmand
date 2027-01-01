{{-- Un champ de formulaire : étiquette, aide et erreur sont reliées au champ pour les lecteurs d'écran. --}}
{{-- type="textarea" donne une grande zone ; type="select" donne une liste, avec "options" (valeur => texte). --}}
@props(['nom', 'libelle', 'type' => 'text', 'valeur' => '', 'aide' => null, 'obligatoire' => true, 'options' => []])

@php
    // Un mot de passe n'est jamais réaffiché. Un tableau envoyé à la place d'un texte est ignoré.
    $saisie = $type === 'password' ? null : old($nom, $valeur);
    $saisie = is_scalar($saisie) ? (string) $saisie : '';
    $descriptions = collect([
        $aide ? "{$nom}-aide" : null,
        $errors->has($nom) ? "{$nom}-erreur" : null,
    ])->filter()->implode(' ');
    $communs = $attributes->class([
        'form-control' => $type !== 'select',
        'form-select' => $type === 'select',
        'is-invalid' => $errors->has($nom),
    ])->merge(array_filter([
        'id' => $nom,
        'name' => $nom,
        'required' => $obligatoire,
        'aria-describedby' => $descriptions,
        'aria-invalid' => $errors->has($nom) ? 'true' : null,
    ]));
@endphp

<div class="champ">
    <label class="form-label" for="{{ $nom }}">{{ $libelle }}@unless ($obligatoire) <span class="facultatif">(facultatif)</span>@endunless</label>
    @if ($type === 'textarea')
        <textarea {{ $communs }}>{{ $saisie }}</textarea>
    @elseif ($type === 'select')
        <select {{ $communs }}>
            @foreach ($options as $cle => $texte)
                <option value="{{ $cle }}" @selected((string) $cle === $saisie)>{{ $texte }}</option>
            @endforeach
        </select>
    @else
        <input {{ $communs }} type="{{ $type }}" value="{{ $saisie }}">
    @endif
    @if ($aide)
        <p class="champ-aide" id="{{ $nom }}-aide">{{ $aide }}</p>
    @endif
    @error($nom)
        <p class="champ-erreur" id="{{ $nom }}-erreur">Erreur : {{ $message }}</p>
    @enderror
</div>
