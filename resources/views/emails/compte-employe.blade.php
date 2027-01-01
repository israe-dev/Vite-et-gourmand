@extends('emails.gabarit')

@section('contenu')
    <p>Bonjour,</p>
    <p>Un compte employé a été créé pour vous. Votre identifiant est <strong>{{ $identifiant }}</strong>.</p>
    <p>Pour votre sécurité, le mot de passe n'est pas écrit dans ce message : demandez-le à l'administrateur.</p>
@endsection
