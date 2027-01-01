@use('App\Enums\RoleUtilisateur')
@use('App\Enums\StatutCommande')
@extends('layouts.equipe')

@php
    $administrateur = auth()->user()->aRole(RoleUtilisateur::Administrateur);
    $titre = $administrateur ? 'Espace administrateur' : 'Espace employé';

    // Dans l'ordre du parcours d'une commande.
    $acces = [
        'Accepter les nouvelles commandes' => StatutCommande::EnAttente,
        'Lancer la préparation' => StatutCommande::Acceptee,
        'Voir ce que la cuisine prépare' => StatutCommande::EnPreparation,
        'Suivre les livraisons parties' => StatutCommande::EnCoursLivraison,
        'Terminer les commandes livrées' => StatutCommande::Livree,
        'Récupérer le matériel prêté' => StatutCommande::AttenteRetourMateriel,
    ];
@endphp

@section('titre', $titre)

@section('page')
    <h1>{{ $titre }}</h1>
    <p class="discret">Choisissez ce que vous voulez traiter maintenant.</p>

    <section aria-labelledby="titre-traiter">
        <h2 class="titre-rubrique" id="titre-traiter">Commandes à traiter</h2>
        <ul class="acces list-unstyled">
            @foreach ($acces as $texte => $statut)
                <li>
                    <a href="{{ route('employe.commandes', ['statut' => $statut->value]) }}">
                        <x-badge-statut :statut="$statut" />
                        <span class="acces-texte">{{ $texte }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    <section aria-labelledby="titre-gerer">
        <h2 class="titre-rubrique" id="titre-gerer">Gérer le site</h2>
        <ul class="rubriques list-unstyled">
            @if ($administrateur)
                <li>
                    <div>
                        <h3>Dashboard</h3>
                        <p class="discret">Nombre de commandes et chiffre d'affaires par menu.</p>
                    </div>
                    <p class="rubriques-liens"><a href="{{ route('admin.statistiques') }}">Ouvrir le Dashboard</a></p>
                </li>
            @endif
            <li>
                <div>
                    <h3>Avis des clients</h3>
                    <p class="discret">Valider ou refuser avant la publication sur l'accueil.</p>
                </div>
                <p class="rubriques-liens"><a href="{{ route('employe.avis') }}">Voir les avis</a></p>
            </li>
            <li>
                <div>
                    <h3>Menus et plats</h3>
                    <p class="discret">Prix, stock, photos, composition et allergènes.</p>
                </div>
                <p class="rubriques-liens"><a href="{{ route('employe.menus') }}">Menus</a> <a href="{{ route('employe.plats') }}">Plats</a></p>
            </li>
            <li>
                <div>
                    <h3>Horaires d'ouverture</h3>
                    <p class="discret">Affichés dans le pied de page du site.</p>
                </div>
                <p class="rubriques-liens"><a href="{{ route('employe.horaires') }}">Modifier les horaires</a></p>
            </li>
            @if ($administrateur)
                <li>
                    <div>
                        <h3>Comptes employés</h3>
                        <p class="discret">Créer, désactiver ou réactiver un compte.</p>
                    </div>
                    <p class="rubriques-liens"><a href="{{ route('admin.employes') }}">Voir les employés</a></p>
                </li>
            @endif
        </ul>
    </section>
@endsection
