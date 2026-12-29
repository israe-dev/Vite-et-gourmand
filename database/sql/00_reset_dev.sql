-- ============================================================================
-- Vite & Gourmand - 00_reset_dev.sql
-- DEVELOPPEMENT UNIQUEMENT : efface TOUTES les tables du projet et leurs donnees.
-- Ce script n'est jamais necessaire pour installer le projet.
-- A lancer volontairement avec un compte administrateur local, apres sauvegarde.
-- ============================================================================
USE `vite_gourmand_ecf`;

-- Ordre inverse des dependances : aucune cle etrangere n'a besoin d'etre desactivee.
DROP TABLE IF EXISTS avis, paiements, prets_materiel, historique_statuts, commandes;
DROP TABLE IF EXISTS allergene_plat, menu_plat, images_menu, menus, plats;
DROP TABLE IF EXISTS allergenes, regimes, themes, horaires;
DROP TABLE IF EXISTS utilisateurs, roles;
DROP TABLE IF EXISTS failed_jobs, jobs, cache_locks, cache, sessions, password_reset_tokens;
DROP TABLE IF EXISTS migrations;
