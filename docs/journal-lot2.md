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

## Phase 2 : site public

Branche `feat/site-public`, 30 décembre 2026, de 13 h 01 à 13 h 09.

### Accueil

- **Besoin** : présenter l'entreprise, son équipe et les avis validés.
- **Choix** : textes repris de l'ancien site ; menus et avis lus dans la base. Les faux avis de l'ancien site sont écartés. Seul le prénom du client est publié. Le carrousel est un fichier JavaScript du projet, sans dépendance et sans défilement automatique ; sans JavaScript, les photos défilent au doigt ou au clavier.
- **Fichiers** : `AccueilController.php`, `AvisRepository.php`, `accueil.blade.php`, `public/js/carrousel.js`.
- **Preuve** : `AccueilTest`, dont une balise `<script>` affichée comme du texte ; boutons et flèches du carrousel essayés dans Chrome.
- **Compétences DWWM** : interfaces statiques ; interfaces dynamiques ; composants d'accès aux données SQL et NoSQL.

### Menus et filtres

- **Besoin** : filtrer les menus sans recharger la page et voir le détail d'un menu.
- **Choix** : 5 filtres envoyés avec `fetch` ; le serveur renvoie un fragment HTML. Le même formulaire marche sans JavaScript. Le fragment a sa propre adresse, pour que le bouton Retour du navigateur ne l'affiche jamais à la place de la page. Le nombre de résultats est annoncé par une zone `aria-live`.
- **Retour après connexion** : le bouton Commander transmet seulement le numéro du menu, jamais une adresse. Un visiteur ne peut donc pas être envoyé vers un autre site.
- **Fichiers** : `MenuRepository.php`, `FiltresMenuRequest.php`, `MenuController.php`, `public/js/filtres.js`, vues `menus/`.
- **Difficulté 1** : 12 pixels de défilement horizontal sur téléphone. Cause : l'espacement `g-5` de Bootstrap est plus large que la marge du conteneur. Correction : espacement réservé aux grands écrans.
- **Difficulté 2** : la carte du prix débordait sur la composition du menu. Cause : la règle `.carte`, écrite plus bas dans le CSS, l'emportait. Correction : sélecteur plus précis.
- **Preuve** : `MenusTest`, chaque filtre seul puis combinés ; captures `menus`, `menus-filtres` et `menu-detail`.
- **Compétences DWWM** : interfaces dynamiques ; composants d'accès aux données SQL et NoSQL.

### Contact et pages légales

- **Besoin** : écrire à l'entreprise ; lire les mentions légales, les CGV et la politique de confidentialité.
- **Choix** : le message part par e-mail et n'est pas enregistré en base. Si l'envoi échoue, la saisie est conservée et le journal ne contient aucune donnée du visiteur. Les informations légales inconnues sont écrites `[À COMPLÉTER]`.
- **Fichiers** : `ContactController.php`, `ContactRequest.php`, `MessageDeContact.php`, vues `contact/` et `legal/`, `config/atelier.php`.
- **Preuve** : `ContactTest`, `GabaritTest` ; message fictif reçu dans Mailpit.
- **Compétences DWWM** : interfaces statiques ; interfaces dynamiques ; composants métier côté serveur.

## Phase 3 : commandes et avis

Branche `feat/commande`, 1er janvier 2027, à partir de 13 h 56.

### Distance de livraison

- **Besoin** : calculer la livraison selon la distance par la route depuis l'atelier.
- **Essai préalable** : l'IGN donne 9,85 km pour la mairie de Mérignac et 37,05 km pour celle de Libourne. Le jeu de démonstration contient 9,40 et 38,20 km : les valeurs sont plausibles.
- **Choix** : le serveur appelle l'IGN, avec 5 secondes au maximum par appel. Bordeaux est reconnu par son code de commune `33063`, pas par le code postal. Une distance trouvée est gardée une heure, avec une clé hachée ; une panne n'est jamais gardée.
- **Difficulté** : pour « 123 Cours de la Marne, 33000 », l'IGN proposait « 123 Cours de l'Argonne », avec un score de 0,675. La bonne adresse est trouvée au code postal 33800, avec un score de 0,985. Corrections : la position de l'atelier est fixée dans la configuration, et un score inférieur à 0,75 est refusé.
- **Fichiers** : `DistanceService.php`, `TarificationService.php`, `app/Support/Devis.php`, `config/atelier.php`.
- **Preuve** : `DistanceServiceTest`, `TarificationServiceTest`, dont le jeu d'essai à 161,75 €.
- **Compétence DWWM** : composants métier côté serveur.

### Passer une commande

- **Besoin** : choisir la date, le lieu et le nombre de personnes, voir le prix, vérifier puis valider.
- **Choix** : le prix affiché en direct est informatif ; le serveur le recalcule à l'enregistrement. La commande, son suivi et le stock sont écrits dans une seule transaction, avec le menu verrouillé. La copie MongoDB et l'e-mail viennent après : leur panne n'annule pas la commande.
- **Double clic** : le récapitulatif contient une clé unique. Le second envoi attend le premier, puis retrouve la même commande.
- **Fichiers** : `CommandeService.php`, `CommandeRepository.php`, `NouvelleCommandeController.php`, `CommandeRequest.php`, `public/js/commande.js`, vues `commandes/`.
- **Preuve** : `NouvelleCommandeTest` ; deux envois simultanés dans Chrome ont mené tous les deux à la commande 13. Cette commande a les mêmes valeurs à l'écran, dans MySQL et dans MongoDB (menu : 151,20 €). L'e-mail est arrivé dans Mailpit.
- **Compétences DWWM** : interfaces dynamiques ; composants métier côté serveur ; composants d'accès aux données SQL et NoSQL.

### Suivre, modifier, annuler et donner un avis

- **Besoin** : le client suit ses commandes, les change avant leur acceptation et donne un avis à la fin.
- **Choix** : une Policy vérifie que la commande appartient au client. Le menu et le prix par personne ne changent pas. La distance est recalculée seulement si l'adresse change. L'annulation remet une unité de stock. Un avis attend la validation de l'équipe.
- **Fichiers** : `CommandePolicy.php`, `AvisPolicy.php`, `CommandeController.php`, `AvisController.php`.
- **Preuve** : `SuiviCommandeTest`, `AvisTest` ; modification, annulation et accès refusé essayés dans Chrome.
- **Compétences DWWM** : interfaces dynamiques ; composants métier côté serveur.

### Copie des statistiques dans MongoDB

- **Besoin** : préparer les statistiques sans données personnelles.
- **Choix** : MySQL est la référence. `php artisan statistiques:reconstruire` refait la copie sans écrire dans MySQL ; chaque document est remplacé grâce à `commande_id`, donc sans doublon.
- **Mesure utile** : si le serveur MongoDB ne répond pas, l'attente est de 5 secondes. Le réglage est dans `config/database.php`.
- **Fichiers** : `StatistiqueService.php`, `StatistiqueRepository.php`, `ReconstruireStatistiques.php`.
- **Preuve** : `StatistiquesTest` : deux reconstructions donnent 12 documents. Hors commandes annulées, le jeu de démonstration donne 10 commandes et 3 194,40 €.
- **Compétence DWWM** : composants d'accès aux données SQL et NoSQL.

## Phase 4 : espaces employé et administrateur

Branche `feat/gestion`, 1er janvier 2027.

### Suivre les commandes des clients

- **Besoin** : l'équipe filtre les commandes, les fait avancer et peut les annuler.
- **Choix** : chaque statut a une seule étape suivante, écrite dans `StatutCommande`. Le navigateur propose l'étape ; le serveur la compare au statut réel, sous verrou et dans une transaction. Un double clic ne saute donc pas d'étape. La copie MongoDB et l'e-mail viennent après : leur panne n'annule pas le changement.
- **Limite choisie** : l'employé change le statut ou annule, mais ne modifie pas le contenu d'une commande. La base prévoit un motif et un moyen de contact pour l'annulation seulement.
- **Fichiers** : `CommandeService.php`, `StatutCommande.php`, `Employe/CommandeController.php`, vues `equipe/commandes/`.
- **Preuve** : `StatutsTest` essaie les 64 passages possibles d'un statut à un autre, sans matériel prêté. Règle retirée dans un conteneur jetable : 59 tests échouent.
- **Compétences DWWM** : interfaces dynamiques ; composants métier côté serveur ; composants d'accès aux données SQL et NoSQL.

### Matériel prêté

- **Besoin** : suivre un prêt et donner une date limite de 10 jours ouvrés.
- **Choix** : le calcul des jours ouvrés est un service séparé, sans base de données. Pâques est calculé par une formule, car `easter_date()` n'existe pas dans l'image. La date du prêt est le jour de son enregistrement.
- **Fichiers** : `JoursOuvresService.php`, `PretMateriel.php`, `RetourMateriel.php`.
- **Preuve** : `JoursOuvresServiceTest` retrouve les deux dates limites des données de départ, dont le 5 janvier 2027 après Noël et le jour de l'an ; `PretMaterielTest`.
- **Compétence DWWM** : composants métier côté serveur.

### Avis, menus, plats et horaires

- **Besoin** : modérer les avis et tenir la carte à jour.
- **Choix** : un menu déjà commandé ou un plat utilisé est désactivé, pas supprimé. Si un client commande pendant qu'un employé modifie un menu, le stock n'est pas écrasé. Les horaires des 7 jours sont écrits par une seule requête.
- **Service ajouté** : `CatalogueService`. Un menu et ses plats sont dans deux tables : il faut une transaction, et elles restent dans les services.
- **Fichiers** : `CatalogueService.php`, `PlatRepository.php`, `MenuRepository.php`, `HoraireRepository.php`, `AvisRepository.php`, vues `equipe/`.
- **Preuve** : `CatalogueTest`, `HorairesTest`, `ModerationAvisTest`.
- **Compétences DWWM** : interfaces dynamiques ; composants d'accès aux données SQL et NoSQL ; composants métier côté serveur.

### Photos des menus

- **Besoin** : ajouter une photo sans accepter un fichier dangereux, et la garder quand le conteneur est recréé.
- **Choix** : le type est lu dans le contenu, le nom est inventé par le serveur, le texte alternatif est obligatoire. Les fichiers sont dans le volume Docker `photos`. Les 9 photos de départ ne sont jamais effacées.
- **Difficulté** : sans la règle sur le type de fichier, les tests passaient encore, car une autre règle arrêtait les faux fichiers. Correction : un test envoie une vraie image GIF renommée en `.jpg`.
- **Fichiers** : `PhotoRequest.php`, `PhotoController.php`, `Dockerfile`, `compose.yaml`, `.dockerignore`.
- **Preuve** : `PhotosTest` ; fichier écrit par `www-data` dans le volume, puis servi par Apache.
- **Compétences DWWM** : installer et configurer son environnement ; composants métier côté serveur.

### Comptes employés

- **Besoin** : l'administrateur crée, désactive et réactive un employé.
- **Choix** : le rôle est fixé dans le repository, pas par le formulaire. L'e-mail ne reçoit jamais le mot de passe. Seul un compte employé peut être désactivé.
- **Fichiers** : `Admin/EmployeController.php`, `UtilisateurRepository.php`, `CompteEmploye.php`.
- **Preuve** : `EmployesTest` ; `AccesEquipeTest` essaie toutes les routes privées avec les quatre profils.
- **Compétence DWWM** : composants métier côté serveur.

### Statistiques

- **Besoin** : comparer les menus et filtrer le chiffre d'affaires par menu et par période.
- **Choix** : lecture dans MongoDB seulement, groupée par numéro de menu. Les jours choisis sont ceux de Paris. Deux graphiques séparés, car un nombre et des euros n'ont pas la même échelle. Le graphique lit le tableau de la page : les chiffres sont les mêmes et aucun script n'est écrit dans la vue.
- **Bibliothèque** : Chart.js 4.6.4, licence MIT, fichier local `public/vendor/chartjs`. L'archive téléchargée a la même empreinte que celle publiée par npm.
- **Difficulté** : sur téléphone, les titres longs étaient coupés et le tableau débordait de 17 pixels à 320 pixels. Correction : titres sur plusieurs lignes et marges réduites.
- **Fichiers** : `StatistiqueRepository.php`, `StatistiqueService.php`, `public/js/statistiques.js`, vues `administration/`.
- **Preuve** : `PageStatistiquesTest` ; 10 commandes et 3 194,40 € affichés dans Chrome ; filtre sans rechargement.
- **Compétences DWWM** : interfaces dynamiques ; composants d'accès aux données SQL et NoSQL.

## Design des espaces de l'équipe, étape 1

Branche `feat/design-equipe`, 1er janvier 2027.

### Nouveau cadre et page d'accueil

- **Besoin** : séparer les espaces de l'équipe du site public, avec un menu toujours visible sur ordinateur et un accueil qui mène au travail à faire.
- **Choix** : le layout de l'équipe devient une page complète, sans le pied de page public. Chaque bloc du menu est écrit une seule fois : le CSS le place à gauche sur ordinateur, et sous un bouton « Menu » en dessous de 62rem. Toutes les règles commencent par `.equipe`, pour ne pas toucher le site public. Le groupe « Administration » n'est pas envoyé à un employé ; les routes gardent leur propre contrôle.
- **Accueil** : six accès, dans l'ordre du parcours d'une commande. Ils utilisent le filtre qui existait déjà : aucune requête ajoutée.
- **Dashboard** : l'administrateur trouve les statistiques sous le nom « Dashboard », juste après l'accueil dans le menu et en premier dans « Gérer le site ». La route et l'adresse n'ont pas changé. Un employé ne reçoit ni ce mot ni ce lien.
- **Compte** : sur ordinateur, « Voir le site », « Mon profil » et « Déconnexion » sont des boutons à contour. « Déconnexion » a une autre couleur et reste un formulaire `POST`.
- **Accessibilité** : la page active a un fond, un texte en gras et une barre, pas seulement une couleur. Échap ferme le menu et remet le focus sur le bouton. Sans JavaScript, le menu reste ouvert.
- **Difficulté** : sur téléphone, le menu ouvert s'affichait un instant avant d'être fermé par le script, et la page sautait (décalage mesuré dans Chrome : 0,88). Correction : `blocking="render"` sur ce script, qui est exécuté avant le premier affichage. Décalage de l'accueil après correction : 0,015. Un navigateur qui ne connaît pas cet attribut l'ignore : le saut peut y rester.
- **Autre correction** : entre 992 et 1200 pixels, le menu latéral réduit la place du contenu. L'e-mail d'un employé était coupé et les photos étaient trop étroites. Les colonnes sont ajustées dans `equipe.css`.
- **Fichiers** : `layouts/equipe.blade.php`, `espace-employe/accueil.blade.php`, `administration/statistiques.blade.php`, `components/badge-statut.blade.php`, `public/css/equipe.css`, `public/js/equipe.js`.
- **Preuve** : `GabaritEquipeTest`, 11 tests ajoutés ; 353 tests réussis, contre 342 avant. Dans Chrome, toutes les pages de l'équipe à huit largeurs, de 1440 à 320 pixels : aucun débordement horizontal, aucune erreur dans la console.
- **Compétences DWWM** : maquetter des interfaces utilisateur ; interfaces statiques et adaptables ; interfaces dynamiques.

## Design des espaces de l'équipe, étape 2

Branche `feat/design-equipe`, 2 janvier 2027.

### Liste et détail des commandes

- **Besoin** : comparer les commandes d'un coup d'œil, et trouver tout de suite l'étape suivante d'une commande.
- **Liste** : une vraie table HTML de six colonnes. En dessous de 1200 pixels, le CSS montre chaque ligne comme une carte ; le HTML n'est écrit qu'une fois. Des rôles ARIA gardent la table pour les lecteurs d'écran. Une liste vide affiche une phrase, sans table.
- **Détail** : l'étape suivante est en haut, l'annulation tout en bas dans une carte à bordure terracotta. Le suivi devient une frise dessinée en CSS. L'ordre du HTML est celui de l'affichage. Les conditions et les formulaires n'ont pas changé.
- **Difficulté** : avec les mois écrits en entier, les six colonnes sont serrées à 1200 pixels. Le nom du client et le titre du menu passaient tous les deux sur deux lignes. Correction : une largeur minimale pour le client et une largeur fixe pour le statut. Seuls le titre du menu et le badge le plus long prennent encore deux lignes.
- **Test de la pagination** : la base réelle n'a pas assez de commandes pour une deuxième page. Le test en copie 20 dans `vite_gourmand_test`, puis la transaction est annulée. Le premier essai a échoué, car le total est une colonne calculée par la base : la copie ne l'écrit plus.
- **Fichiers** : `equipe/commandes/liste.blade.php`, `equipe/commandes/detail.blade.php`, `public/css/equipe.css`.
- **Preuve** : `PresentationCommandesTest`, 16 tests ajoutés ; 369 tests réussis, contre 353 avant. Dans Chrome, la liste et le détail pour les huit statuts, de 1440 à 320 pixels : aucun débordement horizontal, contrastes d'au moins 4,5, aucune erreur dans la console.
- **Compétences DWWM** : maquetter des interfaces utilisateur ; interfaces statiques et adaptables ; interfaces dynamiques.

## Design du site public

Branche `feat/design-public`, 2 janvier 2027.

### En-tête, accueil, carrousel et pied de page

- **Besoin** : reprendre l'esprit de l'ancien site sur quatre points : l'en-tête, le carrousel, l'accueil et le pied de page. Les textes et les données de l'application restent les mêmes.
- **En-tête** : les pages au centre, les boutons du compte à droite. Chaque personne voit seulement ses boutons ; les routes gardent leur propre contrôle. En dessous de 75rem, un bouton « Menu » ouvre les liens. Sans JavaScript, ils restent visibles.
- **Carrousel** : un seul composant Blade pour l'accueil et la fiche d'un menu. Photos au format 3/2, une toutes les six secondes. Dans la photo : un trait par photo, qui est un vrai bouton, et un bouton pause toujours visible. Les flèches apparaissent au survol de la souris ou au clavier ; elles ne sont pas affichées sur un appareil sans souris. Le défilement s'arrête dès que la personne change de photo ou arrive au clavier, et attend pendant le survol. Le numéro de la photo est caché à l'écran, mais lu par les lecteurs d'écran. Il ne démarre pas seul si la personne a demandé moins d'animations. Une fiche avec une seule photo montre une simple image, sans script.
- **Accueil** : une icône au-dessus de chaque atout, et une photo à côté des trois engagements. Les mots des atouts et des engagements n'ont pas changé.
- **Pied de page** : quatre colonnes sur ordinateur, deux sur tablette, une sur téléphone. Les icônes des réseaux sociaux n'ont pas de lien, car il n'y a pas encore d'adresse.
- **Sources** : icônes Bootstrap Icons 1.11.3, licence MIT, écrites en SVG dans un composant ; photo de la cuisine : Unsplash. Aucune ressource n'est chargée depuis un autre site.
- **Difficulté** : à 320 pixels, le bouton « Fermer », plus large que « Menu », passait sous le logo à l'ouverture. Correction : un bouton un peu plus étroit.
- **Autre difficulté** : une barre de défilement grise était visible sous la photo du carrousel. Elle n'apparaissait pas dans les captures automatiques, car le navigateur de test était lancé avec une option qui cache les barres. Elle était visible dans un vrai navigateur. Correction : le CSS retire la barre quand le script fonctionne ; sans JavaScript, elle reste. Les contrôles sont refaits sans cette option.
- **Fichiers** : `accueil.blade.php`, `partiels/entete.blade.php`, `partiels/pied.blade.php`, `layouts/public.blade.php`, `menus/detail.blade.php`, `components/carrousel.blade.php`, `components/icone.blade.php`, `public/css/app.css`, `public/js/carrousel.js`, `public/js/menu.js`, `public/images/accueil/engagement.jpg`.
- **Preuve** : `SitePublicTest`, 13 tests ajoutés ; 382 tests réussis, contre 369 avant. Dans Chrome, les pages publiques de 1440 à 320 pixels : aucun débordement horizontal, contrastes des textes d'au moins 4,5. Carrousel : barre de 15 pixels mesurée avant la correction, 0 après. Les pages de l'équipe sont identiques avant et après le changement de `app.css`.
- **Compétences DWWM** : maquetter des interfaces utilisateur ; interfaces statiques et adaptables ; interfaces dynamiques.

### Correction : saisie des dates du Dashboard

- **Problème** : dans les champs « Du » et « Au », taper l'année 2026 envoyait le filtre dès le premier chiffre, avec l'année 0002. La page se rechargeait et la saisie était perdue.
- **Cause** : dans `statistiques.js`, l'événement `change` lançait le filtre pour tous les champs.
- **Correction** : une date attend le bouton « Filtrer » ou la touche Entrée. La liste « Menu » filtre toujours tout de suite.
- **Preuve** : dans Chrome, deux dates tapées touche par touche. Avant, cinq filtres envoyés et la page rechargée ; après, aucune requête avant « Filtrer » et les deux dates complètes. 382 tests réussis.

## Page contact

Branche `feat/contact`, 2 janvier 2027.

### Formulaire et coordonnées

- **Besoin** : reprendre la présentation de la page contact de l'ancien site : un formulaire d'un côté, les coordonnées de l'atelier de l'autre.
- **Formulaire** : nom, prénom et téléphone sont ajoutés, mais restent facultatifs. Leurs règles viennent du trait `ReglesCoordonnees`, déjà utilisé par l'inscription. Une personne connectée trouve ses informations déjà remplies. Le titre reste libre, comme le demande le sujet.
- **Coordonnées** : l'adresse, le téléphone et l'e-mail viennent de `config/atelier.php`, les horaires viennent de la base. Le numéro de téléphone est fictif.
- **E-mail** : les trois nouvelles valeurs apparaissent seulement si elles sont remplies. Rien n'est enregistré en base. Le contrôleur n'a pas changé.
- **Données personnelles** : pas de case à cocher, car la politique du site repose sur l'intérêt légitime. Elle cite maintenant les trois nouvelles données.
- **Sources** : photo de la salle : Unsplash ; cinq icônes Bootstrap Icons 1.11.3, licence MIT.
- **Difficulté** : avec la barre de défilement visible, la page débordait de quelques pixels à 992 pixels, et « Dimanche » passait sur deux lignes à 360 pixels. Correction : un espace plus petit entre les cartes en dessous de 1200 pixels, et des horaires sur toute la largeur de la carte sur les très petits écrans.
- **Fichiers** : `contact/formulaire.blade.php`, `ContactRequest.php`, `MessageDeContact.php`, `emails/message-de-contact.blade.php`, `AppServiceProvider.php`, `config/atelier.php`, `components/icone.blade.php`, `legal/confidentialite.blade.php`, `public/css/app.css`, `public/images/contact/atelier.jpg`.
- **Preuve** : `PageContactTest`, 7 tests ajoutés ; 389 tests réussis, contre 382 avant. Dans Chrome, de 1440 à 320 pixels : aucun débordement horizontal, contrastes d'au moins 4,5. Un message fictif, envoyé sans JavaScript, est reçu dans Mailpit.
- **Compétences DWWM** : maquetter des interfaces utilisateur ; interfaces statiques et adaptables ; composants métier côté serveur.
