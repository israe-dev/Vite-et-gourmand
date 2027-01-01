@use('App\Support\Affichage')
@extends('layouts.equipe')

@section('titre', 'Avis à valider')

@section('page')
    <h1>Avis à valider</h1>
    <p>Un avis validé est publié sur l'accueil avec le prénom du client. Un avis refusé n'est jamais publié.</p>

    <ul class="lignes list-unstyled">
        @forelse ($avis as $unAvis)
            <li>
                <div>
                    <h2 class="h5">{{ $unAvis->auteur() }} : {{ $unAvis->note }} sur 5</h2>
                    <p>{{ $unAvis->commande->menu->titre }}, commande {{ $unAvis->commande->reference }}, avis du {{ Affichage::date($unAvis->created_at) }}</p>
                    <blockquote class="coupure">{{ $unAvis->commentaire }}</blockquote>
                </div>
                <div class="actions">
                    <form method="post" action="{{ route('employe.avis.valider', $unAvis->id) }}">
                        @csrf
                        <button class="btn bouton-vert" type="submit">Valider<span class="visually-hidden"> l'avis sur {{ $unAvis->commande->reference }}</span></button>
                    </form>
                    <form method="post" action="{{ route('employe.avis.refuser', $unAvis->id) }}">
                        @csrf
                        <button class="btn bouton-principal" type="submit">Refuser<span class="visually-hidden"> l'avis sur {{ $unAvis->commande->reference }}</span></button>
                    </form>
                </div>
            </li>
        @empty
            <li>Aucun avis en attente.</li>
        @endforelse
    </ul>
@endsection
