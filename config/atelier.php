<?php

// Coordonnées de l'entreprise : pied de page, contact, pages légales et départ des livraisons.
return [
    'adresse' => '123 Cours de la Marne',
    'code_postal' => '33000',
    'ville' => 'Bordeaux',

    // Reçoit les messages du formulaire de contact.
    'email' => env('ATELIER_EMAIL', 'contact@example.com'),

    // Position donnée par l'IGN pour cette adresse : le départ ne dépend pas d'une recherche.
    'longitude' => -0.565663,
    'latitude' => 44.829204,
];
