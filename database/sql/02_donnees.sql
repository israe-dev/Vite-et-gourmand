-- ============================================================================
-- Vite & Gourmand - 02_donnees.sql
-- Jeu de donnees de demonstration : personnes, adresses et commandes fictives.
-- Rejouable : les lignes de demonstration (memes id) sont remises a leur valeur
-- d'origine, sans doublon. Les lignes creees par l'application ne sont pas effacees.
-- Mots de passe : hash bcrypt (cout 12) uniquement.
-- ============================================================================
USE `vite_gourmand_ecf`;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 1;

-- ARBITRAGE : frais de livraison dans Bordeaux. Mettre 0.00 si la livraison y est
-- gratuite, puis relancer ce script (et le seeder MongoDB).
SET @livraison_bordeaux = 5.00;
-- Hors Bordeaux : 5 EUR + 0,59 EUR par kilometre.
SET @livraison_fixe = 5.00;
SET @livraison_km   = 0.59;

START TRANSACTION;

-- 1. Roles (pas de role visiteur : un visiteur n'a pas de compte)
INSERT INTO roles (id, code, libelle) VALUES
    (1, 'administrateur', 'Administrateur'),
    (2, 'employe', 'Employé'),
    (3, 'utilisateur', 'Utilisateur')
ON DUPLICATE KEY UPDATE
    code = VALUES(code),
    libelle = VALUES(libelle);

-- 2. Comptes de demonstration (le compte 3 est un employe desactive)
INSERT INTO utilisateurs (id, role_id, nom, prenom, email, password, telephone, adresse, code_postal, ville, actif) VALUES
    (1, 1, 'Martin', 'José', 'jose.admin@example.com', '$2y$12$j0ja6Fh5AnoQ1gF2oEqSL./yigSMwCcC6ZNXXjlkVJNN/GKhLoBK6', '0600000001', '1 place de la Démo', '33000', 'Bordeaux', 1),
    (2, 2, 'Petit', 'Karim', 'karim.employe@example.com', '$2y$12$AO5URwg/9NgIcScxV5MO3eMiFlZdI2cT4NF1y3RsEFqGxMOVd/pKe', '0600000002', NULL, NULL, NULL, 1),
    (3, 2, 'Roux', 'Lina', 'lina.ancienne@example.com', '$2y$12$AO5URwg/9NgIcScxV5MO3eMiFlZdI2cT4NF1y3RsEFqGxMOVd/pKe', NULL, NULL, NULL, NULL, 0),
    (4, 3, 'Durand', 'Camille', 'camille.client@example.com', '$2y$12$J/lontko5kDAKVGqbONg3.ZI1k0OK/0ebe3hQEsuOAo6KjW9bvifu', '0600000004', '12 rue des Exemples', '33000', 'Bordeaux', 1),
    (5, 3, 'Leroy', 'Nadia', 'nadia.client@example.com', '$2y$12$J/lontko5kDAKVGqbONg3.ZI1k0OK/0ebe3hQEsuOAo6KjW9bvifu', '0600000005', '8 avenue du Test', '33700', 'Mérignac', 1),
    (6, 3, 'Moreau', 'Hugo', 'hugo.client@example.com', '$2y$12$J/lontko5kDAKVGqbONg3.ZI1k0OK/0ebe3hQEsuOAo6KjW9bvifu', '0600000006', '3 impasse Fictive', '33500', 'Libourne', 1)
ON DUPLICATE KEY UPDATE
    role_id = VALUES(role_id),
    nom = VALUES(nom),
    prenom = VALUES(prenom),
    email = VALUES(email),
    password = VALUES(password),
    telephone = VALUES(telephone),
    adresse = VALUES(adresse),
    code_postal = VALUES(code_postal),
    ville = VALUES(ville),
    actif = VALUES(actif);

-- 3. Catalogue
INSERT INTO themes (id, libelle) VALUES
    (1, 'Noël'),
    (2, 'Pâques'),
    (3, 'Classique'),
    (4, 'Évènement')
ON DUPLICATE KEY UPDATE
    libelle = VALUES(libelle);

INSERT INTO regimes (id, libelle) VALUES
    (1, 'Classique'),
    (2, 'Végétarien'),
    (3, 'Vegan'),
    (4, 'Sans gluten')
ON DUPLICATE KEY UPDATE
    libelle = VALUES(libelle);

-- Les 14 allergenes a declaration obligatoire (reglement UE 1169/2011, annexe II)
INSERT INTO allergenes (id, libelle) VALUES
    (1, 'Gluten'),
    (2, 'Crustacés'),
    (3, 'Œufs'),
    (4, 'Poissons'),
    (5, 'Arachides'),
    (6, 'Soja'),
    (7, 'Lait'),
    (8, 'Fruits à coque'),
    (9, 'Céleri'),
    (10, 'Moutarde'),
    (11, 'Graines de sésame'),
    (12, 'Sulfites'),
    (13, 'Lupin'),
    (14, 'Mollusques')
ON DUPLICATE KEY UPDATE
    libelle = VALUES(libelle);

-- 1 = lundi (ferme) ... 7 = dimanche
INSERT INTO horaires (id, jour, heure_ouverture, heure_fermeture) VALUES
    (1, 1, NULL, NULL),
    (2, 2, '09:00:00', '18:00:00'),
    (3, 3, '09:00:00', '18:00:00'),
    (4, 4, '09:00:00', '18:00:00'),
    (5, 5, '09:00:00', '18:00:00'),
    (6, 6, '09:00:00', '19:00:00'),
    (7, 7, '09:00:00', '13:00:00')
ON DUPLICATE KEY UPDATE
    jour = VALUES(jour),
    heure_ouverture = VALUES(heure_ouverture),
    heure_fermeture = VALUES(heure_fermeture);

-- stock_commandes = nombre de commandes encore possibles
INSERT INTO menus (id, theme_id, regime_id, titre, description, conditions, nb_personnes_minimum, prix_par_personne, delai_commande_jours, stock_commandes, actif) VALUES
    (1, 1, 1, 'Menu Noël en Famille', 'Un repas de fête traditionnel, du saumon fumé à la bûche.', 'À commander au moins 14 jours avant la prestation. Conserver au réfrigérateur entre 0 et 4 °C et consommer sous 48 h.', 6, 32.00, 14, 8, 1),
    (2, 1, 3, 'Menu Noël Végétal', 'Une table de fête entièrement végétale.', 'À commander au moins 14 jours avant la prestation. Conserver entre 0 et 4 °C.', 4, 28.50, 14, 5, 1),
    (3, 2, 1, 'Menu de Pâques', 'Agneau de sept heures et douceurs de printemps.', 'À commander au moins 10 jours avant la prestation. Réchauffer 30 minutes à 150 °C.', 6, 30.00, 10, 10, 1),
    (4, 3, 1, 'Menu Terroir Bordelais', 'Les classiques de la région, simples et généreux.', 'À commander au moins 3 jours avant la prestation. Conserver entre 0 et 4 °C.', 4, 24.00, 3, 15, 1),
    (5, 3, 2, 'Menu Jardin de Saison', 'Une cuisine végétarienne au fil du marché.', 'À commander au moins 3 jours avant la prestation. Conserver entre 0 et 4 °C.', 2, 21.00, 3, 12, 1),
    (6, 4, 4, 'Menu Réception Prestige', 'Pour les mariages et réceptions, avec prêt de vaisselle.', 'À commander au moins 21 jours avant la prestation. Matériel prêté à rendre sous 10 jours ouvrés, sinon 600 € de frais.', 20, 45.00, 21, 3, 1),
    (7, 3, 1, 'Menu Brasserie (ancienne carte)', 'Menu retiré du catalogue, conservé pour les commandes passées.', 'Menu retiré de la vente.', 4, 19.00, 3, 0, 0)
ON DUPLICATE KEY UPDATE
    theme_id = VALUES(theme_id),
    regime_id = VALUES(regime_id),
    titre = VALUES(titre),
    description = VALUES(description),
    conditions = VALUES(conditions),
    nb_personnes_minimum = VALUES(nb_personnes_minimum),
    prix_par_personne = VALUES(prix_par_personne),
    delai_commande_jours = VALUES(delai_commande_jours),
    stock_commandes = VALUES(stock_commandes),
    actif = VALUES(actif);

INSERT INTO images_menu (id, menu_id, chemin, texte_alternatif, ordre) VALUES
    (1, 1, 'images/menus/noel-famille-1.jpg', 'Table de Noël dressée avec saumon fumé et chapon', 1),
    (2, 1, 'images/menus/noel-famille-2.jpg', 'Bûche de Noël au chocolat', 2),
    (3, 2, 'images/menus/noel-vegetal-1.jpg', 'Rôti végétal aux noix sur un plat de fête', 1),
    (4, 3, 'images/menus/paques-1.jpg', 'Gigot d''agneau et légumes de printemps', 1),
    (5, 4, 'images/menus/terroir-1.jpg', 'Entrecôte sauce bordelaise et pommes de terre', 1),
    (6, 4, 'images/menus/terroir-2.jpg', 'Canelés dorés sur une assiette', 2),
    (7, 5, 'images/menus/jardin-1.jpg', 'Assiette de légumes de saison rôtis', 1),
    (8, 6, 'images/menus/prestige-1.jpg', 'Buffet de réception avec vaisselle blanche', 1),
    (9, 7, 'images/menus/brasserie-1.jpg', 'Plat du jour servi en brasserie', 1)
ON DUPLICATE KEY UPDATE
    menu_id = VALUES(menu_id),
    chemin = VALUES(chemin),
    texte_alternatif = VALUES(texte_alternatif),
    ordre = VALUES(ordre);

INSERT INTO plats (id, nom, type, description, photo, actif) VALUES
    (1, 'Saumon fumé et blinis', 'entree', 'Saumon fumé, crème citronnée, blinis.', NULL, 1),
    (2, 'Velouté de potimarron', 'entree', 'Velouté à la boisson de soja et graines de courge.', NULL, 1),
    (3, 'Œufs mimosa aux herbes', 'entree', 'Œufs, mayonnaise maison, herbes fraîches.', NULL, 1),
    (4, 'Salade landaise', 'entree', 'Gésiers confits, noix, vinaigrette à la moutarde.', NULL, 1),
    (5, 'Tartare de betterave', 'entree', 'Betterave, câpres et vinaigre de cidre.', NULL, 1),
    (6, 'Chapon farci aux marrons', 'plat', 'Chapon, farce aux marrons, jus réduit.', NULL, 1),
    (7, 'Rôti végétal aux noix', 'plat', 'Lentilles, noix et champignons.', NULL, 1),
    (8, 'Agneau de sept heures', 'plat', 'Agneau confit, légumes de printemps.', NULL, 1),
    (9, 'Entrecôte sauce bordelaise', 'plat', 'Entrecôte, sauce au vin, pommes de terre.', NULL, 1),
    (10, 'Risotto aux légumes de saison', 'plat', 'Riz crémeux, légumes rôtis, parmesan.', NULL, 1),
    (11, 'Filet de bar et purée fine', 'plat', 'Bar rôti, purée de pommes de terre.', NULL, 1),
    (12, 'Bûche au chocolat', 'dessert', 'Biscuit, ganache au chocolat.', NULL, 1),
    (13, 'Poire pochée aux épices', 'dessert', 'Poire, sirop épicé, sans produit animal.', NULL, 1),
    (14, 'Nid de Pâques', 'dessert', 'Biscuit roulé praliné.', NULL, 1),
    (15, 'Canelés de Bordeaux', 'dessert', 'Canelés vanille et rhum.', NULL, 1),
    (16, 'Mousse au chocolat', 'dessert', 'Mousse légère au chocolat noir.', NULL, 1)
ON DUPLICATE KEY UPDATE
    nom = VALUES(nom),
    type = VALUES(type),
    description = VALUES(description),
    photo = VALUES(photo),
    actif = VALUES(actif);

-- Un plat peut appartenir a plusieurs menus
INSERT INTO menu_plat (menu_id, plat_id) VALUES
    (1, 1),
    (1, 6),
    (1, 12),
    (2, 2),
    (2, 7),
    (2, 13),
    (3, 3),
    (3, 8),
    (3, 14),
    (4, 4),
    (4, 9),
    (4, 15),
    (5, 5),
    (5, 10),
    (5, 13),
    (5, 16),
    (6, 5),
    (6, 4),
    (6, 11),
    (6, 16),
    (7, 3),
    (7, 9),
    (7, 16)
ON DUPLICATE KEY UPDATE menu_id = VALUES(menu_id);

INSERT INTO allergene_plat (plat_id, allergene_id) VALUES
    (1, 1),
    (1, 3),
    (1, 4),
    (1, 7),
    (2, 6),
    (3, 3),
    (3, 10),
    (4, 8),
    (4, 10),
    (4, 12),
    (5, 12),
    (6, 1),
    (6, 7),
    (6, 9),
    (7, 8),
    (7, 9),
    (8, 9),
    (8, 12),
    (9, 9),
    (9, 12),
    (10, 7),
    (10, 9),
    (11, 4),
    (11, 7),
    (12, 1),
    (12, 3),
    (12, 7),
    (14, 1),
    (14, 3),
    (14, 7),
    (14, 8),
    (15, 1),
    (15, 3),
    (15, 7),
    (16, 3),
    (16, 7)
ON DUPLICATE KEY UPDATE plat_id = VALUES(plat_id);

-- 4. Commandes : prix figes, remise de 10 % des (minimum du menu + 5) personnes.
-- La colonne total est calculee par la base : elle n'est donc pas inseree.
INSERT INTO commandes (id, reference, utilisateur_id, menu_id, statut, nombre_personnes, date_prestation, heure_livraison, adresse_livraison, code_postal_livraison, ville_livraison, distance_km, prix_unitaire, taux_remise, prix_menu, prix_livraison, motif_annulation, mode_contact_annulation, annulee_par, created_at) VALUES
    (1, 'VG-2026-0001', 4, 4, 'terminee', 4, '2026-10-10', '12:00:00', '12 rue des Exemples', '33000', 'Bordeaux', 0.00, 24.00, 0.00, 96.00, @livraison_bordeaux, NULL, NULL, NULL, '2026-10-02 10:15:00'),
    (2, 'VG-2026-0002', 5, 5, 'terminee', 8, '2026-10-20', '19:30:00', '8 avenue du Test', '33700', 'Mérignac', 9.40, 21.00, 10.00, 151.20, ROUND(@livraison_fixe + 9.40 * @livraison_km, 2), NULL, NULL, NULL, '2026-10-12 18:40:00'),
    (3, 'VG-2026-0003', 6, 6, 'terminee', 25, '2026-11-14', '11:00:00', '3 impasse Fictive', '33500', 'Libourne', 38.20, 45.00, 10.00, 1012.50, ROUND(@livraison_fixe + 38.20 * @livraison_km, 2), NULL, NULL, NULL, '2026-10-15 09:05:00'),
    (4, 'VG-2026-0004', 4, 7, 'terminee', 9, '2026-11-12', '12:30:00', '12 rue des Exemples', '33000', 'Bordeaux', 0.00, 19.00, 10.00, 153.90, @livraison_bordeaux, NULL, NULL, NULL, '2026-11-03 14:20:00'),
    (5, 'VG-2026-0005', 5, 4, 'annulee', 6, '2026-11-21', '12:00:00', '8 avenue du Test', '33700', 'Mérignac', 9.40, 24.00, 0.00, 144.00, ROUND(@livraison_fixe + 9.40 * @livraison_km, 2), 'Client joint : évènement reporté.', 'gsm', 2, '2026-11-10 11:00:00'),
    (6, 'VG-2026-0006', 4, 6, 'attente_retour_materiel', 20, '2026-12-18', '18:00:00', '12 rue des Exemples', '33000', 'Bordeaux', 0.00, 45.00, 0.00, 900.00, @livraison_bordeaux, NULL, NULL, NULL, '2026-11-20 16:30:00'),
    (7, 'VG-2026-0007', 6, 1, 'livree', 11, '2026-12-24', '17:00:00', '3 impasse Fictive', '33500', 'Libourne', 38.20, 32.00, 10.00, 316.80, ROUND(@livraison_fixe + 38.20 * @livraison_km, 2), NULL, NULL, NULL, '2026-12-05 09:45:00'),
    (8, 'VG-2026-0008', 5, 1, 'en_cours_livraison', 6, '2026-12-26', '11:30:00', '8 avenue du Test', '33700', 'Mérignac', 9.40, 32.00, 0.00, 192.00, ROUND(@livraison_fixe + 9.40 * @livraison_km, 2), NULL, NULL, NULL, '2026-12-10 20:10:00'),
    (9, 'VG-2026-0009', 4, 2, 'en_preparation', 4, '2026-12-29', '12:00:00', '12 rue des Exemples', '33000', 'Bordeaux', 0.00, 28.50, 0.00, 114.00, @livraison_bordeaux, NULL, NULL, NULL, '2026-12-14 08:55:00'),
    (10, 'VG-2026-0010', 6, 4, 'acceptee', 10, '2027-01-09', '12:00:00', '3 impasse Fictive', '33500', 'Libourne', 38.20, 24.00, 10.00, 216.00, ROUND(@livraison_fixe + 38.20 * @livraison_km, 2), NULL, NULL, NULL, '2026-12-20 13:25:00'),
    (11, 'VG-2026-0011', 5, 5, 'en_attente', 2, '2027-01-15', '19:00:00', '8 avenue du Test', '33700', 'Mérignac', 9.40, 21.00, 0.00, 42.00, ROUND(@livraison_fixe + 9.40 * @livraison_km, 2), NULL, NULL, NULL, '2026-12-23 19:00:00'),
    (12, 'VG-2026-0012', 4, 5, 'annulee', 3, '2027-01-05', '12:00:00', '12 rue des Exemples', '33000', 'Bordeaux', 0.00, 21.00, 0.00, 63.00, @livraison_bordeaux, 'Annulée par le client avant acceptation.', NULL, 4, '2026-12-22 10:00:00')
ON DUPLICATE KEY UPDATE
    reference = VALUES(reference),
    utilisateur_id = VALUES(utilisateur_id),
    menu_id = VALUES(menu_id),
    statut = VALUES(statut),
    nombre_personnes = VALUES(nombre_personnes),
    date_prestation = VALUES(date_prestation),
    heure_livraison = VALUES(heure_livraison),
    adresse_livraison = VALUES(adresse_livraison),
    code_postal_livraison = VALUES(code_postal_livraison),
    ville_livraison = VALUES(ville_livraison),
    distance_km = VALUES(distance_km),
    prix_unitaire = VALUES(prix_unitaire),
    taux_remise = VALUES(taux_remise),
    prix_menu = VALUES(prix_menu),
    prix_livraison = VALUES(prix_livraison),
    motif_annulation = VALUES(motif_annulation),
    mode_contact_annulation = VALUES(mode_contact_annulation),
    annulee_par = VALUES(annulee_par),
    created_at = VALUES(created_at);

-- Historique : supprime puis reinsere pour les seules commandes de demonstration.
DELETE FROM historique_statuts WHERE commande_id BETWEEN 1 AND 12;
INSERT INTO historique_statuts (commande_id, utilisateur_id, statut, created_at) VALUES
    (1, 4, 'en_attente', '2026-10-02 10:15:00'),
    (1, 2, 'acceptee', '2026-10-03 06:15:00'),
    (1, 2, 'en_preparation', '2026-10-09 10:00:00'),
    (1, 2, 'en_cours_livraison', '2026-10-10 11:00:00'),
    (1, 2, 'livree', '2026-10-10 12:00:00'),
    (1, 2, 'terminee', '2026-10-10 15:00:00'),
    (2, 5, 'en_attente', '2026-10-12 18:40:00'),
    (2, 2, 'acceptee', '2026-10-13 14:40:00'),
    (2, 2, 'en_preparation', '2026-10-19 17:30:00'),
    (2, 2, 'en_cours_livraison', '2026-10-20 18:30:00'),
    (2, 2, 'livree', '2026-10-20 19:30:00'),
    (2, 2, 'terminee', '2026-10-20 22:30:00'),
    (3, 6, 'en_attente', '2026-10-15 09:05:00'),
    (3, 2, 'acceptee', '2026-10-15 12:05:00'),
    (3, 2, 'en_preparation', '2026-11-13 09:00:00'),
    (3, 2, 'en_cours_livraison', '2026-11-14 10:00:00'),
    (3, 2, 'livree', '2026-11-14 11:00:00'),
    (3, 2, 'attente_retour_materiel', '2026-11-14 12:00:00'),
    (3, 2, 'terminee', '2026-11-20 10:00:00'),
    (4, 4, 'en_attente', '2026-11-03 14:20:00'),
    (4, 2, 'acceptee', '2026-11-04 10:20:00'),
    (4, 2, 'en_preparation', '2026-11-11 10:30:00'),
    (4, 2, 'en_cours_livraison', '2026-11-12 11:30:00'),
    (4, 2, 'livree', '2026-11-12 12:30:00'),
    (4, 2, 'terminee', '2026-11-12 15:30:00'),
    (5, 5, 'en_attente', '2026-11-10 11:00:00'),
    (5, 2, 'annulee', '2026-11-10 16:00:00'),
    (6, 4, 'en_attente', '2026-11-20 16:30:00'),
    (6, 2, 'acceptee', '2026-11-21 12:30:00'),
    (6, 2, 'en_preparation', '2026-12-17 16:00:00'),
    (6, 2, 'en_cours_livraison', '2026-12-18 17:00:00'),
    (6, 2, 'livree', '2026-12-18 18:00:00'),
    (6, 2, 'attente_retour_materiel', '2026-12-18 19:00:00'),
    (7, 6, 'en_attente', '2026-12-05 09:45:00'),
    (7, 2, 'acceptee', '2026-12-05 12:45:00'),
    (7, 2, 'en_preparation', '2026-12-23 15:00:00'),
    (7, 2, 'en_cours_livraison', '2026-12-24 16:00:00'),
    (7, 2, 'livree', '2026-12-24 17:00:00'),
    (8, 5, 'en_attente', '2026-12-10 20:10:00'),
    (8, 2, 'acceptee', '2026-12-11 16:10:00'),
    (8, 2, 'en_preparation', '2026-12-25 09:30:00'),
    (8, 2, 'en_cours_livraison', '2026-12-25 12:30:00'),
    (9, 4, 'en_attente', '2026-12-14 08:55:00'),
    (9, 2, 'acceptee', '2026-12-14 11:55:00'),
    (9, 2, 'en_preparation', '2026-12-25 08:00:00'),
    (10, 6, 'en_attente', '2026-12-20 13:25:00'),
    (10, 2, 'acceptee', '2026-12-21 09:25:00'),
    (11, 5, 'en_attente', '2026-12-23 19:00:00'),
    (12, 4, 'en_attente', '2026-12-22 10:00:00'),
    (12, 4, 'annulee', '2026-12-22 15:00:00');

-- 5. Prets de materiel : date limite = 10 jours ouvres (hors week-ends et jours feries)
INSERT INTO prets_materiel (id, commande_id, description, date_pret, date_limite_retour, date_retour, montant_penalite, penalite_due_le) VALUES
    (1, 3, 'Vaisselle pour 25 personnes, 2 chafing-dish', '2026-11-14', '2026-11-27', '2026-11-20', 600.00, NULL),
    (2, 6, 'Vaisselle pour 20 personnes, 3 plateaux', '2026-12-18', '2027-01-05', NULL, 600.00, NULL)
ON DUPLICATE KEY UPDATE
    commande_id = VALUES(commande_id),
    description = VALUES(description),
    date_pret = VALUES(date_pret),
    date_limite_retour = VALUES(date_limite_retour),
    date_retour = VALUES(date_retour),
    montant_penalite = VALUES(montant_penalite),
    penalite_due_le = VALUES(penalite_due_le);

-- 6. Paiements (references fictives). Le montant reprend le total de la commande.
INSERT INTO paiements (id, commande_id, fournisseur, reference_externe, montant, statut, paye_le, created_at)
SELECT c.id, c.id, 'stripe', CONCAT('demo_session_', LPAD(c.id, 4, '0')), c.total,
       CASE WHEN c.statut = 'annulee' THEN 'rembourse'
            WHEN c.statut = 'en_attente' THEN 'en_attente' ELSE 'paye' END,
       CASE WHEN c.statut = 'en_attente' THEN NULL ELSE c.created_at END,
       c.created_at
FROM commandes AS c
WHERE c.id BETWEEN 1 AND 12
ON DUPLICATE KEY UPDATE
    montant = VALUES(montant),
    statut  = VALUES(statut),
    paye_le = VALUES(paye_le);

-- 7. Avis : seul le statut valide est affiche sur l'accueil
INSERT INTO avis (id, commande_id, note, commentaire, statut, modere_par, modere_le, created_at) VALUES
    (1, 1, 5, 'Repas généreux et livraison à l''heure.', 'valide', 2, '2026-10-13 09:00:00', '2026-10-12 18:00:00'),
    (2, 2, 4, 'Très bon menu végétarien, portions un peu justes.', 'valide', 2, '2026-10-23 09:30:00', '2026-10-22 20:15:00'),
    (3, 3, 2, 'Contenu hors sujet, refusé à la modération.', 'refuse', 2, '2026-11-23 10:00:00', '2026-11-22 12:00:00'),
    (4, 4, 5, 'Équipe à l''écoute, je recommande.', 'en_attente', NULL, NULL, '2026-11-14 21:10:00')
ON DUPLICATE KEY UPDATE
    commande_id = VALUES(commande_id),
    note = VALUES(note),
    commentaire = VALUES(commentaire),
    statut = VALUES(statut),
    modere_par = VALUES(modere_par),
    modere_le = VALUES(modere_le),
    created_at = VALUES(created_at);

COMMIT;
