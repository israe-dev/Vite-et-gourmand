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
    <div class="commande-titre">
        <h1>Commande <span class="ensemble">{{ $commande->reference }}</span></h1>
        <p><span class="visually-hidden">Statut : </span><x-badge-statut :statut="$commande->statut" /></p>
    </div>

    @if ($suivant)
        <section class="carte carte-bloc carte-etape" aria-labelledby="titre-etape">
            <h2 id="titre-etape" class="h4">Étape suivante</h2>
            <form method="post" action="{{ route('employe.commandes.statut', $commande->id) }}" data-envoi-unique>
                @csrf
                <input type="hidden" name="nouveau_statut" value="{{ $suivant->value }}">
                @if ($commande->statut === StatutCommande::AttenteRetourMateriel)
                    <p>Terminer la commande confirme que le matériel est rendu aujourd'hui.</p>
                @endif
                {{-- Espaces insécables : un guillemet ne passe jamais seul à la ligne. --}}
                <button class="btn bouton-vert" type="submit">Passer au statut <span class="ensemble">«&nbsp;{{ $suivant->libelle() }}&nbsp;»</span></button>
            </form>
        </section>
    @endif

    <div class="commande-blocs">
        <div>
            <section class="carte carte-bloc" aria-labelledby="titre-detail">
                <h2 id="titre-detail" class="h4">{{ $commande->menu->titre }}</h2>
                <p><strong>Le {{ Affichage::date($commande->date_prestation) }} à {{ Affichage::heure($commande->heure_livraison) }}</strong><br>{{ $commande->adresse_livraison }}<br>{{ $commande->code_postal_livraison }} {{ $commande->ville_livraison }}</p>
                <dl class="faits">
                    <div><dt>Nombre de personnes</dt><dd>{{ $commande->nombre_personnes }}</dd></div>
                    <div><dt>Prix par personne</dt><dd>{{ Affichage::euros($commande->prix_unitaire) }}</dd></div>
                    <div><dt>Menu{{ $commande->taux_remise > 0 ? ', remise de '.(int) $commande->taux_remise.' % comprise' : '' }}</dt><dd>{{ Affichage::euros($commande->prix_menu) }}</dd></div>
                    <div><dt>Livraison</dt><dd>{{ Affichage::euros($commande->prix_livraison) }}</dd></div>
                    <div class="total"><dt>Total</dt><dd>{{ Affichage::euros($commande->total) }}</dd></div>
                </dl>
            </section>

            <section class="carte carte-bloc" aria-labelledby="titre-client">
                <h2 id="titre-client" class="h4">Client</h2>
                <p class="coupure">{{ $commande->utilisateur->nomAffiche() }}<br>GSM : {{ $commande->utilisateur->telephone }}<br>E-mail : {{ $commande->utilisateur->email }}</p>
            </section>
        </div>

        <div>
            <section class="carte carte-bloc" aria-labelledby="titre-suivi">
                <h2 id="titre-suivi" class="h4">Suivi</h2>
                {{-- role="list" : Safari n'annonce plus une liste sans puces. --}}
                <ol class="frise" role="list">
                    @foreach ($commande->historique as $etape)
                        <li><strong>{{ $etape->statut->libelle() }}</strong><br><span class="discret">{{ Affichage::dateHeure($etape->created_at) }}, par {{ $etape->auteur?->nomAffiche() ?? 'un compte supprimé' }}</span></li>
                    @endforeach
                </ol>
                @if ($commande->motif_annulation)
                    <p class="coupure">Motif de l'annulation : {{ $commande->motif_annulation }}</p>
                @endif
                @if ($commande->mode_contact_annulation)
                    <p>Client contacté par : {{ $commande->mode_contact_annulation->libelle() }}</p>
                @endif
            </section>

            @if ($commande->pret)
                <section class="carte carte-bloc" aria-labelledby="titre-pret">
                    <h2 id="titre-pret" class="h4">Matériel prêté</h2>
                    <dl class="faits">
                        <div><dt>Matériel</dt><dd class="coupure">{{ $commande->pret->description }}</dd></div>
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
                <section class="carte carte-bloc" aria-labelledby="titre-pret">
                    <h2 id="titre-pret" class="h4">Prêter du matériel</h2>
                    <form method="post" action="{{ route('employe.commandes.pret', $commande->id) }}" data-envoi-unique>
                        @csrf
                        <x-champ nom="materiel" libelle="Matériel prêté" maxlength="255" aide="Par exemple : vaisselle pour 20 personnes, 3 plateaux. Un seul prêt par commande." />
                        <button class="btn bouton-vert" type="submit">Enregistrer le prêt</button>
                    </form>
                </section>
            @endif
        </div>
    </div>

    @if ($commande->statut->annulable())
        <section class="carte carte-bloc carte-annuler" aria-labelledby="titre-annulation">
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
