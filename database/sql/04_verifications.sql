-- ============================================================================
-- Vite & Gourmand - 04_verifications.sql
-- Controle de 01_schema.sql, 02_donnees.sql et 03_utilisateur.sql.
--
-- LECTURE SEULE : uniquement des SELECT et des SHOW, aucune donnee modifiee.
-- A executer dans phpMyAdmin avec le compte administrateur local : la partie 7
-- lit les droits d'autres comptes, ce que vg_app ne peut pas faire.
-- Colonne "resultat" : OK, ou ECART si la valeur n'est pas celle attendue.
-- Chaque resultat fait moins de 25 lignes, limite d'affichage de phpMyAdmin.
-- Chaque table est prefixee par `vite_gourmand_ecf` : le script ne depend pas de la
-- base courante, que phpMyAdmin change apres une requete sur information_schema.
-- ============================================================================
USE `vite_gourmand_ecf`;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ================================================ 1. NOMBRE DE LIGNES (22 tables)
-- Valeurs exactes juste apres 02_donnees.sql. Un ECART est normal si l'application
-- a deja cree des commandes, des comptes ou des avis.
SELECT 'roles' AS nom_table, COUNT(*) AS lignes, '3' AS attendu, IF(COUNT(*) = 3, 'OK', 'ECART') AS resultat FROM `vite_gourmand_ecf`.roles
UNION ALL
SELECT 'utilisateurs', COUNT(*), '6', IF(COUNT(*) = 6, 'OK', 'ECART') FROM `vite_gourmand_ecf`.utilisateurs
UNION ALL
SELECT 'themes', COUNT(*), '4', IF(COUNT(*) = 4, 'OK', 'ECART') FROM `vite_gourmand_ecf`.themes
UNION ALL
SELECT 'regimes', COUNT(*), '4', IF(COUNT(*) = 4, 'OK', 'ECART') FROM `vite_gourmand_ecf`.regimes
UNION ALL
SELECT 'menus', COUNT(*), '7', IF(COUNT(*) = 7, 'OK', 'ECART') FROM `vite_gourmand_ecf`.menus
UNION ALL
SELECT 'images_menu', COUNT(*), '9', IF(COUNT(*) = 9, 'OK', 'ECART') FROM `vite_gourmand_ecf`.images_menu
UNION ALL
SELECT 'plats', COUNT(*), '16', IF(COUNT(*) = 16, 'OK', 'ECART') FROM `vite_gourmand_ecf`.plats
UNION ALL
SELECT 'menu_plat', COUNT(*), '23', IF(COUNT(*) = 23, 'OK', 'ECART') FROM `vite_gourmand_ecf`.menu_plat
UNION ALL
SELECT 'allergenes', COUNT(*), '14', IF(COUNT(*) = 14, 'OK', 'ECART') FROM `vite_gourmand_ecf`.allergenes
UNION ALL
SELECT 'allergene_plat', COUNT(*), '36', IF(COUNT(*) = 36, 'OK', 'ECART') FROM `vite_gourmand_ecf`.allergene_plat
UNION ALL
SELECT 'horaires', COUNT(*), '7', IF(COUNT(*) = 7, 'OK', 'ECART') FROM `vite_gourmand_ecf`.horaires
UNION ALL
SELECT 'commandes', COUNT(*), '12', IF(COUNT(*) = 12, 'OK', 'ECART') FROM `vite_gourmand_ecf`.commandes
UNION ALL
SELECT 'historique_statuts', COUNT(*), '50', IF(COUNT(*) = 50, 'OK', 'ECART') FROM `vite_gourmand_ecf`.historique_statuts
UNION ALL
SELECT 'prets_materiel', COUNT(*), '2', IF(COUNT(*) = 2, 'OK', 'ECART') FROM `vite_gourmand_ecf`.prets_materiel
UNION ALL
SELECT 'paiements', COUNT(*), '12', IF(COUNT(*) = 12, 'OK', 'ECART') FROM `vite_gourmand_ecf`.paiements
UNION ALL
SELECT 'avis', COUNT(*), '4', IF(COUNT(*) = 4, 'OK', 'ECART') FROM `vite_gourmand_ecf`.avis
UNION ALL
SELECT 'password_reset_tokens', COUNT(*), 'variable', 'table technique Laravel' FROM `vite_gourmand_ecf`.password_reset_tokens
UNION ALL
SELECT 'sessions', COUNT(*), 'variable', 'table technique Laravel' FROM `vite_gourmand_ecf`.sessions
UNION ALL
SELECT 'cache', COUNT(*), 'variable', 'table technique Laravel' FROM `vite_gourmand_ecf`.cache
UNION ALL
SELECT 'cache_locks', COUNT(*), 'variable', 'table technique Laravel' FROM `vite_gourmand_ecf`.cache_locks
UNION ALL
SELECT 'jobs', COUNT(*), 'variable', 'table technique Laravel' FROM `vite_gourmand_ecf`.jobs
UNION ALL
SELECT 'failed_jobs', COUNT(*), 'variable', 'table technique Laravel' FROM `vite_gourmand_ecf`.failed_jobs;

-- ====================================================== 2. REJEU (IDEMPOTENCE)
-- 2a. Aucun doublon. historique_statuts est la table a surveiller : elle n'a pas de
--     cle unique metier, 02_donnees.sql supprime puis reinsere ses lignes de demo.
SELECT 'utilisateurs : e-mail en double' AS controle, COUNT(*) AS anomalies, IF(COUNT(*) = 0, 'OK', 'ECART') AS resultat
FROM (SELECT email FROM `vite_gourmand_ecf`.utilisateurs GROUP BY email HAVING COUNT(*) > 1) AS d
UNION ALL
SELECT 'menus : titre en double', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM (SELECT titre FROM `vite_gourmand_ecf`.menus GROUP BY titre HAVING COUNT(*) > 1) AS d
UNION ALL
SELECT 'commandes : reference en double', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM (SELECT reference FROM `vite_gourmand_ecf`.commandes GROUP BY reference HAVING COUNT(*) > 1) AS d
UNION ALL
SELECT 'historique_statuts : meme statut, meme date, meme commande', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM (SELECT commande_id FROM `vite_gourmand_ecf`.historique_statuts GROUP BY commande_id, statut, created_at HAVING COUNT(*) > 1) AS d
UNION ALL
SELECT 'prets_materiel : deux prets pour une commande', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM (SELECT commande_id FROM `vite_gourmand_ecf`.prets_materiel GROUP BY commande_id HAVING COUNT(*) > 1) AS d
UNION ALL
SELECT 'paiements : reference externe en double', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM (SELECT reference_externe FROM `vite_gourmand_ecf`.paiements GROUP BY fournisseur, reference_externe HAVING COUNT(*) > 1) AS d
UNION ALL
SELECT 'avis : deux avis pour une commande', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM (SELECT commande_id FROM `vite_gourmand_ecf`.avis GROUP BY commande_id HAVING COUNT(*) > 1) AS d;

-- 2b. Preuve du rejeu : notez ces empreintes, relancez 02_donnees.sql, puis ce script.
--     Si les empreintes sont identiques, le rejeu n'a rien ajoute ni change.
--     Les id de historique_statuts et les dates updated_at sont volontairement exclus.
SELECT 'utilisateurs' AS nom_table, COUNT(*) AS lignes,
       SUM(CRC32(CONCAT_WS('|', id, role_id, email, password, actif))) AS empreinte FROM `vite_gourmand_ecf`.utilisateurs
UNION ALL
SELECT 'menus', COUNT(*),
       SUM(CRC32(CONCAT_WS('|', id, theme_id, regime_id, titre, nb_personnes_minimum, prix_par_personne, stock_commandes, actif))) FROM `vite_gourmand_ecf`.menus
UNION ALL
SELECT 'plats', COUNT(*),
       SUM(CRC32(CONCAT_WS('|', id, nom, type, actif))) FROM `vite_gourmand_ecf`.plats
UNION ALL
SELECT 'menu_plat', COUNT(*),
       SUM(CRC32(CONCAT_WS('|', menu_id, plat_id))) FROM `vite_gourmand_ecf`.menu_plat
UNION ALL
SELECT 'allergene_plat', COUNT(*),
       SUM(CRC32(CONCAT_WS('|', plat_id, allergene_id))) FROM `vite_gourmand_ecf`.allergene_plat
UNION ALL
SELECT 'commandes', COUNT(*),
       SUM(CRC32(CONCAT_WS('|', id, reference, utilisateur_id, menu_id, statut, nombre_personnes, prix_menu, prix_livraison, total, created_at))) FROM `vite_gourmand_ecf`.commandes
UNION ALL
SELECT 'historique_statuts', COUNT(*),
       SUM(CRC32(CONCAT_WS('|', commande_id, IFNULL(utilisateur_id, 0), statut, created_at))) FROM `vite_gourmand_ecf`.historique_statuts
UNION ALL
SELECT 'prets_materiel', COUNT(*),
       SUM(CRC32(CONCAT_WS('|', id, commande_id, date_pret, IFNULL(date_limite_retour, '-'), IFNULL(date_retour, '-')))) FROM `vite_gourmand_ecf`.prets_materiel
UNION ALL
SELECT 'paiements', COUNT(*),
       SUM(CRC32(CONCAT_WS('|', id, commande_id, reference_externe, montant, statut))) FROM `vite_gourmand_ecf`.paiements
UNION ALL
SELECT 'avis', COUNT(*),
       SUM(CRC32(CONCAT_WS('|', id, commande_id, note, statut, commentaire))) FROM `vite_gourmand_ecf`.avis;

-- ================================================================ 3. STRUCTURE
-- 3a. Les objets attendus existent.
SELECT 'tables du schema' AS controle, COUNT(*) AS valeur, 22 AS attendu, IF(COUNT(*) = 22, 'OK', 'ECART') AS resultat
FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'vite_gourmand_ecf' AND TABLE_NAME IN (
        'roles', 'utilisateurs', 'themes', 'regimes', 'menus', 'images_menu',
        'plats', 'menu_plat', 'allergenes', 'allergene_plat', 'horaires',
        'commandes', 'historique_statuts', 'prets_materiel', 'paiements', 'avis',
        'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs',
        'failed_jobs')
UNION ALL
SELECT 'tables en InnoDB et utf8mb4_unicode_ci', COUNT(*), 22, IF(COUNT(*) = 22, 'OK', 'ECART')
FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'vite_gourmand_ecf' AND TABLE_NAME IN (
        'roles', 'utilisateurs', 'themes', 'regimes', 'menus', 'images_menu',
        'plats', 'menu_plat', 'allergenes', 'allergene_plat', 'horaires',
        'commandes', 'historique_statuts', 'prets_materiel', 'paiements', 'avis',
        'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs',
        'failed_jobs')
  AND ENGINE = 'InnoDB' AND TABLE_COLLATION = 'utf8mb4_unicode_ci'
UNION ALL
SELECT 'cles etrangeres (fk_...)', COUNT(*), 17, IF(COUNT(*) = 17, 'OK', 'ECART')
FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'vite_gourmand_ecf' AND CONSTRAINT_TYPE = 'FOREIGN KEY' AND CONSTRAINT_NAME LIKE 'fk\_%'
UNION ALL
SELECT 'contraintes CHECK (chk_...)', COUNT(*), 11, IF(COUNT(*) = 11, 'OK', 'ECART')
FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'vite_gourmand_ecf' AND CONSTRAINT_TYPE = 'CHECK' AND CONSTRAINT_NAME LIKE 'chk\_%'
UNION ALL
SELECT 'cles uniques (uq_...)', COUNT(*), 14, IF(COUNT(*) = 14, 'OK', 'ECART')
FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'vite_gourmand_ecf' AND CONSTRAINT_TYPE = 'UNIQUE' AND CONSTRAINT_NAME LIKE 'uq\_%'
UNION ALL
SELECT 'colonne calculee commandes.total', COUNT(*), 1, IF(COUNT(*) = 1, 'OK', 'ECART')
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'vite_gourmand_ecf'
  AND TABLE_NAME = 'commandes' AND COLUMN_NAME = 'total' AND EXTRA LIKE '%STORED GENERATED%'
UNION ALL
SELECT 'horaires sans cle etrangere', COUNT(*), 0, IF(COUNT(*) = 0, 'OK', 'ECART')
FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'vite_gourmand_ecf' AND TABLE_NAME = 'horaires' AND CONSTRAINT_TYPE = 'FOREIGN KEY';

-- 3b. Detail des 17 cles etrangeres et de leur regle de suppression.
SELECT TABLE_NAME AS table_fille, CONSTRAINT_NAME AS cle_etrangere,
       REFERENCED_TABLE_NAME AS table_mere, DELETE_RULE AS a_la_suppression
FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = 'vite_gourmand_ecf'
ORDER BY TABLE_NAME, CONSTRAINT_NAME;

-- 3c. Detail des 11 contraintes CHECK.
SELECT TABLE_NAME AS nom_table, CONSTRAINT_NAME AS contrainte
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = 'vite_gourmand_ecf' AND CONSTRAINT_TYPE = 'CHECK'
ORDER BY TABLE_NAME, CONSTRAINT_NAME;

-- 3d. Formule de la colonne calculee.
SELECT TABLE_NAME AS nom_table, COLUMN_NAME AS colonne, EXTRA AS genre, GENERATION_EXPRESSION AS formule
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'vite_gourmand_ecf' AND TABLE_NAME = 'commandes' AND COLUMN_NAME = 'total';

-- =========================================== 4. LIGNES ORPHELINES (17 relations)
-- Les colonnes facultatives (annulee_par, utilisateur_id, modere_par) peuvent etre NULL.
SELECT 'utilisateurs.role_id -> roles' AS controle, COUNT(*) AS anomalies, IF(COUNT(*) = 0, 'OK', 'ECART') AS resultat
FROM `vite_gourmand_ecf`.utilisateurs AS f LEFT JOIN `vite_gourmand_ecf`.roles AS m ON m.id = f.role_id WHERE m.id IS NULL
UNION ALL
SELECT 'menus.theme_id -> themes', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.menus AS f LEFT JOIN `vite_gourmand_ecf`.themes AS m ON m.id = f.theme_id WHERE m.id IS NULL
UNION ALL
SELECT 'menus.regime_id -> regimes', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.menus AS f LEFT JOIN `vite_gourmand_ecf`.regimes AS m ON m.id = f.regime_id WHERE m.id IS NULL
UNION ALL
SELECT 'images_menu.menu_id -> menus', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.images_menu AS f LEFT JOIN `vite_gourmand_ecf`.menus AS m ON m.id = f.menu_id WHERE m.id IS NULL
UNION ALL
SELECT 'menu_plat.menu_id -> menus', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.menu_plat AS f LEFT JOIN `vite_gourmand_ecf`.menus AS m ON m.id = f.menu_id WHERE m.id IS NULL
UNION ALL
SELECT 'menu_plat.plat_id -> plats', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.menu_plat AS f LEFT JOIN `vite_gourmand_ecf`.plats AS m ON m.id = f.plat_id WHERE m.id IS NULL
UNION ALL
SELECT 'allergene_plat.allergene_id -> allergenes', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.allergene_plat AS f LEFT JOIN `vite_gourmand_ecf`.allergenes AS m ON m.id = f.allergene_id WHERE m.id IS NULL
UNION ALL
SELECT 'allergene_plat.plat_id -> plats', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.allergene_plat AS f LEFT JOIN `vite_gourmand_ecf`.plats AS m ON m.id = f.plat_id WHERE m.id IS NULL
UNION ALL
SELECT 'commandes.utilisateur_id -> utilisateurs', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes AS f LEFT JOIN `vite_gourmand_ecf`.utilisateurs AS m ON m.id = f.utilisateur_id WHERE m.id IS NULL
UNION ALL
SELECT 'commandes.menu_id -> menus', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes AS f LEFT JOIN `vite_gourmand_ecf`.menus AS m ON m.id = f.menu_id WHERE m.id IS NULL
UNION ALL
SELECT 'commandes.annulee_par -> utilisateurs', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes AS f LEFT JOIN `vite_gourmand_ecf`.utilisateurs AS m ON m.id = f.annulee_par WHERE m.id IS NULL AND f.annulee_par IS NOT NULL
UNION ALL
SELECT 'historique_statuts.commande_id -> commandes', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.historique_statuts AS f LEFT JOIN `vite_gourmand_ecf`.commandes AS m ON m.id = f.commande_id WHERE m.id IS NULL
UNION ALL
SELECT 'historique_statuts.utilisateur_id -> utilisateurs', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.historique_statuts AS f LEFT JOIN `vite_gourmand_ecf`.utilisateurs AS m ON m.id = f.utilisateur_id WHERE m.id IS NULL AND f.utilisateur_id IS NOT NULL
UNION ALL
SELECT 'prets_materiel.commande_id -> commandes', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.prets_materiel AS f LEFT JOIN `vite_gourmand_ecf`.commandes AS m ON m.id = f.commande_id WHERE m.id IS NULL
UNION ALL
SELECT 'paiements.commande_id -> commandes', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.paiements AS f LEFT JOIN `vite_gourmand_ecf`.commandes AS m ON m.id = f.commande_id WHERE m.id IS NULL
UNION ALL
SELECT 'avis.commande_id -> commandes', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.avis AS f LEFT JOIN `vite_gourmand_ecf`.commandes AS m ON m.id = f.commande_id WHERE m.id IS NULL
UNION ALL
SELECT 'avis.modere_par -> utilisateurs', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.avis AS f LEFT JOIN `vite_gourmand_ecf`.utilisateurs AS m ON m.id = f.modere_par WHERE m.id IS NULL AND f.modere_par IS NOT NULL;

-- ============================================================ 5. REGLES METIER
-- Chaque compteur d'anomalies doit valoir 0.
SELECT 'commandes : total different de prix_menu + prix_livraison' AS controle, COUNT(*) AS anomalies, IF(COUNT(*) = 0, 'OK', 'ECART') AS resultat
FROM `vite_gourmand_ecf`.commandes WHERE total <> prix_menu + prix_livraison OR total IS NULL
UNION ALL
SELECT 'commandes : prix_menu incoherent', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes
WHERE prix_menu <> ROUND(prix_unitaire * nombre_personnes * (100 - taux_remise) / 100, 2)
UNION ALL
SELECT 'commandes : remise differente de la regle minimum + 5', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes AS c INNER JOIN `vite_gourmand_ecf`.menus AS m ON m.id = c.menu_id
WHERE c.taux_remise <> IF(c.nombre_personnes >= m.nb_personnes_minimum + 5, 10, 0)
UNION ALL
SELECT 'commandes : livraison hors Bordeaux differente de 5 + 0,59 par km', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes
WHERE distance_km > 0 AND prix_livraison <> ROUND(5 + 0.59 * distance_km, 2)
UNION ALL
SELECT 'commandes : livraison a Bordeaux non uniforme (5,00 ou 0,00)', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes
WHERE distance_km = 0 AND prix_livraison NOT IN (0, 5)
UNION ALL
SELECT 'commandes : moins de personnes que le minimum du menu', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes AS c INNER JOIN `vite_gourmand_ecf`.menus AS m ON m.id = c.menu_id
WHERE c.nombre_personnes < m.nb_personnes_minimum
UNION ALL
SELECT 'commandes : annulee sans motif ou sans auteur', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes
WHERE statut = 'annulee' AND (motif_annulation IS NULL OR annulee_par IS NULL)
UNION ALL
SELECT 'commandes : annulee par l''equipe sans mode de contact', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes AS c INNER JOIN `vite_gourmand_ecf`.utilisateurs AS u ON u.id = c.annulee_par
INNER JOIN `vite_gourmand_ecf`.roles AS r ON r.id = u.role_id
WHERE r.code <> 'utilisateur' AND c.mode_contact_annulation IS NULL
UNION ALL
SELECT 'historique_statuts : dernier statut different de la commande', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes AS c
WHERE NOT (c.statut <=> (SELECT h.statut FROM `vite_gourmand_ecf`.historique_statuts AS h WHERE h.commande_id = c.id
                         ORDER BY h.created_at DESC, h.id DESC LIMIT 1))
UNION ALL
SELECT 'historique_statuts : premier statut different de en_attente', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes AS c
WHERE NOT ('en_attente' <=> (SELECT h.statut FROM `vite_gourmand_ecf`.historique_statuts AS h WHERE h.commande_id = c.id
                             ORDER BY h.created_at, h.id LIMIT 1))
UNION ALL
SELECT 'prets_materiel : retour attendu sans pret ou sans date limite', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes AS c LEFT JOIN `vite_gourmand_ecf`.prets_materiel AS p ON p.commande_id = c.id
WHERE c.statut = 'attente_retour_materiel' AND p.date_limite_retour IS NULL
UNION ALL
SELECT 'prets_materiel : commande terminee sans retour ni penalite', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.commandes AS c INNER JOIN `vite_gourmand_ecf`.prets_materiel AS p ON p.commande_id = c.id
WHERE c.statut = 'terminee' AND p.date_retour IS NULL AND p.penalite_due_le IS NULL
UNION ALL
SELECT 'prets_materiel : penalite differente de 600 euros', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.prets_materiel WHERE montant_penalite <> 600
UNION ALL
SELECT 'paiements : montant different du total de la commande', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.paiements AS p INNER JOIN `vite_gourmand_ecf`.commandes AS c ON c.id = p.commande_id
WHERE p.montant <> c.total
UNION ALL
SELECT 'paiements : paye sans date de paiement', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.paiements WHERE statut = 'paye' AND paye_le IS NULL
UNION ALL
SELECT 'avis : commande non terminee', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.avis AS a INNER JOIN `vite_gourmand_ecf`.commandes AS c ON c.id = a.commande_id
WHERE c.statut <> 'terminee'
UNION ALL
SELECT 'avis : publie ou refuse sans moderateur', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.avis
WHERE statut <> 'en_attente' AND (modere_par IS NULL OR modere_le IS NULL)
UNION ALL
SELECT 'utilisateurs : mot de passe non hache en bcrypt', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.utilisateurs
WHERE password NOT LIKE '$2y$%' OR CHAR_LENGTH(password) <> 60
UNION ALL
SELECT 'roles : code inattendu', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM `vite_gourmand_ecf`.roles WHERE code NOT IN ('administrateur', 'employe', 'utilisateur');

-- ======================================= 6. CHIFFRE D'AFFAIRES (a comparer a MongoDB)
-- Hors livraison et hors commandes annulees, du 1er octobre au 31 decembre 2026.
SELECT m.titre, COUNT(c.id) AS nb_commandes, SUM(c.prix_menu) AS chiffre_affaires
FROM `vite_gourmand_ecf`.commandes AS c
INNER JOIN `vite_gourmand_ecf`.menus AS m ON m.id = c.menu_id
WHERE c.created_at >= '2026-10-01' AND c.created_at < '2027-01-01' AND c.statut <> 'annulee'
GROUP BY m.id, m.titre
ORDER BY chiffre_affaires DESC;

SELECT COUNT(*) AS nb_commandes, SUM(prix_menu) AS chiffre_affaires,
       IF(COUNT(*) = 10 AND SUM(prix_menu) = 3194.40, 'OK', 'ECART') AS resultat
FROM `vite_gourmand_ecf`.commandes
WHERE created_at >= '2026-10-01' AND created_at < '2027-01-01' AND statut <> 'annulee';

-- =========================================================== 7. COMPTES ET DROITS
-- 7a. Les 4 comptes existent, avec exactement les droits de 03_utilisateur.sql.
SELECT '''vg_app''@''localhost''' AS compte,
       IF((SELECT COUNT(*) FROM information_schema.USER_PRIVILEGES
           WHERE GRANTEE = '''vg_app''@''localhost''') > 0, 'oui', 'NON') AS existe,
       GROUP_CONCAT(PRIVILEGE_TYPE ORDER BY PRIVILEGE_TYPE SEPARATOR ', ') AS droits_sur_la_base,
       IF(GROUP_CONCAT(PRIVILEGE_TYPE ORDER BY PRIVILEGE_TYPE SEPARATOR ', ')
          = 'DELETE, INSERT, SELECT, UPDATE', 'OK', 'ECART') AS resultat
FROM information_schema.SCHEMA_PRIVILEGES
WHERE GRANTEE = '''vg_app''@''localhost'''
  AND REPLACE(TABLE_SCHEMA, CHAR(92 USING utf8mb4), '') = 'vite_gourmand_ecf'
UNION ALL
SELECT '''vg_app''@''127.0.0.1''',
       IF((SELECT COUNT(*) FROM information_schema.USER_PRIVILEGES
           WHERE GRANTEE = '''vg_app''@''127.0.0.1''') > 0, 'oui', 'NON'),
       GROUP_CONCAT(PRIVILEGE_TYPE ORDER BY PRIVILEGE_TYPE SEPARATOR ', '),
       IF(GROUP_CONCAT(PRIVILEGE_TYPE ORDER BY PRIVILEGE_TYPE SEPARATOR ', ')
          = 'DELETE, INSERT, SELECT, UPDATE', 'OK', 'ECART')
FROM information_schema.SCHEMA_PRIVILEGES
WHERE GRANTEE = '''vg_app''@''127.0.0.1'''
  AND REPLACE(TABLE_SCHEMA, CHAR(92 USING utf8mb4), '') = 'vite_gourmand_ecf'
UNION ALL
SELECT '''vg_migration''@''localhost''',
       IF((SELECT COUNT(*) FROM information_schema.USER_PRIVILEGES
           WHERE GRANTEE = '''vg_migration''@''localhost''') > 0, 'oui', 'NON'),
       GROUP_CONCAT(PRIVILEGE_TYPE ORDER BY PRIVILEGE_TYPE SEPARATOR ', '),
       IF(GROUP_CONCAT(PRIVILEGE_TYPE ORDER BY PRIVILEGE_TYPE SEPARATOR ', ')
          = 'ALTER, CREATE, DELETE, INDEX, INSERT, REFERENCES, SELECT, UPDATE', 'OK', 'ECART')
FROM information_schema.SCHEMA_PRIVILEGES
WHERE GRANTEE = '''vg_migration''@''localhost'''
  AND REPLACE(TABLE_SCHEMA, CHAR(92 USING utf8mb4), '') = 'vite_gourmand_ecf'
UNION ALL
SELECT '''vg_migration''@''127.0.0.1''',
       IF((SELECT COUNT(*) FROM information_schema.USER_PRIVILEGES
           WHERE GRANTEE = '''vg_migration''@''127.0.0.1''') > 0, 'oui', 'NON'),
       GROUP_CONCAT(PRIVILEGE_TYPE ORDER BY PRIVILEGE_TYPE SEPARATOR ', '),
       IF(GROUP_CONCAT(PRIVILEGE_TYPE ORDER BY PRIVILEGE_TYPE SEPARATOR ', ')
          = 'ALTER, CREATE, DELETE, INDEX, INSERT, REFERENCES, SELECT, UPDATE', 'OK', 'ECART')
FROM information_schema.SCHEMA_PRIVILEGES
WHERE GRANTEE = '''vg_migration''@''127.0.0.1'''
  AND REPLACE(TABLE_SCHEMA, CHAR(92 USING utf8mb4), '') = 'vite_gourmand_ecf';

-- 7b. Aucun droit en trop : ni droit global, ni acces a une autre base.
SELECT 'droit global autre que USAGE' AS controle, COUNT(*) AS anomalies, IF(COUNT(*) = 0, 'OK', 'ECART') AS resultat
FROM information_schema.USER_PRIVILEGES
WHERE PRIVILEGE_TYPE <> 'USAGE'
  AND GRANTEE IN ('''vg_app''@''localhost''', '''vg_app''@''127.0.0.1''',
                   '''vg_migration''@''localhost''', '''vg_migration''@''127.0.0.1''')
UNION ALL
SELECT 'droit sur une autre base', COUNT(*), IF(COUNT(*) = 0, 'OK', 'ECART')
FROM information_schema.SCHEMA_PRIVILEGES
WHERE REPLACE(TABLE_SCHEMA, CHAR(92 USING utf8mb4), '') <> 'vite_gourmand_ecf'
  AND GRANTEE IN ('''vg_app''@''localhost''', '''vg_app''@''127.0.0.1''',
                   '''vg_migration''@''localhost''', '''vg_migration''@''127.0.0.1''');

-- 7c. Droits tels que MySQL les affiche. Ces requetes sont a la fin, car un compte
--     absent provoque l'erreur 1141 et arrete le script.
--     CAPTURE : sous MariaDB, masquez l'empreinte apres IDENTIFIED BY PASSWORD.
SHOW GRANTS FOR 'vg_app'@'localhost';
SHOW GRANTS FOR 'vg_app'@'127.0.0.1';
SHOW GRANTS FOR 'vg_migration'@'localhost';
SHOW GRANTS FOR 'vg_migration'@'127.0.0.1';
