@extends('emails.gabarit')

@section('contenu')
    <p>Nouveau message envoyé depuis le formulaire de contact.</p>
    <p>
        <strong>De :</strong> {{ $email }}<br>
        @if ($nom)
            <strong>Nom :</strong> {{ $nom }}<br>
        @endif
        @if ($prenom)
            <strong>Prénom :</strong> {{ $prenom }}<br>
        @endif
        @if ($telephone)
            <strong>Téléphone :</strong> {{ $telephone }}<br>
        @endif
        <strong>Titre :</strong> {{ $titre }}
    </p>
    <p style="white-space:pre-line;">{{ $description }}</p>
@endsection
