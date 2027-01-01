@extends('layouts.public')

@section('titre', 'Conditions générales de vente')

@section('contenu')
    <article class="container section texte">
        <h1>Conditions générales de vente</h1>

        <h2>1. Objet</h2>
        <p>Ces conditions s'appliquent à toutes les commandes de menus passées sur ce site auprès de Vite &amp; Gourmand.</p>

        <h2>2. Commande</h2>
        <p>Il faut un compte pour commander. Chaque menu indique un nombre minimum de personnes, un délai de commande et des conditions particulières.</p>
        <p>Tant que la commande n'est pas acceptée par notre équipe, vous pouvez la modifier, sauf le choix du menu, ou l'annuler.</p>

        <h2>3. Prix</h2>
        <p>Le prix du menu est le prix par personne multiplié par le nombre de personnes. Une remise de 10 % s'applique sur le menu dès que ce nombre dépasse le minimum d'au moins 5 personnes.</p>

        <h2>4. Livraison</h2>
        <p>La livraison coûte 5,00 € à Bordeaux. Ailleurs, elle coûte 5,00 € plus 0,59 € par kilomètre, par la route, depuis notre atelier.</p>

        <h2>5. Paiement</h2>
        <p>Moyens et délais de paiement : [À COMPLÉTER]</p>

        <section class="conditions" aria-labelledby="titre-materiel">
            <h2 id="titre-materiel">6. Matériel prêté</h2>
            <p class="mb-0">Le matériel prêté doit être rendu sous 10 jours ouvrés. <strong>Sinon, des frais de 600,00 € sont dus.</strong> Pour organiser le retour, contactez-nous.</p>
        </section>

        <h2>7. Droit de rétractation</h2>
        <p>[À COMPLÉTER : texte à faire valider, car des règles particulières existent pour les repas et les produits périssables]</p>

        <h2>8. Réclamation et médiation</h2>
        <p>Pour une réclamation, utilisez la <a href="{{ route('contact') }}">page de contact</a>.</p>
        <p>Médiateur de la consommation : [À COMPLÉTER]</p>
    </article>
@endsection
