@extends('emails.gabarit')

@section('contenu')
    <p>Nouveau message envoyé depuis le formulaire de contact.</p>
    <p><strong>De :</strong> {{ $email }}<br><strong>Titre :</strong> {{ $titre }}</p>
    <p style="white-space:pre-line;">{{ $description }}</p>
@endsection
