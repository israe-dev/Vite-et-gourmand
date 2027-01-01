@use('App\Support\Affichage')
@extends('emails.gabarit')

@section('contenu')
    <p>Bonjour {{ $commande->utilisateur->prenom }},</p>
    <p>Votre commande <strong>{{ $commande->reference }}</strong> est enregistrée. Notre équipe va l'étudier.</p>
    <p>
        {{ $commande->menu->titre }}, {{ $commande->nombre_personnes }} personnes<br>
        Le {{ Affichage::date($commande->date_prestation) }} à {{ Affichage::heure($commande->heure_livraison) }}<br>
        {{ $commande->adresse_livraison }}, {{ $commande->code_postal_livraison }} {{ $commande->ville_livraison }}
    </p>
    <p>
        Menu : {{ Affichage::euros($commande->prix_menu) }}<br>
        Livraison : {{ Affichage::euros($commande->prix_livraison) }}<br>
        <strong>Total : {{ Affichage::euros($commande->total) }}</strong>
    </p>
    <p>Conditions du menu : {{ $commande->menu->conditions }}</p>
    <p>Tant que la commande n'est pas acceptée, vous pouvez la modifier ou l'annuler depuis la page « Mes commandes ».</p>
@endsection
