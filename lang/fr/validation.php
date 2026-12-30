<?php

// Seulement les règles utilisées par les formulaires du site.
return [
    'ascii' => 'Le champ :attribute ne doit pas contenir d\'accent.',
    'confirmed' => 'Les deux mots de passe sont différents.',
    'current_password' => 'Le mot de passe actuel est incorrect.',
    'email' => 'Saisissez une adresse e-mail valide, par exemple nom@exemple.fr.',
    'max' => [
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
    ],
    'min' => [
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'password' => [
        'mixed' => 'Le :attribute doit contenir au moins une majuscule et une minuscule.',
        'numbers' => 'Le :attribute doit contenir au moins un chiffre.',
        'symbols' => 'Le :attribute doit contenir au moins un caractère spécial.',
    ],
    'regex' => 'Le format du champ :attribute est incorrect.',
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être un texte.',
    'unique' => 'Cette adresse e-mail est déjà utilisée.',

    'custom' => [
        'telephone' => ['regex' => 'Saisissez un numéro à 10 chiffres, par exemple 06 12 34 56 78.'],
        'code_postal' => ['regex' => 'Saisissez un code postal à 5 chiffres.'],
    ],

    'attributes' => [
        'adresse' => 'adresse',
        'code_postal' => 'code postal',
        'email' => 'e-mail',
        'mot_de_passe_actuel' => 'mot de passe actuel',
        'nom' => 'nom',
        'password' => 'mot de passe',
        'prenom' => 'prénom',
        'telephone' => 'téléphone',
        'ville' => 'ville',
    ],
];
