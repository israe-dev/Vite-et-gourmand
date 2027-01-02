// Bouton « Menu » des espaces de l'équipe, sur téléphone et tablette.
// Sans ce fichier, le bouton reste caché et le menu reste ouvert. Sur grand écran, equipe.css montre toujours le menu.
const bouton = document.querySelector('.cadre-bouton');
const menu = document.querySelector('#cadre-menu');

function ouvrir(ouvert) {
    bouton.setAttribute('aria-expanded', String(ouvert));
    menu.classList.toggle('cadre-menu-ferme', !ouvert);
}

bouton.addEventListener('click', () => ouvrir(bouton.getAttribute('aria-expanded') === 'false'));

document.addEventListener('keydown', (evenement) => {
    // Sur grand écran, le bouton n'est pas affiché : il n'y a rien à fermer.
    const affiche = bouton.getClientRects().length > 0;
    if (evenement.key === 'Escape' && affiche && bouton.getAttribute('aria-expanded') === 'true') {
        ouvrir(false);
        bouton.focus();
    }
});

ouvrir(false);
bouton.hidden = false;
