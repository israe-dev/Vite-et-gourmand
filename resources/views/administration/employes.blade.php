@extends('layouts.equipe')

@section('titre', 'Employés')

@section('page')
    <h1>Employés</h1>
    <p>Un compte désactivé ne peut plus se connecter. S'il est déjà connecté, il perd l'accès à la page suivante.</p>
    <p><a class="btn bouton-principal" href="{{ route('admin.employes.creer') }}">Créer un compte employé</a></p>

    <ul class="lignes list-unstyled">
        @forelse ($employes as $employe)
            <li>
                <div>
                    <h2 class="h5 coupure">{{ $employe->nomAffiche() }}</h2>
                    <p class="coupure">{{ $employe->email }}</p>
                </div>
                <p>État : <strong>{{ $employe->actif ? 'actif' : 'désactivé' }}</strong></p>
                <div class="actions">
                    @if ($employe->actif)
                        <x-confirmation :action="route('admin.employes.desactiver', $employe->id)" titre="Désactiver" :precision="$employe->email" bouton="Confirmer la désactivation">
                            <p>Cette personne perdra l'accès à l'espace employé. Vous pourrez réactiver le compte.</p>
                        </x-confirmation>
                    @else
                        <form method="post" action="{{ route('admin.employes.reactiver', $employe->id) }}">
                            @csrf
                            <button class="btn bouton-vert" type="submit">Réactiver<span class="visually-hidden"> : {{ $employe->email }}</span></button>
                        </form>
                    @endif
                </div>
            </li>
        @empty
            <li>Aucun employé.</li>
        @endforelse
    </ul>
@endsection
