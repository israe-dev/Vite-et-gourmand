// Bouton « Menu » du site public, sur téléphone et tablette. Même principe que equipe.js.
// Sans ce fichier, le bouton reste caché et le menu reste ouvert. Sur grand écran, app.css montre toujours le menu.
const boutonMenu = document.querySelector('.entete-menu');
const menuSite = document.querySelector('#menu-site');

function ouvrirMenu(ouvert) {
    boutonMenu.setAttribute('aria-expanded', String(ouvert));
    menuSite.classList.toggle('entete-liens-fermes', !ouvert);
}

boutonMenu.addEventListener('click', () => ouvrirMenu(boutonMenu.getAttribute('aria-expanded') === 'false'));

document.addEventListener('keydown', (evenement) => {
    // Sur grand écran, le bouton n'est pas affiché : il n'y a rien à fermer.
    const affiche = boutonMenu.getClientRects().length > 0;
    if (evenement.key === 'Escape' && affiche && boutonMenu.getAttribute('aria-expanded') === 'true') {
        ouvrirMenu(false);
        boutonMenu.focus();
    }
});

ouvrirMenu(false);
boutonMenu.hidden = false;
