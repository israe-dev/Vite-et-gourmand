# MLD - Vite & Gourmand

**Gras** : clé primaire. `#` : clé étrangère, suivie de la table référencée.

- **roles** (**id**, code, libelle)
- **utilisateurs** (**id**, #role_id → roles, nom, prenom, email, password, telephone, adresse, code_postal, ville, actif, anonymise_le, remember_token, created_at, updated_at)
- **themes** (**id**, libelle)
- **regimes** (**id**, libelle)
- **menus** (**id**, #theme_id → themes, #regime_id → regimes, titre, description, conditions, nb_personnes_minimum, prix_par_personne, delai_commande_jours, stock_commandes, actif, created_at, updated_at)
- **images_menu** (**id**, #menu_id → menus, chemin, texte_alternatif, ordre)
- **plats** (**id**, nom, type, description, photo, actif, created_at, updated_at)
- **menu_plat** (**#menu_id → menus**, **#plat_id → plats**)
- **allergenes** (**id**, libelle)
- **allergene_plat** (**#allergene_id → allergenes**, **#plat_id → plats**)
- **horaires** (**id**, jour, heure_ouverture, heure_fermeture)
- **commandes** (**id**, reference, #utilisateur_id → utilisateurs, #menu_id → menus, statut, nombre_personnes, date_prestation, heure_livraison, adresse_livraison, code_postal_livraison, ville_livraison, distance_km, prix_unitaire, taux_remise, prix_menu, prix_livraison, total, motif_annulation, mode_contact_annulation, #annulee_par → utilisateurs, created_at, updated_at)
- **historique_statuts** (**id**, #commande_id → commandes, #utilisateur_id → utilisateurs, statut, created_at)
- **prets_materiel** (**id**, #commande_id → commandes, description, date_pret, date_limite_retour, date_retour, montant_penalite, penalite_due_le)
- **paiements** (**id**, #commande_id → commandes, fournisseur, reference_externe, montant, devise, statut, paye_le, created_at, updated_at)
- **avis** (**id**, #commande_id → commandes, note, commentaire, statut, #modere_par → utilisateurs, modere_le, created_at, updated_at)
