// Statistiques : filtre sans recharger la page et dessine les graphiques à partir du tableau.
// Sans ce fichier, le formulaire et le tableau fonctionnent normalement.
const formulaire = document.querySelector('[data-statistiques]');
const tableau = document.querySelector('#tableau-statistiques');
const graphiques = document.querySelector('#graphiques');
const annonce = document.querySelector('#annonce-statistiques');
const dessins = [];
let demande = null;

// 1. Graphiques. Les couleurs viennent de la charte, dans app.css.
const charte = getComputedStyle(document.documentElement);
const couleur = (nom) => charte.getPropertyValue(nom).trim();
const euros = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' });
const ecrire = { nombre: (valeur) => `${valeur} commande(s)`, ca: (valeur) => euros.format(valeur) };

// Coupe un titre long en plusieurs lignes, sinon il est tronqué sur téléphone.
function enLignes(titre) {
    return titre.split(' ').reduce((lignes, mot) => {
        const derniere = lignes.at(-1);
        return derniere && `${derniere} ${mot}`.length <= 16
            ? [...lignes.slice(0, -1), `${derniere} ${mot}`]
            : [...lignes, mot];
    }, []);
}

function dessiner() {
    const lignes = [...tableau.querySelectorAll('[data-menu]')];

    dessins.splice(0).forEach((dessin) => dessin.destroy());
    graphiques.hidden = lignes.length === 0 || typeof Chart === 'undefined';
    if (graphiques.hidden) {
        return;
    }

    graphiques.querySelectorAll('[data-graphique]').forEach((zone) => {
        const mesure = zone.dataset.graphique;

        dessins.push(new Chart(zone, {
            type: 'bar',
            data: {
                labels: lignes.map((ligne) => enLignes(ligne.dataset.menu)),
                datasets: [{
                    data: lignes.map((ligne) => Number(ligne.dataset[mesure])),
                    backgroundColor: couleur('--vg-vert'),
                    borderRadius: 4,
                    maxBarThickness: 24,
                }],
            },
            options: {
                // Barres couchées : les titres longs des menus restent lisibles.
                indexAxis: 'y',
                maintainAspectRatio: false,
                animation: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { title: ([point]) => lignes[point.dataIndex].dataset.menu, label: (point) => ecrire[mesure](point.parsed.x) } },
                },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0, maxTicksLimit: 5, color: couleur('--vg-brun') } },
                    y: { grid: { display: false }, ticks: { color: couleur('--vg-brun') } },
                },
            },
        }));
    });
}

// 2. Filtres, comme sur la page des menus.
async function filtrer() {
    // Une réponse lente ne doit pas remplacer une réponse plus récente.
    demande?.abort();
    demande = new AbortController();

    const remplis = [...new FormData(formulaire)].filter(([, valeur]) => valeur !== '');
    const parametres = new URLSearchParams(remplis);

    try {
        const reponse = await fetch(`${formulaire.dataset.statistiques}?${parametres}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: demande.signal,
        });
        if (!reponse.ok) {
            throw new Error('Réponse refusée');
        }

        tableau.innerHTML = await reponse.text();
        annonce.textContent = tableau.querySelector('[data-annonce]').dataset.annonce;
        dessiner();
        history.replaceState(null, '', remplis.length ? `${formulaire.action}?${parametres}` : formulaire.action);
    } catch (erreur) {
        // Le serveur affiche alors la page complète, avec l'erreur sous le champ.
        if (erreur.name !== 'AbortError') {
            formulaire.submit();
        }
    }
}

// Une date attend le bouton « Filtrer » : au clavier, l'année 2026 passe d'abord par 0002, puis 0020 et 0202.
formulaire.addEventListener('change', (evenement) => {
    if (evenement.target.type !== 'date' && formulaire.reportValidity()) {
        filtrer();
    }
});

formulaire.addEventListener('submit', (evenement) => {
    evenement.preventDefault();
    filtrer();
});

if (typeof Chart !== 'undefined') {
    Chart.defaults.font.family = couleur('--vg-texte');
    Chart.defaults.font.size = 13;
}
dessiner();
