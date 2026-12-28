# Vite & Gourmand

Application web de commande de menus traiteur pour **Vite & Gourmand**, entreprise localisé à Bordaux tenue par Julie et José.

## Technologies

| Rôle | Technologie |
|---|---|
| Back-end | PHP 8.2 ou plus, Laravel 12 |
| Base relationnelle | MariaDB 10.4+ ou MySQL 8.0.16+ |
| Base NoSQL | MongoDB (local ou Atlas), paquet `mongodb/laravel-mongodb` 5 |
| Front-end | Blade, JavaScript |

## Prérequis

- PHP 8.2 ou plus, avec `pdo_mysql`, `mbstring`, `openssl` et **`mongodb` 2.5 ou plus**
- Composer 2
- MariaDB ou MySQL (par exemple celui de XAMPP)
- MongoDB en local, ou un cluster MongoDB Atlas gratuit
- MongoDB Compass, pour importer les statistiques sans ligne de commande

Vérifier l'extension MongoDB :

```bash
php --ri mongodb
```

Si elle est absente, voir [Installer l'extension PHP MongoDB](docs/base-de-donnees.md#installer-lextension-php-mongodb). Sans elle, `composer install` échoue.

## Installation

Sous Windows PowerShell, lancez les commandes une par une.

### 1. Récupérer le projet

```bash
git clone URL_DU_DEPOT vite-et-gourmand
cd vite-et-gourmand
composer install
```

### 2. Créer le fichier de configuration

```bash
# Linux, macOS
cp .env.example .env
```

```powershell
# Windows
Copy-Item .env.example .env
```

```bash
php artisan key:generate
```

### 3. Créer la base relationnelle

Dans phpMyAdmin, avec un compte administrateur local, exécutez dans cet ordre :

1. **Importer** `database/sql/01_schema.sql` : crée la base `vite_gourmand_ecf` et ses 22 tables.
2. **Importer** `database/sql/02_donnees.sql` : ajoute les données de démonstration.
3. Copier le contenu de `database/sql/03_utilisateur.sql` dans l'onglet **SQL**, y remplacer les 4 textes `A_REMPLACER_...` par deux mots de passe de votre choix, puis exécuter.

Les mêmes étapes en ligne de commande sont dans la [documentation de la base](docs/base-de-donnees.md#installer-la-base-relationnelle).

> **N'utilisez pas `php artisan migrate --seed` ni `composer setup`.** Le schéma et les données viennent des scripts SQL. Le compte `vg_app` n'a volontairement pas le droit de créer des tables.

### 4. Créer la base NoSQL

Dans MongoDB Compass, connectez-vous à votre serveur, puis :

1. créez la base `vite_gourmand_ecf` avec la collection `commandes_stats` ;
2. importez `database/nosql/commandes_stats.json` (12 documents) ;
3. ouvrez le shell intégré et collez-y le contenu de `database/nosql/01_collection.js` pour ajouter la validation et les index.

### 5. Compléter `.env`

```dotenv
DB_PASSWORD="mot de passe choisi pour vg_app"
DB_MIGRATION_PASSWORD="mot de passe choisi pour vg_migration"

# MongoDB local
MONGODB_URI="mongodb://127.0.0.1:27017"
# ou Atlas : MONGODB_URI="mongodb+srv://UTILISATEUR:MOT_DE_PASSE@CLUSTER.mongodb.net/"
MONGODB_DATABASE=vite_gourmand_ecf
```

Le fichier `.env` ne doit jamais être ajouté à Git.

### 6. Vérifier

```bash
php artisan config:clear
php artisan tinker --execute="echo DB::table('utilisateurs')->count();"
php artisan tinker --execute="echo DB::connection('mongodb')->getCollection('commandes_stats')->countDocuments();"
```

Résultats attendus : `6`, puis `12`.

Contrôle complet : importez `database/sql/04_verifications.sql` dans phpMyAdmin. Ce script ne modifie rien et doit afficher **73 `OK` et aucun `ECART`**.

### 7. Lancer l'application

```bash
php artisan serve
```

Ouvrez <http://localhost:8000>.

## Comptes de démonstration

Ces comptes sont fictifs et réservés à une installation **locale**. Ils serviront dès que la connexion sera développée.

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `jose.admin@example.com` | `Admin-Demo2026!` |
| Employé | `karim.employe@example.com` | `Employe-Demo2026!` |
| Client | `camille.client@example.com` | `Client-Demo2026!` |

Sur un site en ligne, ces mots de passe doivent être changés : ils sont publics.

## Problèmes fréquents

| Message | Solution |
|---|---|
| `Access denied for user 'vg_app'` | `DB_PASSWORD` doit être le mot de passe choisi à l'étape 3. Avec deux XAMPP, vérifiez aussi lequel est démarré. |
| `CREATE command denied to user 'vg_app'` | Vous avez lancé `php artisan migrate`. Importez plutôt les scripts SQL. |
| `ext-mongodb` manquante | Activez l'extension pour le PHP du terminal. |
| `bad auth : authentication failed` | Utilisateur ou mot de passe MongoDB incorrect dans `MONGODB_URI`. |
| `No suitable servers found` | MongoDB est arrêté, ou votre adresse IP n'est pas autorisée dans Atlas. |

## Organisation

```text
app/                  Code de l'application
config/               Configuration Laravel, dont les connexions aux bases
database/sql/         Schéma, données, comptes et contrôles SQL
database/nosql/       Collection, index, agrégations et données MongoDB
docs/                 Documentation, MCD et MLD
public/               Seul dossier à exposer sur le Web
```

## Sécurité

- L'application se connecte à MySQL avec un compte limité, jamais avec `root`.
- Les mots de passe des utilisateurs sont hachés avec bcrypt.
- MongoDB ne contient ni nom, ni e-mail, ni adresse.
- Avec Apache ou Nginx, la racine du site doit être le dossier `public`. Sinon, le fichier `.env` peut devenir lisible depuis un navigateur.

## Branches Git

- `main` : version stable
- `develop` : intégration
- `feat/...` : une branche par fonctionnalité, fusionnée dans `develop` après tests

## Documentation

- [Base de données : conception, installation et mise en ligne](docs/base-de-donnees.md)
- [Modèle conceptuel de données (MCD)](docs/mcd.svg)
- [Modèle logique de données (MLD)](docs/mld.md)
