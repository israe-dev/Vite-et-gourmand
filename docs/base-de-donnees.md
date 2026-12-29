# Base de données

Ce document explique comment les données de Vite & Gourmand sont organisées, installées, contrôlées et mises en ligne. Pour une installation rapide, suivez le [README](../README.md).

## Vue d'ensemble

| Base | Rôle | Contenu |
|---|---|---|
| MariaDB / MySQL | **Source de référence** | Comptes, menus, commandes, paiements, avis |
| MongoDB | Copie de lecture pour les statistiques | Un document par commande, sans donnée personnelle |

Les deux bases s'appellent `vite_gourmand_ecf`.

**Pourquoi une base relationnelle ?** Une commande dépend d'un client, d'un menu et d'un paiement. Les clés étrangères et les transactions garantissent que ces liens restent cohérents.

**Pourquoi MongoDB en plus ?** L'administrateur doit comparer le nombre de commandes et le chiffre d'affaires par menu. Chaque document contient déjà le titre du menu et le montant : le calcul se fait sans jointure et sans solliciter les tables de commande.

En cas de différence entre les deux bases, **MySQL a raison**. MongoDB peut être reconstruite à partir de MySQL.

## Conception

- [MCD](mcd.svg) (source Mocodo : [mcd.mcd](mcd.mcd))
- [MLD](mld.md)
- MPD : [`01_schema.sql`](../database/sql/01_schema.sql)

![Modèle conceptuel de données](mcd.png)

### Les 22 tables

| Domaine | Tables |
|---|---|
| Comptes | `roles`, `utilisateurs` |
| Catalogue | `themes`, `regimes`, `menus`, `images_menu`, `plats`, `menu_plat`, `allergenes`, `allergene_plat` |
| Commandes | `commandes`, `historique_statuts`, `prets_materiel`, `paiements`, `avis` |
| Entreprise | `horaires` |
| Techniques (Laravel) | `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `failed_jobs` |

### Choix à connaître

| Règle | Traduction dans la base |
|---|---|
| Un changement de tarif ne modifie pas les anciennes commandes | Le prix unitaire et la remise sont copiés dans `commandes` |
| Le total ne peut pas être incohérent | `commandes.total` est calculé par la base : `prix_menu + prix_livraison` |
| Chaque changement de statut est daté | Une ligne dans `historique_statuts` |
| Le stock est un nombre de commandes restantes | `menus.stock_commandes` |
| Un seul avis par commande, noté de 1 à 5 | Clé unique et contrainte `CHECK` sur `avis` |
| Une annulation par un employé est justifiée | `motif_annulation` et `mode_contact_annulation` |
| Le matériel non rendu entraîne une pénalité de 600 € | `prets_materiel.montant_penalite` |
| Les horaires sont indépendants du reste | `horaires` n'a aucune clé étrangère |
| Aucune donnée de carte bancaire n'est conservée | `paiements` garde seulement la référence du prestataire |

Le calcul de la remise, des frais de livraison et des 10 jours ouvrés sera fait par l'application. La base conserve le résultat.

## Scripts

| Fichier | Rôle | Rejouable |
|---|---|---|
| `database/sql/01_schema.sql` | Crée la base et les tables | Oui, ne détruit rien et ne modifie pas une table existante |
| `database/sql/02_donnees.sql` | Ajoute les données de démonstration | Oui, sans doublon, **mais remet les lignes de démonstration à leur valeur d'origine** |
| `database/sql/03_utilisateur.sql` | Crée les deux comptes MySQL | Oui, ne change pas le mot de passe d'un compte existant |
| `database/sql/04_verifications.sql` | Contrôle tables, données et droits | Oui, lecture seule |
| `database/sql/00_reset_dev.sql` | **Efface toutes les tables** | Développement uniquement, jamais nécessaire pour installer |
| `database/nosql/01_collection.js` | Crée la collection, la validation et les index | Oui, ne supprime rien |
| `database/nosql/commandes_stats.json` | Contient les 12 documents initiaux | Selon l'outil, voir plus bas |
| `database/nosql/02_agregations.js` | Montre les calculs statistiques | Oui, lecture seule |

### Pourquoi pas de migrations ni de seeder ?

L'installation repose sur des scripts SQL lisibles et exécutables sans Laravel. Pour garder **une seule source de vérité** :

- les trois migrations fournies par Laravel (`users`, `cache`, `jobs`) ont été retirées. Leurs tables utiles sont dans `01_schema.sql` ;
- `DatabaseSeeder.php` est volontairement vide. Les données viennent de `02_donnees.sql` ;
- `php artisan db:seed` se termine donc sans erreur, **mais n'ajoute rien**.

Après la première installation, les évolutions du schéma passent par des migrations : voir [Faire évoluer le schéma](#faire-évoluer-le-schéma).

## Installer la base relationnelle

### Avec phpMyAdmin

1. Connectez-vous avec un compte administrateur local.
2. Onglet **Importer** : `01_schema.sql`, puis `02_donnees.sql`.
3. Ouvrez `03_utilisateur.sql` dans un éditeur et copiez son contenu dans l'onglet **SQL**. Remplacez-y :
   - les deux `A_REMPLACER_APP` par le mot de passe de `vg_app` ;
   - les deux `A_REMPLACER_MIGRATION` par celui de `vg_migration`.
4. Exécutez, puis reportez ces mots de passe dans `.env`.

N'enregistrez pas les vrais mots de passe dans `03_utilisateur.sql` : ce fichier est suivi par Git. Des mots de passe longs, composés de lettres et de chiffres, évitent les problèmes d'échappement.

### En ligne de commande

Depuis la racine du projet. Sous XAMPP, remplacez `mysql` par `C:\xampp\mysql\bin\mysql.exe`. Le mot de passe de `root` y est souvent vide : appuyez sur Entrée.

```bash
mysql -u root -p -h 127.0.0.1 -e "source database/sql/01_schema.sql"
mysql -u root -p -h 127.0.0.1 -e "source database/sql/02_donnees.sql"
mysql -u root -p -h 127.0.0.1
```

Dans la session ouverte par la dernière commande, collez le contenu de `03_utilisateur.sql` avec vos mots de passe, puis tapez `EXIT;`.

### Les deux comptes MySQL

| Compte | Droits | Usage |
|---|---|---|
| `vg_app` | `SELECT`, `INSERT`, `UPDATE`, `DELETE` | Fonctionnement du site |
| `vg_migration` | Les mêmes, plus `CREATE`, `ALTER`, `INDEX`, `REFERENCES` | Évolutions du schéma |

Aucun des deux ne peut supprimer une table. Si le site était compromis, l'attaquant n'aurait pas les droits de l'administrateur MySQL.

`.env` ne modifie pas MySQL. Pour changer un mot de passe, exécutez `ALTER USER` pour `'vg_app'@'localhost'` **et** `'vg_app'@'127.0.0.1'`, puis mettez à jour `.env`.

## Installer la base MongoDB

### Installer l'extension PHP MongoDB

L'extension est obligatoire, même si la base est hébergée sur Atlas.

**Windows (XAMPP)**

1. Relevez la version de PHP, l'architecture et la ligne *Thread Safety* :
   ```powershell
   php -i | findstr /C:"PHP Version" /C:"Architecture" /C:"Thread Safety" /C:"Loaded Configuration File"
   ```
2. Téléchargez l'archive correspondante depuis les [versions officielles](https://github.com/mongodb/mongo-php-driver/releases). Pour XAMPP avec PHP 8.2 : `8.2-ts-vs16-x86_64`.
3. Copiez la DLL dans le dossier `ext` de PHP, sous le nom `php_mongodb.dll`.
4. Ajoutez `extension=mongodb` dans le `php.ini` indiqué à l'étape 1.
5. Vérifiez avec `php --ri mongodb`.

Le terminal et Apache peuvent utiliser deux PHP différents. Avec Apache, activez aussi l'extension dans son `php.ini`, puis redémarrez-le.

**Linux et macOS**

```bash
pecl install mongodb
```

Ajoutez ensuite `extension=mongodb.so` dans `php.ini` si `pecl` ne l'a pas fait.

### Choisir un serveur

- **Local** : `MONGODB_URI="mongodb://127.0.0.1:27017"`
- **Atlas** : créez un cluster gratuit, un utilisateur de base de données avec le droit de lire et d'écrire dans `vite_gourmand_ecf`, puis autorisez votre adresse IP.

Dans l'URI Atlas, les caractères spéciaux du mot de passe doivent être encodés (`@` devient `%40`, `&` devient `%26`).

Chaque personne qui installe le projet utilise **son propre serveur MongoDB**. Les identifiants du cluster de développement ne sont pas fournis dans le dépôt.

### Importer les données

**Avec Compass**

1. Créez la base `vite_gourmand_ecf` et la collection `commandes_stats`.
2. Importez `commandes_stats.json` une seule fois.
3. Ouvrez le shell intégré et collez le contenu de `01_collection.js`.

Après l'étape 3, l'index unique empêche d'enregistrer deux fois la même commande.

**En ligne de commande**, avec [mongosh](https://www.mongodb.com/docs/mongodb-shell/) et les [MongoDB Database Tools](https://www.mongodb.com/docs/database-tools/) :

```bash
mongosh "mongodb://127.0.0.1:27017" --file database/nosql/01_collection.js
mongoimport --uri "mongodb://127.0.0.1:27017" --db vite_gourmand_ecf --collection commandes_stats --file database/nosql/commandes_stats.json --jsonArray --mode upsert --upsertFields commande_id
```

`--mode upsert` met à jour les documents existants : la commande peut être relancée sans créer de doublon.

### Structure d'un document

| Champ | Type | Origine dans MySQL |
|---|---|---|
| `commande_id` | entier, unique | `commandes.id` |
| `reference` | texte | `commandes.reference` |
| `menu_id` | entier | `commandes.menu_id` |
| `menu_titre` | texte | `menus.titre` |
| `date_commande` | date UTC | `commandes.created_at` |
| `nombre_personnes` | entier | `commandes.nombre_personnes` |
| `ca_menu` | décimal | `commandes.prix_menu` (après remise, hors livraison) |
| `statut` | texte | `commandes.statut` |

Le chiffre d'affaires exclut les frais de livraison et les commandes annulées.

## Vérifier l'installation

### Contrôle SQL

Importez `04_verifications.sql` dans phpMyAdmin avec le compte administrateur, ou lancez :

```bash
mysql -u root -p -h 127.0.0.1 -t -e "source database/sql/04_verifications.sql"
```

Résultat attendu juste après l'installation : **73 `OK`, aucun `ECART`**. Des écarts sur les nombres de lignes sont normaux dès que des commandes ou des comptes ont été créés.

| Table | Lignes | Table | Lignes |
|---|---|---|---|
| `roles` | 3 | `menu_plat` | 23 |
| `utilisateurs` | 6 | `allergenes` | 14 |
| `themes` | 4 | `allergene_plat` | 36 |
| `regimes` | 4 | `horaires` | 7 |
| `menus` | 7 | `commandes` | 12 |
| `images_menu` | 9 | `historique_statuts` | 50 |
| `plats` | 16 | `prets_materiel` | 2 |
| `paiements` | 12 | `avis` | 4 |

### Contrôle depuis Laravel

```bash
php artisan config:clear
php artisan tinker --execute="echo DB::table('utilisateurs')->count();"
php artisan tinker --execute="echo DB::connection('mongodb')->getCollection('commandes_stats')->countDocuments();"
php artisan migrate:status --database=mysql_migration
```

Résultats attendus : `6`, `12`, puis `Migration table not found`. Ce dernier message est normal tant qu'aucune migration n'a été lancée : il prouve que `vg_migration` se connecte.

### Comparer MySQL et MongoDB

```bash
mongosh "mongodb://127.0.0.1:27017" --file database/nosql/02_agregations.js
```

Du 1er octobre au 31 décembre 2026, les deux bases doivent donner **10 commandes** non annulées et **3 194,40 €** :

| Menu | Commandes | Chiffre d'affaires |
|---|---|---|
| Menu Réception Prestige | 2 | 1 912,50 € |
| Menu Noël en Famille | 2 | 508,80 € |
| Menu Terroir Bordelais | 2 | 312,00 € |
| Menu Jardin de Saison | 2 | 193,20 € |
| Menu Brasserie (ancienne carte) | 1 | 153,90 € |
| Menu Noël Végétal | 1 | 114,00 € |

## Faire évoluer le schéma

Ne modifiez pas une table à la main. Créez une migration et lancez-la avec le compte prévu :

```bash
php artisan make:migration ajoute_colonne_exemple
php artisan migrate --database=mysql_migration
```

- Sauvegardez la base avant.
- La table `migrations` est créée au premier lancement.
- `01_schema.sql` reste la version initiale. Une nouvelle installation importe donc les scripts SQL, **puis** lance les migrations.
- `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback` et `db:wipe` sont bloquées dans `AppServiceProvider`. Pour corriger une migration, créez-en une nouvelle.

## Sauvegarder et restaurer

Sous XAMPP, `mysqldump` se trouve aussi dans `mysql\bin`.

```bash
mysqldump -u root -p -h 127.0.0.1 --single-transaction --databases vite_gourmand_ecf --result-file=sauvegarde.sql
```

La restauration **remplace les tables actuelles** par celles de la sauvegarde :

```bash
mysql -u root -p -h 127.0.0.1 -e "source sauvegarde.sql"
```

Une sauvegarde peut contenir des données personnelles : ne l'ajoutez jamais à Git et gardez-la dans un endroit protégé.

## Mise en ligne

L'hébergement sera configuré dans un prochain lot. Voici les règles à respecter pour la base.

### Première mise en ligne

1. Créez la base. Si l'hébergeur impose son nom, adaptez les lignes `CREATE DATABASE` et `USE` dans une copie des scripts, ainsi que `DB_DATABASE`.
2. Importez `01_schema.sql`.
3. Importez `02_donnees.sql` **une seule fois**, si le site doit contenir la démonstration.
4. Créez les comptes avec de nouveaux mots de passe. Les scripts les autorisent depuis `localhost` et `127.0.0.1`. Si MySQL est sur une autre machine ou dans un conteneur, remplacez cette adresse par celle de l'application.
5. **Changez les mots de passe des comptes de démonstration** : ceux du README sont publics.
6. Préparez MongoDB avec un utilisateur dédié à la production.
7. Lancez les migrations éventuelles, puis les contrôles.

### Configuration

```dotenv
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE_COOKIE=true
```

- Saisissez les secrets dans l'interface de l'hébergeur, pas dans le dépôt.
- Ne laissez pas `DB_MIGRATION_PASSWORD` dans la configuration permanente du site.
- Limitez l'accès réseau à MySQL et à MongoDB au serveur de l'application.
- Faites pointer le serveur web vers `public`.
- Servez le site en HTTPS.

### À chaque nouvelle version

1. Sauvegardez la base.
2. Déployez le code.
3. Lancez `php artisan migrate --database=mysql_migration --force`, s'il y a une nouvelle migration.
4. Contrôlez le site.

**Ne relancez jamais `02_donnees.sql` sur un site en service.** Il remettrait les commandes de démonstration à leur état d'origine et rétablirait les mots de passe publics.

## Dépannage

| Symptôme | Cause probable | Solution |
|---|---|---|
| `Access denied for user 'vg_app'` | Mot de passe différent entre MySQL et `.env`, ou compte absent du serveur démarré | Contrôlez `SELECT @@datadir;` en root, puis alignez les mots de passe avec `ALTER USER` |
| `CREATE command denied to user 'vg_app'` | `php artisan migrate` lancé sans la bonne connexion | Ajoutez `--database=mysql_migration` |
| `Table ... doesn't exist` | `01_schema.sql` non importé, ou mauvaise valeur de `DB_DATABASE` | Importez le script ou corrigez `.env` |
| `db:seed` réussit mais les tables sont vides | Le seeder est volontairement vide | Importez `02_donnees.sql` |
| Accents mal affichés | Mauvais encodage à l'import | Choisissez `utf-8` dans phpMyAdmin |
| `Class "MongoDB\Driver\Manager" not found` | Extension absente du PHP utilisé | Vérifiez `php --ini`, ou le `php.ini` d'Apache |
| `bad auth` | Identifiants MongoDB incorrects ou mal encodés | Corrigez `MONGODB_URI` |
| Connexion à `127.0.0.1:27017` au lieu d'Atlas | `MONGODB_URI` absente ou non enregistrée | Complétez `.env`, puis `php artisan config:clear` |
