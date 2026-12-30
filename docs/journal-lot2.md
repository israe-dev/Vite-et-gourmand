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

- **Compétence DWWM** : base de données relationnelle ; composants d'accès aux données SQL et NoSQL.

### Voir une modification sans reconstruire l'image

- **Besoin** : le code est copié dans l'image, une modification n'était donc pas visible.
- **Choix** : `docker compose watch`, qui copie chaque fichier modifié dans le conteneur. Le montage du dossier n'a pas été nécessaire. `.env` et `vendor` sont exclus par `.dockerignore`.
- **Fichier** : `compose.yaml`, partie `develop.watch`.
- **Résultat mesuré** : un fichier statique est à jour en moins d'une seconde, une vue Blade en moins de 3 secondes. La page d'accueil répond en 0,22 s environ, comme avant.
- **Compétence DWWM** : installer et configurer son environnement.

### Lire les e-mails en local

- **Besoin** : vérifier les e-mails sans rien envoyer à l'extérieur.
- **Choix** : Mailpit, avec `MAIL_MAILER=smtp`. Le mode `log` est écarté : les liens de mot de passe seraient lisibles dans les journaux.
- **Fichiers** : `compose.yaml` (service `mailpit`), `config/mail.php`, `.env.example`.
- **Résultat** : un message fictif est reçu dans Mailpit et n'apparaît pas dans les journaux de l'application. Seule l'interface est ouverte, sur `127.0.0.1:8025`.
- **Compétence DWWM** : installer et configurer son environnement.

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
- **Compétence DWWM** : installer et configurer son environnement ; composants d'accès aux données SQL et NoSQL.

## Phase 1 : comptes et rôles

Branche `feat/comptes`, 30 décembre 2026, de 01 h 31 à 01 h 47.

### Inscription et profil

- **Besoin** : un visiteur crée un compte avec ses coordonnées et un mot de passe sécurisé, puis modifie ses informations.
- **Choix** : validation par des FormRequest ; écriture par `UtilisateurRepository`. `role_id` et `actif` ne sont pas dans `$fillable` : le serveur les fixe. Changer d'e-mail demande le mot de passe actuel.
- **Fichiers** :
  - `app/Models/Utilisateur.php` : remplace le modèle `User` de Laravel ;
  - `app/Http/Requests/InscriptionRequest.php` et `ProfilRequest.php` : règles des formulaires ;
  - `app/Repositories/UtilisateurRepository.php` : création et modification en base ;
  - `resources/views/components/champ.blade.php` : champ avec étiquette, aide et erreur reliées.
- **Preuve** : `InscriptionTest`, `ProfilTest`, captures `inscription` et `profil-client`.
- **Compétences DWWM** : interfaces dynamiques ; composants métier côté serveur ; composants d'accès aux données SQL et NoSQL.

### Connexion et rôles

- **Besoin** : trois rôles, et un compte désactivé qui ne peut plus se connecter.
- **Choix** : 5 essais puis 60 secondes d'attente, par adresse e-mail et adresse IP. Même message pour une adresse inconnue, un mauvais mot de passe ou un compte désactivé. Le compte est relu à chaque page : une désactivation coupe une session déjà ouverte.
- **Fichiers** : `ConnexionController.php`, `VerifierRole.php`, `VerifierCompteActif.php`, `routes/web.php`.
- **Mesure utile** : une vérification bcrypt prend environ 210 ms dans le conteneur, plus que la durée minimale de 200 ms prévue par Laravel. Le temps de réponse aurait pu révéler si une adresse existe. Cette durée est passée à 500 ms dans `config/auth.php`.
- **Difficulté** : un test changeait de compte dans la même session.

  ```text
  Expected response status code [200] but received 302.
  ```

  Cause : Laravel compare la session au mot de passe du compte et ferme la session s'ils ne correspondent pas. C'est la protection voulue. Correction : un seul compte par test.
- **Preuve** : `ConnexionTest`, `RolesTest`.
- **Compétences DWWM** : composants métier côté serveur ; interfaces dynamiques.

### Mot de passe oublié

- **Besoin** : recevoir par e-mail un lien pour changer son mot de passe.
- **Choix** : lien de 15 minutes, utilisable une fois, jeton haché en base. Le domaine du lien vient de la configuration, pas de la requête. Un changement de mot de passe ferme les autres sessions.
- **Journaux** : le format habituel d'Apache enregistre l'adresse complète, donc le jeton. Le nouveau format, dans `Dockerfile`, s'arrête avant le « ? ».
- **Fichiers** : `MotDePasseController.php`, `app/Mail/LienMotDePasse.php`, `Dockerfile`.
- **Preuve** : `MotDePasseTest` ; e-mail reçu dans Mailpit ; aucun jeton ni e-mail trouvé dans les journaux.
- **Compétences DWWM** : composants métier côté serveur ; installer et configurer son environnement.

### Gabarit, pages d'erreur et en-têtes de sécurité

- **Besoin** : horaires visibles dans le pied de page, site accessible et sécurisé.
- **Choix** : horaires lus dans la base. Les pages d'erreur ont un gabarit sans accès à la base, pour s'afficher même si elle est en panne. Les erreurs SQL sont journalisées sans les valeurs envoyées.
- **Fichiers** : `layouts/public.blade.php`, `layouts/erreur.blade.php`, `HoraireRepository.php`, `EnTetesSecurite.php`, `config/atelier.php`.
- **Preuve** : `GabaritTest`, `SecuriteTest` ; pages ouvertes à 320, 375 et 1440 pixels sans défilement horizontal.
- **Compétences DWWM** : interfaces statiques ; interfaces dynamiques ; composants d'accès aux données SQL et NoSQL.
