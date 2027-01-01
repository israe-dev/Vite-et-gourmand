// 1. Prix en direct. Il est seulement affiché : le serveur le recalcule à l'enregistrement.
const formulaire = document.querySelector('[data-prix]');

if (formulaire) {
    const zone = formulaire.querySelector('[data-zone-prix]');
    const champs = ['nombre_personnes', 'adresse_livraison', 'code_postal_livraison', 'ville_livraison']
        .map((nom) => formulaire.elements[nom]);
    let demande = null;

    function ecrire(texte) {
        const paragraphe = document.createElement('p');
        paragraphe.className = 'mb-0';
        paragraphe.textContent = texte;
        zone.replaceChildren(paragraphe);
    }

    async function afficherPrix() {
        // Une réponse lente ne doit pas remplacer une réponse plus récente.
        demande?.abort();

        if (!champs.every((champ) => champ.checkValidity())) {
            ecrire('Complétez le nombre de personnes et l\'adresse pour voir le prix.');
            return;
        }

        demande = new AbortController();
        const donnees = new FormData();
        donnees.append('_token', formulaire.elements._token.value);
        champs.forEach((champ) => donnees.append(champ.name, champ.value));
        ecrire('Calcul du prix en cours.');

        try {
            const reponse = await fetch(formulaire.dataset.prix, {
                method: 'POST',
                body: donnees,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: demande.signal,
            });
            if (!reponse.ok) {
                throw new Error('Réponse refusée');
            }
            zone.innerHTML = await reponse.text();
        } catch (erreur) {
            if (erreur.name !== 'AbortError') {
                ecrire('Le prix ne peut pas être affiché pour le moment. Il sera calculé à l\'étape suivante.');
            }
        }
    }

    champs.forEach((champ) => champ.addEventListener('change', afficherPrix));
    afficherPrix();
}

// 2. Évite le double clic. La vraie protection est sur le serveur.
const envois = document.querySelectorAll('[data-envoi-unique]');

envois.forEach((envoi) => envoi.addEventListener('submit', () => {
    envoi.querySelector('[type="submit"]').disabled = true;
}));

// Après un retour en arrière, le navigateur peut réafficher la page avec le bouton bloqué.
window.addEventListener('pageshow', () => envois.forEach((envoi) => {
    envoi.querySelector('[type="submit"]').disabled = false;
}));
