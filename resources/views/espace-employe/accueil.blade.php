@extends('layouts.public')

@section('titre', 'Espace employé')

@section('contenu')
    <section class="container section">
        <h1>Espace employé</h1>
        <p>Connecté avec le rôle : {{ auth()->user()->role->libelle }}.</p>
    </section>
@endsection
