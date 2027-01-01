@extends('layouts.equipe')

@section('titre', 'Horaires')

@section('page')
    <div class="formulaire">
        <h1>Horaires</h1>
        <p>Ces horaires sont affichés dans le pied de page du site. Pour un jour fermé, les heures sont ignorées.</p>

        <form class="carte" method="post" action="{{ route('employe.horaires.enregistrer') }}">
            @csrf
            @method('PUT')
            @foreach ($semaine as $horaire)
                <fieldset class="jour">
                    <legend class="h5">{{ $horaire->nomDuJour() }}</legend>
                    <div class="row">
                        <div class="col-12 col-md-4"><x-champ :nom="'etat_'.$horaire->jour" libelle="État" type="select" :options="['ouvert' => 'Ouvert', 'ferme' => 'Fermé']" :valeur="$horaire->heure_ouverture ? 'ouvert' : 'ferme'" /></div>
                        <div class="col-6 col-md-4"><x-champ :nom="'ouverture_'.$horaire->jour" libelle="Ouverture" type="time" :valeur="substr($horaire->heure_ouverture ?? '', 0, 5)" :required="false" /></div>
                        <div class="col-6 col-md-4"><x-champ :nom="'fermeture_'.$horaire->jour" libelle="Fermeture" type="time" :valeur="substr($horaire->heure_fermeture ?? '', 0, 5)" :required="false" /></div>
                    </div>
                </fieldset>
            @endforeach
            <button class="btn bouton-principal" type="submit">Enregistrer les horaires</button>
        </form>
    </div>
@endsection
