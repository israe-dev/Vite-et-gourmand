// Vite & Gourmand - 01_collection.js (mongosh)
// Cree la collection, sa validation et ses index. Rejouable, ne supprime rien.
// Lancement : mongosh "mongodb://127.0.0.1:27017" --file database/nosql/01_collection.js
const base = db.getSiblingDB('vite_gourmand_ecf');

const validation = {
  $jsonSchema: {
    bsonType: 'object',
    required: ['commande_id', 'reference', 'menu_id', 'menu_titre', 'date_commande',
               'nombre_personnes', 'ca_menu', 'statut'],
    properties: {
      commande_id:      { bsonType: ['int', 'long'], description: 'Identifiant MySQL de la commande' },
      reference:        { bsonType: 'string' },
      menu_id:          { bsonType: ['int', 'long'] },
      menu_titre:       { bsonType: 'string', description: 'Copie du titre, evite une jointure' },
      date_commande:    { bsonType: 'date' },
      nombre_personnes: { bsonType: ['int', 'long'], minimum: 1 },
      ca_menu:          { bsonType: 'decimal', description: 'Apres remise, hors livraison' },
      statut: { enum: ['en_attente', 'acceptee', 'en_preparation', 'en_cours_livraison',
                       'livree', 'attente_retour_materiel', 'terminee', 'annulee'] }
    }
  }
};

if (!base.getCollectionNames().includes('commandes_stats')) {
  base.createCollection('commandes_stats', { validator: validation });
} else {
  base.runCommand({ collMod: 'commandes_stats', validator: validation });
}

// Unicite : une commande = un document (empeche les doublons si on rejoue).
base.commandes_stats.createIndex({ commande_id: 1 }, { unique: true, name: 'uq_commande_id' });
// Filtre par menu puis par periode.
base.commandes_stats.createIndex({ menu_id: 1, date_commande: 1 }, { name: 'idx_menu_date' });
// Filtre par periode seule.
base.commandes_stats.createIndex({ date_commande: 1 }, { name: 'idx_date' });

print('Index : ' + base.commandes_stats.getIndexes().map(i => i.name).join(', '));
