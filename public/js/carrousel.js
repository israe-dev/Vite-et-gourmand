// Boutons « Précédente » et « Suivante » du carrousel de l'accueil.
// Le défilement lui-même est fait par le CSS (scroll-snap) : sans ce fichier, les photos restent accessibles.
const carrousel = document.querySelector('[data-carrousel]');

if (carrousel) {
    const piste = carrousel.querySelector('.carrousel-piste');
    const commandes = carrousel.querySelector('.carrousel-commandes');
    const position = carrousel.querySelector('.carrousel-position');
    const total = piste.children.length;
    let numero = 0;

    function annoncer() {
        const texte = `Photo ${numero + 1} sur ${total}`;
        // Réécrire le même texte le ferait lire deux fois.
        if (position.textContent !== texte) {
            position.textContent = texte;
        }
    }

    commandes.addEventListener('click', (evenement) => {
        const bouton = evenement.target.closest('[data-pas]');
        if (!bouton) {
            return;
        }
        // Le modulo relie la dernière photo à la première.
        numero = (numero + Number(bouton.dataset.pas) + total) % total;
        piste.scrollTo({ left: numero * piste.clientWidth });
        annoncer();
    });

    // Garde le bon numéro si la personne fait défiler au doigt ou avec les flèches.
    let attente;
    piste.addEventListener('scroll', () => {
        clearTimeout(attente);
        attente = setTimeout(() => {
            numero = Math.round(piste.scrollLeft / piste.clientWidth);
            annoncer();
        }, 150);
    });

    commandes.hidden = false;
    annoncer();
}
