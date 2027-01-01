@use('App\Models\Avis')
@use('App\Support\Affichage')
@extends('layouts.public')

@section('titre', 'Commande '.$commande->reference)

@push('scripts')
    <script src="{{ asset('js/commande.js') }}" defer></script>
@endpush

@section('contenu')
    <div class="container section">
        <p><a href="{{ route('commandes.liste') }}">Retour à mes commandes</a></p>
        <h1>Commande {{ $commande->reference }}</h1>
        <p>Statut : <strong>{{ $commande->statut->libelle() }}</strong></p>

        <div class="row g-4">
            <section class="col-12 col-lg-6" aria-labelledby="titre-detail">
                <div class="carte">
                    <h2 id="titre-detail" class="h4">{{ $commande->menu->titre }}</h2>
                    <p>Le {{ Affichage::date($commande->date_prestation) }} à {{ Affichage::heure($commande->heure_livraison) }}</p>
                    <p>{{ $commande->adresse_livraison }}<br>{{ $commande->code_postal_livraison }} {{ $commande->ville_livraison }}</p>
                    <dl class="faits">
                        <div><dt>Nombre de personnes</dt><dd>{{ $commande->nombre_personnes }}</dd></div>
                        <div><dt>Prix par personne</dt><dd>{{ Affichage::euros($commande->prix_unitaire) }}</dd></div>
                        <div><dt>Menu{{ $commande->taux_remise > 0 ? ', remise de '.(int) $commande->taux_remise.' % comprise' : '' }}</dt><dd>{{ Affichage::euros($commande->prix_menu) }}</dd></div>
                        <div><dt>Livraison</dt><dd>{{ Affichage::euros($commande->prix_livraison) }}</dd></div>
                        <div class="total"><dt>Total</dt><dd>{{ Affichage::euros($commande->total) }}</dd></div>
                    </dl>
                    @if ($commande->motif_annulation)
                        <p class="mb-0">Motif de l'annulation : {{ $commande->motif_annulation }}</p>
                    @endif
                </div>
            </section>

            <section class="col-12 col-lg-6" aria-labelledby="titre-suivi">
                <div class="carte">
                    <h2 id="titre-suivi" class="h4">Suivi</h2>
                    <ol class="suivi">
                        @foreach ($commande->historique as $etape)
                            <li><strong>{{ $etape->statut->libelle() }}</strong><br>{{ Affichage::dateHeure($etape->created_at) }}</li>
                        @endforeach
                    </ol>
                </div>
            </section>
        </div>

        @can('update', $commande)
            <section class="suite" aria-labelledby="titre-actions">
                <h2 id="titre-actions" class="h4">Changer cette commande</h2>
                <p>C'est possible tant que notre équipe ne l'a pas acceptée.</p>
                <a class="btn bouton-vert" href="{{ route('commandes.modifier', $commande->id) }}">Modifier la commande</a>
                <details class="annulation">
                    <summary>Annuler la commande</summary>
                    <form method="post" action="{{ route('commandes.annuler', $commande->id) }}" data-envoi-unique>
                        @csrf
                        <p>L'annulation est définitive.</p>
                        <button class="btn bouton-principal" type="submit">Confirmer l'annulation</button>
                    </form>
                </details>
            </section>
        @endcan

        @can('create', [Avis::class, $commande])
            <section class="suite formulaire" aria-labelledby="titre-avis">
                <h2 id="titre-avis" class="h4">Donner votre avis</h2>
                <form class="carte" method="post" action="{{ route('commandes.avis', $commande->id) }}" data-envoi-unique>
                    @csrf
                    <x-champ nom="note" libelle="Note" type="select" :options="['' => 'Choisir une note', 5 => '5 sur 5', 4 => '4 sur 5', 3 => '3 sur 5', 2 => '2 sur 5', 1 => '1 sur 5']" />
                    <x-champ nom="commentaire" libelle="Commentaire" type="textarea" rows="4" minlength="10" maxlength="1000" aide="Votre prénom et votre avis seront publiés après validation." />
                    <button class="btn bouton-principal" type="submit">Envoyer mon avis</button>
                </form>
            </section>
        @endcan

        @if ($commande->avis)
            <section class="suite" aria-labelledby="titre-mon-avis">
                <h2 id="titre-mon-avis" class="h4">Votre avis : {{ $commande->avis->note }} sur 5</h2>
                <p>{{ $commande->avis->commentaire }}</p>
            </section>
        @endif
    </div>
@endsection
