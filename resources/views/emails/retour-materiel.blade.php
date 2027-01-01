@use('App\Support\Affichage')
@extends('emails.gabarit')

@section('contenu')
    <p>Bonjour {{ $commande->utilisateur->prenom }},</p>
    <p>Du matériel vous a été prêté pour la commande <strong>{{ $commande->reference }}</strong> : {{ $commande->pret->description }}.</p>
    <p>Merci de le rendre au plus tard le <strong>{{ Affichage::date($commande->pret->date_limite_retour) }}</strong> (10 jours ouvrés).</p>
    <p>Après cette date, des frais de {{ Affichage::euros($commande->pret->montant_penalite) }} sont dus, comme prévu dans nos conditions générales de vente.</p>
    <p>
        Pour organiser le retour, contactez-nous : {{ config('atelier.email') }}<br>
        {{ config('atelier.adresse') }}, {{ config('atelier.code_postal') }} {{ config('atelier.ville') }}
    </p>
@endsection
