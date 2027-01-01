{{-- Statut d'une commande. Le texte est toujours écrit : la couleur seule ne suffit pas. --}}
@props(['statut'])
@use('App\Enums\StatutCommande')

@php
    $classe = match ($statut) {
        StatutCommande::EnAttente => 'badge-attente',
        StatutCommande::Acceptee, StatutCommande::EnPreparation, StatutCommande::EnCoursLivraison => 'badge-en-cours',
        StatutCommande::AttenteRetourMateriel => 'badge-materiel',
        StatutCommande::Livree, StatutCommande::Terminee => 'badge-fait',
        StatutCommande::Annulee => 'badge-annule',
    };
@endphp

<span class="badge-statut {{ $classe }}">{{ $statut->libelle() }}</span>
