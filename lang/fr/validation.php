<?php

// Seulement les règles utilisées par les formulaires du site.
return [
    'after_or_equal' => 'Le champ :attribute doit être une date à partir du :date.',
    'ascii' => 'Le champ :attribute ne doit pas contenir d\'accent.',
    'between' => [
        'numeric' => 'Le champ :attribute doit être compris entre :min et :max.',
    ],
    'confirmed' => 'Les deux mots de passe sont différents.',
    'current_password' => 'Le mot de passe actuel est incorrect.',
    'date_format' => 'Le format du champ :attribute est incorrect.',
    'email' => 'Saisissez une adresse e-mail valide, par exemple nom@exemple.fr.',
    'enum' => 'Le choix du champ :attribute est incorrect.',
    'exists' => 'Le choix du champ :attribute est incorrect.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'max' => [
        'numeric' => 'Le champ :attribute ne doit pas dépasser :max.',
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
    ],
    'min' => [
        'numeric' => 'Le champ :attribute doit être au moins égal à :min.',
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'numeric' => 'Le champ :attribute doit être un nombre.',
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
        'code_postal_livraison' => ['regex' => 'Saisissez un code postal à 5 chiffres.'],
    ],

    'attributes' => [
        'adresse' => 'adresse',
        'adresse_livraison' => 'adresse de livraison',
        'code_postal' => 'code postal',
        'code_postal_livraison' => 'code postal',
        'commentaire' => 'commentaire',
        'date_prestation' => 'date de la prestation',
        'description' => 'description',
        'email' => 'e-mail',
        'fourchette' => 'fourchette de prix',
        'heure_livraison' => 'heure de livraison',
        'mot_de_passe_actuel' => 'mot de passe actuel',
        'nom' => 'nom',
        'nombre_personnes' => 'nombre de personnes',
        'note' => 'note',
        'password' => 'mot de passe',
        'personnes' => 'nombre de personnes',
        'prenom' => 'prénom',
        'prix_max' => 'prix maximum',
        'regime' => 'régime',
        'telephone' => 'téléphone',
        'theme' => 'thème',
        'titre' => 'titre',
        'ville' => 'ville',
        'ville_livraison' => 'ville',
    ],
];
