@extends('layouts.public')

@section('titre', 'Politique de confidentialité')

@section('contenu')
    <article class="container section texte">
        <h1>Politique de confidentialité</h1>
        <p>Dernière mise à jour : 2 janvier 2027.</p>

        <h2>1. Responsable des données</h2>
        <p>Vite &amp; Gourmand, {{ config('atelier.adresse') }}, {{ config('atelier.code_postal') }} {{ config('atelier.ville') }}.</p>

        <h2>2. Données utilisées et raisons</h2>
        <ul>
            <li><strong>Votre compte :</strong> nom, prénom, téléphone, adresse, e-mail et mot de passe haché. Ils servent à gérer votre compte et vos commandes (exécution du contrat).</li>
            <li><strong>Vos commandes et vos avis :</strong> menu, date, lieu de livraison, note et commentaire (exécution du contrat). Seuls votre prénom et votre avis sont publiés, après validation.</li>
            <li><strong>Vos messages de contact :</strong> titre, message et e-mail ; nom, prénom et téléphone si vous les donnez. Ils servent à vous répondre (intérêt légitime). Ils sont envoyés par e-mail et ne sont pas enregistrés dans la base du site.</li>
            <li><strong>La sécurité du site :</strong> adresse IP et navigateur, pour gérer votre session et bloquer les abus (intérêt légitime).</li>
        </ul>

        <h2>3. Durée de conservation</h2>
        <ul>
            <li>Compte et commandes : [À COMPLÉTER]</li>
            <li>Messages de contact : [À COMPLÉTER]</li>
            <li>Lien de mot de passe oublié : utilisable pendant 15 minutes.</li>
        </ul>

        <h2>4. Qui reçoit vos données</h2>
        <p>L'équipe de Vite &amp; Gourmand, et ses prestataires techniques : [À COMPLÉTER : hébergeur et service d'e-mails]. Vos données ne sont pas vendues.</p>
        <p>Pour calculer le prix de la livraison, <strong>l'adresse de livraison est envoyée à l'IGN</strong>, le service public français de la géographie (data.geopf.fr). Votre nom, votre e-mail et votre téléphone ne lui sont pas transmis. La distance trouvée est gardée une heure, sans l'adresse en clair.</p>

        <h2>5. Cookies</h2>
        <p>Le site utilise seulement des cookies nécessaires à la session et à la sécurité des formulaires. Il n'utilise ni publicité ni mesure d'audience.</p>

        <h2>6. Vos droits</h2>
        <p>Vous pouvez demander l'accès à vos données, leur correction, leur effacement, leur transfert ou la limitation de leur usage, et vous opposer à certains usages. La page « Mon profil » permet de corriger vos coordonnées. Pour le reste, utilisez la <a href="{{ route('contact') }}">page de contact</a> ou écrivez à {{ config('atelier.email') }}.</p>
        <p>Vous pouvez aussi adresser une réclamation à la CNIL (www.cnil.fr).</p>
    </article>
@endsection
