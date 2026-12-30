@extends('emails.gabarit')

@section('contenu')
    <p>Bonjour,</p>
    <p>Vous avez demandé un nouveau mot de passe. Ce lien est valable 15 minutes et ne sert qu'une fois :</p>
    <p><a href="{{ $lien }}" style="display:inline-block;padding:12px 20px;background-color:#BF4F2B;color:#FFFFFF;">Choisir un nouveau mot de passe</a></p>
    <p>Si vous n'avez rien demandé, ignorez ce message : votre mot de passe ne change pas.</p>
@endsection
