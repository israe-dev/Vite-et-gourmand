// Carrousels de l'accueil et de la fiche d'un menu : flèches, traits, pause et défilement automatique.
// Le glissement est fait par le CSS (scroll-snap) : sans ce fichier, les photos restent accessibles.
const DUREE_PHOTO = 6000;
const moinsDAnimations = window.matchMedia('(prefers-reduced-motion: reduce)');

// Un clic donne aussi le focus au bouton. Seule une arrivée avec Tab doit arrêter le défilement.
let arriveeAvecTab = false;
document.addEventListener('keydown', (evenement) => {
    arriveeAvecTab = evenement.key === 'Tab';
}, true);
document.addEventListener('pointerdown', () => {
    arriveeAvecTab = false;
}, true);

document.querySelectorAll('[data-carrousel]').forEach((carrousel) => {
    const cadre = carrousel.querySelector('.carrousel-cadre');
    const piste = carrousel.querySelector('.carrousel-piste');
    const position = carrousel.querySelector('.carrousel-position');
    const pause = carrousel.querySelector('.carrousel-pause');
    const traits = carrousel.querySelectorAll('.carrousel-trait');
    const total = piste.children.length;
    let numero = 0;
    let actif = false;
    let survol = false;
    let minuteur;

    // 1. Défilement automatique.
    function planifier() {
        clearTimeout(minuteur);
        if (actif && !survol && !document.hidden) {
            minuteur = setTimeout(() => {
                allerA(numero + 1);
                planifier();
            }, DUREE_PHOTO);
        }
    }

    function activer(valeur) {
        actif = valeur;
        // Le numéro de la photo est lu à voix haute seulement si la personne change elle-même de photo.
        position.setAttribute('aria-live', actif ? 'off' : 'polite');
        pause.querySelector('[data-si="actif"]').hidden = !actif;
        pause.querySelector('[data-si="arrete"]').hidden = actif;
        pause.title = actif ? 'Mettre en pause' : 'Reprendre';
        pause.setAttribute('aria-label', pause.title);
        planifier();
    }

    // 2. Changement de photo.
    // Vrai pendant un déplacement fait par ce script : il ne faut pas le prendre pour un geste de la personne.
    let parLeScript = false;
    let fin;

    function attendreLaFin() {
        clearTimeout(fin);
        fin = setTimeout(() => {
            parLeScript = false;
            const visible = Math.round(piste.scrollLeft / piste.clientWidth);
            if (visible !== numero) {
                activer(false);
                numero = visible;
                ecrire();
            }
        }, 150);
    }

    function ecrire() {
        const texte = `Photo ${numero + 1} sur ${total}`;
        // Réécrire le même texte le ferait lire deux fois.
        if (position.textContent !== texte) {
            position.textContent = texte;
        }
        traits.forEach((trait, rang) => {
            if (rang === numero) {
                trait.setAttribute('aria-current', 'true');
            } else {
                trait.removeAttribute('aria-current');
            }
        });
    }

    function placer(comportement) {
        parLeScript = true;
        // scrollTo déplace seulement la piste, jamais la page.
        piste.scrollTo({ left: numero * piste.clientWidth, behavior: comportement });
        attendreLaFin();
    }

    function allerA(cible) {
        const suivante = (cible + total) % total;
        // Glissement vers la photo voisine. Sinon (dernière vers première, trait éloigné), passage direct sans revoir les autres.
        const voisine = suivante === cible && Math.abs(cible - numero) <= 1;
        numero = suivante;
        placer(voisine && !moinsDAnimations.matches ? 'smooth' : 'instant');
        ecrire();
    }

    // 3. Actions de la personne.
    cadre.addEventListener('click', (evenement) => {
        const bouton = evenement.target.closest('[data-pas], [data-photo]');
        if (bouton) {
            activer(false);
            allerA(bouton.dataset.pas ? numero + Number(bouton.dataset.pas) : Number(bouton.dataset.photo));
        }
    });

    pause.addEventListener('click', () => activer(!actif));

    carrousel.addEventListener('focusin', () => {
        if (arriveeAvecTab) {
            activer(false);
        }
    });

    piste.addEventListener('scroll', () => {
        if (!parLeScript && actif) {
            activer(false);
        }
        attendreLaFin();
    });

    // La souris sur la photo met en attente, sauf sur le bouton pause : « Reprendre » agit tout de suite.
    cadre.addEventListener('pointerover', (evenement) => {
        const surPause = evenement.target.closest('.carrousel-pause') !== null;
        const avant = survol;
        survol = evenement.pointerType === 'mouse' && !surPause;
        // Passer d'un élément à l'autre dans la photo ne relance pas les six secondes.
        if (survol !== avant) {
            planifier();
        }
    });
    cadre.addEventListener('pointerleave', () => {
        survol = false;
        planifier();
    });

    document.addEventListener('visibilitychange', planifier);
    moinsDAnimations.addEventListener('change', () => {
        if (moinsDAnimations.matches) {
            activer(false);
        }
    });

    // Si la largeur change, la même photo reste en place.
    new ResizeObserver(() => placer('instant')).observe(piste);

    // Les autres photos sont chargées après la page : elles sont prêtes quand leur tour arrive.
    window.addEventListener('load', () => piste.querySelectorAll('img').forEach((photo) => {
        photo.loading = 'eager';
    }));

    carrousel.querySelectorAll('.carrousel-fleche, .carrousel-bas').forEach((element) => {
        element.hidden = false;
    });
    // Les boutons sont là : le CSS peut retirer la barre de défilement.
    carrousel.classList.add('carrousel-pret');
    activer(!moinsDAnimations.matches);
});
