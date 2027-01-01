@use('App\Enums\ModeContact')
@use('App\Enums\StatutCommande')
@use('App\Support\Affichage')
@extends('layouts.equipe')

@section('titre', 'Commande '.$commande->reference)

@php
    $suivant = $commande->statutSuivant();
    $contacts = collect(ModeContact::cases())->mapWithKeys(fn ($mode) => [$mode->value => $mode->libelle()]);
@endphp

@section('page')
    <p><a href="{{ route('employe.commandes') }}">Retour aux commandes</a></p>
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
                <h3 class="h5 mt-4">Client</h3>
                <p class="coupure">{{ $commande->utilisateur->nomAffiche() }}<br>GSM : {{ $commande->utilisateur->telephone }}<br>E-mail : {{ $commande->utilisateur->email }}</p>
            </div>
        </section>

        <section class="col-12 col-lg-6" aria-labelledby="titre-suivi">
            <div class="carte">
                <h2 id="titre-suivi" class="h4">Suivi</h2>
                <ol class="suivi">
                    @foreach ($commande->historique as $etape)
                        <li><strong>{{ $etape->statut->libelle() }}</strong><br>{{ Affichage::dateHeure($etape->created_at) }}, par {{ $etape->auteur?->nomAffiche() ?? 'un compte supprimé' }}</li>
                    @endforeach
                </ol>
                @if ($commande->motif_annulation)
                    <p>Motif de l'annulation : {{ $commande->motif_annulation }}</p>
                @endif
                @if ($commande->mode_contact_annulation)
                    <p>Client contacté par : {{ $commande->mode_contact_annulation->libelle() }}</p>
                @endif
            </div>
        </section>
    </div>

    @if ($suivant)
        <section class="suite" aria-labelledby="titre-etape">
            <h2 id="titre-etape" class="h4">Étape suivante</h2>
            <form method="post" action="{{ route('employe.commandes.statut', $commande->id) }}" data-envoi-unique>
                @csrf
                <input type="hidden" name="nouveau_statut" value="{{ $suivant->value }}">
                @if ($commande->statut === StatutCommande::AttenteRetourMateriel)
                    <p>Terminer la commande confirme que le matériel est rendu aujourd'hui.</p>
                @endif
                <button class="btn bouton-vert" type="submit">Passer au statut « {{ $suivant->libelle() }} »</button>
            </form>
        </section>
    @endif

    @if ($commande->pret)
        <section class="suite" aria-labelledby="titre-pret">
            <h2 id="titre-pret" class="h4">Matériel prêté</h2>
            <dl class="faits faits-etroits">
                <div><dt>Matériel</dt><dd>{{ $commande->pret->description }}</dd></div>
                <div><dt>Prêt enregistré le</dt><dd>{{ Affichage::date($commande->pret->date_pret) }}</dd></div>
                @if ($commande->pret->date_limite_retour)
                    <div><dt>À rendre au plus tard le</dt><dd>{{ Affichage::date($commande->pret->date_limite_retour) }}</dd></div>
                @endif
                <div><dt>Retour</dt><dd>
                    @if ($commande->pret->date_retour)
                        Rendu le {{ Affichage::date($commande->pret->date_retour) }}
                    @elseif ($commande->statut === StatutCommande::Annulee)
                        Prêt annulé avec la commande
                    @else
                        Pas encore rendu
                    @endif
                </dd></div>
            </dl>
        </section>
    @elseif ($commande->peutRecevoirUnPret())
        <section class="suite formulaire" aria-labelledby="titre-pret">
            <h2 id="titre-pret" class="h4">Prêter du matériel</h2>
            <form class="carte" method="post" action="{{ route('employe.commandes.pret', $commande->id) }}" data-envoi-unique>
                @csrf
                <x-champ nom="materiel" libelle="Matériel prêté" maxlength="255" aide="Par exemple : vaisselle pour 20 personnes, 3 plateaux. Un seul prêt par commande." />
                <button class="btn bouton-vert" type="submit">Enregistrer le prêt</button>
            </form>
        </section>
    @endif

    @if ($commande->statut->annulable())
        <section class="suite formulaire" aria-labelledby="titre-annulation">
            <h2 id="titre-annulation" class="h4">Annuler</h2>
            <p>Contactez d'abord le client, par GSM ou par e-mail.</p>
            <x-confirmation :action="route('employe.commandes.annuler', $commande->id)" titre="Annuler cette commande" bouton="Confirmer l'annulation" :ouvert="$errors->hasAny(['motif', 'mode_contact'])">
                <x-champ nom="motif" libelle="Motif de l'annulation" type="textarea" rows="3" minlength="5" maxlength="500" aide="Le client verra ce motif dans le suivi de sa commande." />
                <x-champ nom="mode_contact" libelle="Client contacté par" type="select" :options="['' => 'Choisir'] + $contacts->all()" />
                <p>L'annulation est définitive.</p>
            </x-confirmation>
        </section>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/commande.js') }}" defer></script>
@endpush
