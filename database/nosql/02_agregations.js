// Vite & Gourmand - 02_agregations.js (mongosh), lecture seule.
// Nombre de commandes et chiffre d'affaires par menu, sur une periode.
const base = db.getSiblingDB('vite_gourmand_ecf');

function statistiques(debut, fin, menuId = null) {
  const filtre = {
    date_commande: { $gte: debut, $lt: fin },
    statut: { $ne: 'annulee' }
  };
  if (menuId !== null) { filtre.menu_id = menuId; }

  return base.commandes_stats.aggregate([
    { $match: filtre },
    { $sort: { date_commande: 1 } },          // pour que $last garde le titre le plus recent
    { $group: {
        _id: '$menu_id',
        menu: { $last: '$menu_titre' },
        nb_commandes: { $sum: 1 },
        chiffre_affaires: { $sum: '$ca_menu' } } },
    { $sort: { chiffre_affaires: -1 } }
  ]).toArray();
}

// Heure de Paris : +02:00 en ete, +01:00 en hiver.
const debut = new Date('2026-10-01T00:00:00+02:00');
const fin = new Date('2027-01-01T00:00:00+01:00');

print('--- Tous les menus, du 1er octobre au 31 decembre 2026');
printjson(statistiques(debut, fin));
print('--- Menu 4 uniquement');
printjson(statistiques(debut, fin, 4));
