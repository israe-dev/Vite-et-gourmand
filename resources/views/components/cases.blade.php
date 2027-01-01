{{-- Groupe de cases à cocher. "options" : numéro => texte. "groupe" distingue plusieurs listes du même champ. --}}
@props(['nom', 'legende', 'options', 'choisis' => [], 'groupe' => ''])

@php
    // Après une erreur, la saisie remplace les valeurs de départ, même si tout est décoché.
    $cochees = session()->hasOldInput() ? old($nom, []) : $choisis;
    $cochees = array_map('strval', array_filter((array) $cochees, 'is_scalar'));
    $erreur = $errors->has($nom) || $errors->has($nom.'.*');
@endphp

<fieldset class="champ cases" @if ($erreur) aria-describedby="{{ $nom }}{{ $groupe }}-erreur" @endif>
    <legend class="form-label">{{ $legende }}</legend>
    <div class="cases-liste">
        @foreach ($options as $numero => $texte)
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="{{ $nom }}-{{ $numero }}" name="{{ $nom }}[]" value="{{ $numero }}" @checked(in_array((string) $numero, $cochees, true))>
                <label class="form-check-label" for="{{ $nom }}-{{ $numero }}">{{ $texte }}</label>
            </div>
        @endforeach
    </div>
    @if ($erreur)
        <p class="champ-erreur" id="{{ $nom }}{{ $groupe }}-erreur">Erreur : {{ $errors->first($nom) ?: $errors->first($nom.'.*') }}</p>
    @endif
</fieldset>
