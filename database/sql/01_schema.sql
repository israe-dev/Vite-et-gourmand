-- ============================================================================
-- Vite & Gourmand - 01_schema.sql
-- Creation de la base et des tables (MySQL 8.0.16+ / MariaDB 10.4+).
-- Rejouable : CREATE ... IF NOT EXISTS ne detruit rien. En contrepartie, une
-- table deja presente n'est pas modifiee : toute evolution passe par une migration.
-- Identifiants en BIGINT UNSIGNED : meme type que $table->id() de Laravel, donc
-- compatible avec les cles etrangeres d'une future migration.
-- ============================================================================
CREATE DATABASE IF NOT EXISTS `vite_gourmand_ecf`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `vite_gourmand_ecf`;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------- 1. COMPTES
CREATE TABLE IF NOT EXISTS roles (
    id      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code    VARCHAR(20)     NOT NULL,
    libelle VARCHAR(50)     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- nom, prenom, telephone et adresse sont facultatifs en base : l'administrateur
-- cree un employe avec un e-mail et un mot de passe seulement. Pour un client,
-- ils sont rendus obligatoires par la validation du formulaire d'inscription.
CREATE TABLE IF NOT EXISTS utilisateurs (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    role_id        BIGINT UNSIGNED NOT NULL,
    nom            VARCHAR(100)    NULL,
    prenom         VARCHAR(100)    NULL,
    email          VARCHAR(191)    NOT NULL,
    password       VARCHAR(255)    NOT NULL COMMENT 'Hash bcrypt, jamais en clair',
    telephone      VARCHAR(20)     NULL,
    adresse        VARCHAR(255)    NULL,
    code_postal    VARCHAR(10)     NULL,
    ville          VARCHAR(100)    NULL,
    actif          TINYINT(1)      NOT NULL DEFAULT 1 COMMENT '0 = compte desactive',
    anonymise_le   DATETIME        NULL COMMENT 'RGPD : date d''anonymisation du compte',
    remember_token VARCHAR(100)    NULL,
    created_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_utilisateurs_email (email),
    KEY idx_utilisateurs_role_actif (role_id, actif),
    CONSTRAINT fk_utilisateurs_role FOREIGN KEY (role_id)
        REFERENCES roles (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------- 2. CATALOGUE
CREATE TABLE IF NOT EXISTS themes (
    id      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    libelle VARCHAR(50)     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_themes_libelle (libelle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS regimes (
    id      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    libelle VARCHAR(50)     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_regimes_libelle (libelle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menus (
    id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    theme_id             BIGINT UNSIGNED NOT NULL,
    regime_id            BIGINT UNSIGNED NOT NULL,
    titre                VARCHAR(120)    NOT NULL,
    description          TEXT            NOT NULL,
    conditions           TEXT            NOT NULL COMMENT 'A mettre en evidence sur la fiche menu',
    nb_personnes_minimum SMALLINT UNSIGNED NOT NULL,
    prix_par_personne    DECIMAL(8,2)    NOT NULL,
    delai_commande_jours SMALLINT UNSIGNED NOT NULL DEFAULT 2 COMMENT 'Jours minimum avant la prestation',
    stock_commandes      INT UNSIGNED    NOT NULL DEFAULT 0 COMMENT 'Nombre de COMMANDES restantes, pas de personnes',
    actif                TINYINT(1)      NOT NULL DEFAULT 1 COMMENT '0 = menu retire du catalogue',
    created_at           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_menus_titre (titre),
    KEY idx_menus_filtre_prix (actif, prix_par_personne),
    KEY idx_menus_filtre_personnes (actif, nb_personnes_minimum),
    CONSTRAINT fk_menus_theme FOREIGN KEY (theme_id)
        REFERENCES themes (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_menus_regime FOREIGN KEY (regime_id)
        REFERENCES regimes (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_menus_minimum CHECK (nb_personnes_minimum >= 1),
    CONSTRAINT chk_menus_prix CHECK (prix_par_personne > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS images_menu (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    menu_id          BIGINT UNSIGNED NOT NULL,
    chemin           VARCHAR(255)    NOT NULL,
    texte_alternatif VARCHAR(255)    NOT NULL COMMENT 'Attribut alt (RGAA)',
    ordre            TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_images_menu_ordre (menu_id, ordre),
    CONSTRAINT fk_images_menu_menu FOREIGN KEY (menu_id)
        REFERENCES menus (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plats (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom         VARCHAR(120)    NOT NULL,
    type        ENUM('entree','plat','dessert') NOT NULL,
    description TEXT            NULL,
    photo       VARCHAR(255)    NULL COMMENT 'Chemin du fichier, pas de BLOB',
    actif       TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_plats_nom (nom),
    KEY idx_plats_type_actif (type, actif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menu_plat (
    menu_id BIGINT UNSIGNED NOT NULL,
    plat_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (menu_id, plat_id),
    KEY idx_menu_plat_plat (plat_id),
    CONSTRAINT fk_menu_plat_menu FOREIGN KEY (menu_id)
        REFERENCES menus (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_menu_plat_plat FOREIGN KEY (plat_id)
        REFERENCES plats (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS allergenes (
    id      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    libelle VARCHAR(80)     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_allergenes_libelle (libelle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS allergene_plat (
    allergene_id BIGINT UNSIGNED NOT NULL,
    plat_id      BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (plat_id, allergene_id),
    KEY idx_allergene_plat_allergene (allergene_id),
    CONSTRAINT fk_allergene_plat_allergene FOREIGN KEY (allergene_id)
        REFERENCES allergenes (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_allergene_plat_plat FOREIGN KEY (plat_id)
        REFERENCES plats (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table volontairement isolee (comme dans l'annexe 1 de l'enonce).
CREATE TABLE IF NOT EXISTS horaires (
    id              BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    jour            TINYINT UNSIGNED NOT NULL COMMENT '1 = lundi ... 7 = dimanche',
    heure_ouverture TIME             NULL COMMENT 'NULL = ferme',
    heure_fermeture TIME             NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_horaires_jour (jour),
    CONSTRAINT chk_horaires_jour CHECK (jour BETWEEN 1 AND 7),
    CONSTRAINT chk_horaires_plage CHECK (
        (heure_ouverture IS NULL AND heure_fermeture IS NULL)
        OR (heure_ouverture IS NOT NULL AND heure_fermeture IS NOT NULL
            AND heure_fermeture > heure_ouverture))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------- 3. COMMANDES
-- Les prix sont figes : un changement de tarif ne modifie pas l'historique.
-- created_at = date de la commande.
CREATE TABLE IF NOT EXISTS commandes (
    id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference               VARCHAR(20)     NOT NULL,
    utilisateur_id          BIGINT UNSIGNED NOT NULL,
    menu_id                 BIGINT UNSIGNED NOT NULL,
    statut                  ENUM('en_attente','acceptee','en_preparation','en_cours_livraison',
                                 'livree','attente_retour_materiel','terminee','annulee')
                                            NOT NULL DEFAULT 'en_attente',
    nombre_personnes        SMALLINT UNSIGNED NOT NULL,
    date_prestation         DATE            NOT NULL,
    heure_livraison         TIME            NOT NULL,
    adresse_livraison       VARCHAR(255)    NOT NULL,
    code_postal_livraison   VARCHAR(10)     NOT NULL,
    ville_livraison         VARCHAR(100)    NOT NULL,
    distance_km             DECIMAL(6,2)    NOT NULL DEFAULT 0.00 COMMENT '0 = Bordeaux',
    prix_unitaire           DECIMAL(8,2)    NOT NULL COMMENT 'Prix par personne au moment de la commande',
    taux_remise             DECIMAL(5,2)    NOT NULL DEFAULT 0.00 COMMENT 'En pourcentage : 0 ou 10',
    prix_menu               DECIMAL(10,2)   NOT NULL COMMENT 'Apres remise, hors livraison',
    prix_livraison          DECIMAL(8,2)    NOT NULL DEFAULT 0.00,
    total                   DECIMAL(10,2)   GENERATED ALWAYS AS (prix_menu + prix_livraison) STORED,
    motif_annulation        VARCHAR(500)    NULL,
    mode_contact_annulation ENUM('gsm','email') NULL COMMENT 'Obligatoire si annulation par un employe',
    annulee_par             BIGINT UNSIGNED NULL,
    created_at              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_commandes_reference (reference),
    KEY idx_commandes_client_date (utilisateur_id, created_at),
    KEY idx_commandes_statut_prestation (statut, date_prestation),
    KEY idx_commandes_menu_date (menu_id, created_at),
    KEY idx_commandes_annulee_par (annulee_par),
    CONSTRAINT fk_commandes_utilisateur FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_commandes_menu FOREIGN KEY (menu_id)
        REFERENCES menus (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_commandes_annulee_par FOREIGN KEY (annulee_par)
        REFERENCES utilisateurs (id) ON DELETE SET NULL,
    CONSTRAINT chk_commandes_personnes CHECK (nombre_personnes >= 1),
    CONSTRAINT chk_commandes_remise CHECK (taux_remise BETWEEN 0 AND 100),
    CONSTRAINT chk_commandes_montants CHECK (prix_unitaire > 0 AND prix_menu >= 0
        AND prix_livraison >= 0 AND distance_km >= 0),
    CONSTRAINT chk_commandes_motif CHECK (mode_contact_annulation IS NULL OR motif_annulation IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS historique_statuts (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    commande_id    BIGINT UNSIGNED NOT NULL,
    utilisateur_id BIGINT UNSIGNED NULL COMMENT 'Auteur du changement',
    statut         ENUM('en_attente','acceptee','en_preparation','en_cours_livraison',
                        'livree','attente_retour_materiel','terminee','annulee') NOT NULL,
    created_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Date et heure du changement',
    PRIMARY KEY (id),
    KEY idx_historique_commande_date (commande_id, created_at),
    KEY idx_historique_utilisateur (utilisateur_id),
    CONSTRAINT fk_historique_commande FOREIGN KEY (commande_id)
        REFERENCES commandes (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_historique_utilisateur FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Une ligne seulement si du materiel est prete. La date limite (10 jours ouvres)
-- est calculee par l'application, qui connait les week-ends et jours feries.
CREATE TABLE IF NOT EXISTS prets_materiel (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    commande_id        BIGINT UNSIGNED NOT NULL,
    description        VARCHAR(255)    NOT NULL,
    date_pret          DATE            NOT NULL,
    date_limite_retour DATE            NULL COMMENT 'Fixee au statut attente_retour_materiel',
    date_retour        DATE            NULL COMMENT 'NULL = materiel non restitue',
    montant_penalite   DECIMAL(8,2)    NOT NULL DEFAULT 600.00,
    penalite_due_le    DATE            NULL COMMENT 'NULL = penalite non appliquee',
    PRIMARY KEY (id),
    UNIQUE KEY uq_prets_commande (commande_id),
    KEY idx_prets_retard (date_retour, date_limite_retour),
    CONSTRAINT fk_prets_commande FOREIGN KEY (commande_id)
        REFERENCES commandes (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_prets_dates CHECK (
        (date_limite_retour IS NULL OR date_limite_retour >= date_pret)
        AND (date_retour IS NULL OR date_retour >= date_pret))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Paiement separe du statut de commande. Aucune donnee de carte n'est stockee.
CREATE TABLE IF NOT EXISTS paiements (
    id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    commande_id          BIGINT UNSIGNED NOT NULL,
    fournisseur          VARCHAR(30)     NOT NULL DEFAULT 'stripe',
    reference_externe    VARCHAR(191)    NOT NULL COMMENT 'Identifiant de session du prestataire',
    montant              DECIMAL(10,2)   NOT NULL,
    devise               CHAR(3)         NOT NULL DEFAULT 'EUR',
    statut               ENUM('en_attente','paye','echoue','expire','rembourse') NOT NULL DEFAULT 'en_attente',
    paye_le              DATETIME        NULL,
    created_at           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_paiements_reference (fournisseur, reference_externe),
    KEY idx_paiements_commande_statut (commande_id, statut),
    CONSTRAINT fk_paiements_commande FOREIGN KEY (commande_id)
        REFERENCES commandes (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_paiements_montant CHECK (montant > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- L'auteur de l'avis est le client de la commande : pas de colonne redondante.
CREATE TABLE IF NOT EXISTS avis (
    id           BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    commande_id  BIGINT UNSIGNED  NOT NULL,
    note         TINYINT UNSIGNED NOT NULL,
    commentaire  TEXT             NOT NULL,
    statut       ENUM('en_attente','valide','refuse') NOT NULL DEFAULT 'en_attente',
    modere_par   BIGINT UNSIGNED  NULL,
    modere_le    DATETIME         NULL,
    created_at   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_avis_commande (commande_id),
    KEY idx_avis_statut_date (statut, created_at),
    KEY idx_avis_modere_par (modere_par),
    CONSTRAINT fk_avis_commande FOREIGN KEY (commande_id)
        REFERENCES commandes (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_avis_moderateur FOREIGN KEY (modere_par)
        REFERENCES utilisateurs (id) ON DELETE SET NULL,
    CONSTRAINT chk_avis_note CHECK (note BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------- 4. TABLES TECHNIQUES LARAVEL
-- Memes colonnes que les migrations par defaut de Laravel 12, qu'elles remplacent.
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email      VARCHAR(191) NOT NULL,
    token      VARCHAR(255) NOT NULL COMMENT 'Jeton hache',
    created_at TIMESTAMP    NULL DEFAULT NULL,
    PRIMARY KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sessions (
    id            VARCHAR(191)    NOT NULL,
    user_id       BIGINT UNSIGNED NULL,
    ip_address    VARCHAR(45)     NULL,
    user_agent    TEXT            NULL,
    payload       LONGTEXT        NOT NULL,
    last_activity INT             NOT NULL,
    PRIMARY KEY (id),
    KEY idx_sessions_user (user_id),
    KEY idx_sessions_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cache (
    `key`      VARCHAR(191) NOT NULL,
    value      MEDIUMTEXT   NOT NULL,
    expiration INT          NOT NULL,
    PRIMARY KEY (`key`),
    KEY idx_cache_expiration (expiration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cache_locks (
    `key`      VARCHAR(191) NOT NULL,
    owner      VARCHAR(255) NOT NULL,
    expiration INT          NOT NULL,
    PRIMARY KEY (`key`),
    KEY idx_cache_locks_expiration (expiration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jobs (
    id           BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    queue        VARCHAR(191)     NOT NULL,
    payload      LONGTEXT         NOT NULL,
    attempts     TINYINT UNSIGNED NOT NULL,
    reserved_at  INT UNSIGNED     NULL,
    available_at INT UNSIGNED     NOT NULL,
    created_at   INT UNSIGNED     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_jobs_queue (queue)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS failed_jobs (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    uuid       VARCHAR(191)    NOT NULL,
    connection TEXT            NOT NULL,
    queue      TEXT            NOT NULL,
    payload    LONGTEXT        NOT NULL,
    exception  LONGTEXT        NOT NULL,
    failed_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_failed_jobs_uuid (uuid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
