-- ============================================================================
-- Vite & Gourmand - 03_utilisateur.sql
-- Deux comptes MySQL au moindre privilege. A executer avec un compte administrateur
-- local (phpMyAdmin). L'application n'utilise jamais root.
--
-- NE PAS ECRIRE LES VRAIS MOTS DE PASSE DANS CE FICHIER : il est versionne.
-- Collez le script dans l'onglet SQL de phpMyAdmin et remplacez-y les 4 textes
-- A_REMPLACER_..., puis reportez les memes valeurs dans votre fichier .env.
--
-- Chaque compte existe pour 'localhost' et '127.0.0.1' : MySQL les distingue.
-- Le _ est un joker dans GRANT, d'ou l'ecriture \_ dans le nom de la base.
-- ============================================================================

-- 1. Compte de l'application : lire et ecrire des donnees, rien d'autre.
CREATE USER IF NOT EXISTS 'vg_app'@'localhost' IDENTIFIED BY 'A_REMPLACER_APP';
CREATE USER IF NOT EXISTS 'vg_app'@'127.0.0.1' IDENTIFIED BY 'A_REMPLACER_APP';
GRANT SELECT, INSERT, UPDATE, DELETE
    ON `vite\_gourmand\_ecf`.* TO 'vg_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE
    ON `vite\_gourmand\_ecf`.* TO 'vg_app'@'127.0.0.1';

-- 2. Compte des migrations ponctuelles : peut faire evoluer la structure, mais
--    pas la detruire (pas de DROP, donc migrate:fresh est refuse par la base).
CREATE USER IF NOT EXISTS 'vg_migration'@'localhost' IDENTIFIED BY 'A_REMPLACER_MIGRATION';
CREATE USER IF NOT EXISTS 'vg_migration'@'127.0.0.1' IDENTIFIED BY 'A_REMPLACER_MIGRATION';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
    ON `vite\_gourmand\_ecf`.* TO 'vg_migration'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
    ON `vite\_gourmand\_ecf`.* TO 'vg_migration'@'127.0.0.1';

-- 3. Controle visuel des droits accordes.
SHOW GRANTS FOR 'vg_app'@'localhost';
SHOW GRANTS FOR 'vg_migration'@'localhost';
