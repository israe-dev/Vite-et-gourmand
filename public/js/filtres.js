// Met à jour la liste des menus sans recharger la page.
// Sans ce fichier, ou en cas d'erreur, le formulaire est envoyé normalement.
const formulaire = document.querySelector('[data-filtres]');

if (formulaire) {
    const liste = document.querySelector('#liste-menus');
    const annonce = document.querySelector('#annonce-menus');
    let demande = null;

    async function filtrer() {
        // Une réponse lente ne doit pas remplacer une réponse plus récente.
        demande?.abort();
        demande = new AbortController();

        const remplis = [...new FormData(formulaire)].filter(([, valeur]) => valeur !== '');
        const parametres = new URLSearchParams(remplis);

        try {
            const reponse = await fetch(`${formulaire.dataset.filtres}?${parametres}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: demande.signal,
            });
            if (!reponse.ok) {
                throw new Error('Réponse refusée');
            }

            liste.innerHTML = await reponse.text();
            annonce.textContent = liste.querySelector('[data-annonce]').dataset.annonce;
            // L'adresse garde les filtres : on peut la partager ou revenir en arrière.
            history.replaceState(null, '', remplis.length ? `${formulaire.action}?${parametres}` : formulaire.action);
        } catch (erreur) {
            if (erreur.name !== 'AbortError') {
                formulaire.submit();
            }
        }
    }

    formulaire.addEventListener('change', () => {
        if (formulaire.reportValidity()) {
            filtrer();
        }
    });

    formulaire.addEventListener('submit', (evenement) => {
        evenement.preventDefault();
        filtrer();
    });
}
