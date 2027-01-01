@extends('emails.gabarit')

@section('contenu')
    <p>Bonjour {{ $commande->utilisateur->prenom }},</p>
    <p>Votre commande <strong>{{ $commande->reference }}</strong> ({{ $commande->menu->titre }}) est terminée. Merci de votre confiance.</p>
    <p>Connectez-vous à votre compte pour donner une note et un commentaire :</p>
    <p><a href="{{ $lien }}" style="color:#2B1E16;">Donner mon avis</a></p>
@endsection
