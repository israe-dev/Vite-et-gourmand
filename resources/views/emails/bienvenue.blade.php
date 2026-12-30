@extends('emails.gabarit')

@section('contenu')
    <p>Bonjour {{ $utilisateur->prenom }},</p>
    <p>Bienvenue chez Vite &amp; Gourmand. Votre compte est créé : vous pouvez vous connecter avec votre adresse e-mail.</p>
@endsection
