# Journal du lot 2

Extraits courts et relus. Aucun secret, données fictives uniquement.

## Phase 0 : finir Docker et isoler les tests

Branche `feat/docker`, 30 décembre 2026, de 00 h 44 à 00 h 47.

### Vérification des bases dans les conteneurs

- **Besoin** : une base relationnelle et une base NoSQL remplies avec les données de départ.
- **Commande et résultat** : lecture par Laravel avec `php artisan tinker`, puis lignes écrites par les scripts d'initialisation.

  ```text
  vite_gourmand_ecf : 6 utilisateurs, 12 commandes, 12 documents
  vite_gourmand_test : 6 utilisateurs, compte vg_test créé
  vite_gourmand_test : 12 documents
  ```

- **Compétence DWWM** : mettre en place une base de données relationnelle ; développer des composants d'accès aux données SQL et NoSQL.

### Voir une modification sans reconstruire l'image

- **Besoin** : le code est copié dans l'image, une modification n'était donc pas visible.
- **Choix** : `docker compose watch`, qui copie chaque fichier modifié dans le conteneur. Le montage du dossier n'a pas été nécessaire. `.env` et `vendor` sont exclus par `.dockerignore`.
- **Fichier** : `compose.yaml`, partie `develop.watch`.
- **Résultat mesuré** : un fichier statique est à jour en moins d'une seconde, une vue Blade en moins de 3 secondes. La page d'accueil répond en 0,22 s environ, comme avant.
- **Compétence DWWM** : installer et configurer son environnement de travail.

### Lire les e-mails en local

- **Besoin** : vérifier les e-mails sans rien envoyer à l'extérieur.
- **Choix** : Mailpit, avec `MAIL_MAILER=smtp`. Le mode `log` est écarté : les liens de mot de passe seraient lisibles dans les journaux.
- **Fichiers** : `compose.yaml` (service `mailpit`), `config/mail.php`, `.env.example`.
- **Résultat** : un message fictif est reçu dans Mailpit et n'apparaît pas dans les journaux de l'application. Seule l'interface est ouverte, sur `127.0.0.1:8025`.
- **Compétence DWWM** : installer et configurer son environnement de travail.

### Isoler les tests des vraies données

- **Besoin** : lancer les tests sans jamais modifier la vraie base.
- **Choix** : connexion `mysql_test` avec la base et le compte écrits en dur ; balises `<server force="true">` dans `phpunit.xml`, car Docker fournit déjà les variables ; `DatabaseTransactions` pour annuler chaque test. `RefreshDatabase` est écarté : il supprime les tables.
- **Fichiers** :
  - `config/database.php` : connexion `mysql_test` ;
  - `phpunit.xml` : réglages imposés pendant les tests ;
  - `tests/TestCase.php` : garde-fou exécuté avant toute connexion ;
  - `tests/NettoieStatistiques.php` : vide la collection de test avant chaque test qui l'utilise ;
  - `tests/Feature/IsolationTest.php` : preuves.
- **Refus de `vg_test` sur la vraie base** :

  ```text
  [1044] Access denied for user 'vg_test'@'%' to database 'vite_gourmand_ecf'
  ```

- **Garde-fou déclenché avec une adresse MongoDB distante fictive** :

  ```text
  Tests bloqués : le serveur MongoDB n'est pas local.
  ```

- **Difficulté** : le test du cache de configuration échouait.

  ```text
  Failed asserting that exception with message "la configuration est en cache" is thrown
  ```

  Cause : le test désignait un fichier de cache après le démarrage, alors que Laravel note au démarrage si la configuration vient du cache. Correction : le test active cet indicateur (`config_loaded_from_cache`). Le garde-fou n'a pas changé.
- **Preuve** : `Tests: 13 passed (27 assertions)`, deux fois de suite. Après les tests, la vraie base contient toujours 6 utilisateurs, 12 commandes et 12 documents.
- **Compétence DWWM** : installer et configurer son environnement de travail ; développer des composants d'accès aux données SQL et NoSQL.
