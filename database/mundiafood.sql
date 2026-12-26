-- MundiaFood schema and seed data
-- Safe to import repeatedly; existing tables and data are preserved.
-- Default passwords (bcrypt):
--   admin@mundiafood.com                      Admin@123
--   amina.bensalem@student.mundiafood.ma      Client@123
--   youssef.alami@student.mundiafood.ma       Client@123
--   sara.elidrissi@staff.mundiafood.ma        Client@123

SET NAMES utf8mb4;
SET time_zone = '+01:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS mundiafood
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE mundiafood;

CREATE TABLE IF NOT EXISTS utilisateurs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(80) NOT NULL,
  prenom VARCHAR(80) NOT NULL,
  email VARCHAR(190) NOT NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('client', 'admin') NOT NULL DEFAULT 'client',
  matricule VARCHAR(30) NULL,
  faculte VARCHAR(120) NULL,
  solde DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  telephone VARCHAR(20) NULL,
  date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uk_utilisateurs_email (email),
  KEY idx_utilisateurs_role (role),
  KEY idx_utilisateurs_actif (actif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(80) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  ordre INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uk_categories_nom (nom),
  KEY idx_categories_ordre (ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plats (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  categorie_id INT UNSIGNED NOT NULL,
  nom VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  prix DECIMAL(8,2) NOT NULL,
  image VARCHAR(255) NOT NULL DEFAULT '',
  calories INT UNSIGNED NOT NULL DEFAULT 0,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  disponible TINYINT(1) NOT NULL DEFAULT 1,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_plats_categorie (categorie_id),
  KEY idx_plats_nom (nom),
  KEY idx_plats_disponible (disponible),
  CONSTRAINT fk_plats_categorie
    FOREIGN KEY (categorie_id) REFERENCES categories (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menus_jour (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  date_menu DATE NOT NULL,
  titre VARCHAR(150) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_menus_jour_date (date_menu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menu_jour_plats (
  menu_id INT UNSIGNED NOT NULL,
  plat_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (menu_id, plat_id),
  KEY idx_menu_jour_plat (plat_id),
  CONSTRAINT fk_mjp_menu
    FOREIGN KEY (menu_id) REFERENCES menus_jour (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_mjp_plat
    FOREIGN KEY (plat_id) REFERENCES plats (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commandes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id INT UNSIGNED NOT NULL,
  date_commande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut ENUM('en_attente', 'en_preparation', 'prete', 'livree', 'annulee') NOT NULL DEFAULT 'en_attente',
  total DECIMAL(10,2) NOT NULL,
  mode_paiement ENUM('solde', 'especes', 'carte') NOT NULL,
  heure_retrait TIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_commandes_utilisateur (utilisateur_id),
  KEY idx_commandes_date (date_commande),
  KEY idx_commandes_statut (statut),
  CONSTRAINT fk_commandes_utilisateur
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commande_details (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  commande_id INT UNSIGNED NOT NULL,
  plat_id INT UNSIGNED NOT NULL,
  quantite INT UNSIGNED NOT NULL,
  prix_unitaire DECIMAL(8,2) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_details_commande (commande_id),
  KEY idx_details_plat (plat_id),
  CONSTRAINT fk_details_commande
    FOREIGN KEY (commande_id) REFERENCES commandes (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_details_plat
    FOREIGN KEY (plat_id) REFERENCES plats (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS horaires (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jour_semaine TINYINT NOT NULL,
  service ENUM('petit_dejeuner', 'dejeuner', 'diner') NOT NULL,
  heure_ouverture TIME NOT NULL,
  heure_fermeture TIME NOT NULL,
  ferme TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uk_horaires_jour_service (jour_semaine, service),
  CONSTRAINT chk_horaires_jour CHECK (jour_semaine BETWEEN 1 AND 7)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fermetures_exceptionnelles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  motif VARCHAR(200) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_fermetures_dates (date_debut, date_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reservations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id INT UNSIGNED NOT NULL,
  date_reservation DATE NOT NULL,
  creneau TIME NOT NULL,
  nb_personnes INT UNSIGNED NOT NULL,
  statut ENUM('en_attente', 'confirmee', 'annulee') NOT NULL DEFAULT 'en_attente',
  commentaire VARCHAR(500) NOT NULL DEFAULT '',
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reservations_utilisateur (utilisateur_id),
  KEY idx_reservations_date_creneau (date_reservation, creneau),
  KEY idx_reservations_statut (statut),
  CONSTRAINT fk_reservations_utilisateur
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parametres (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cle VARCHAR(80) NOT NULL,
  valeur TEXT NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_parametres_cle (cle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS avis (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  plat_id INT UNSIGNED NOT NULL,
  utilisateur_id INT UNSIGNED NOT NULL,
  note TINYINT UNSIGNED NOT NULL,
  commentaire VARCHAR(500) NOT NULL DEFAULT '',
  date_avis DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_avis_plat_utilisateur (plat_id, utilisateur_id),
  KEY idx_avis_plat (plat_id),
  CONSTRAINT chk_avis_note CHECK (note BETWEEN 1 AND 5),
  CONSTRAINT fk_avis_plat
    FOREIGN KEY (plat_id) REFERENCES plats (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_avis_utilisateur
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages_contact (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  sujet VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  lu TINYINT(1) NOT NULL DEFAULT 0,
  date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_messages_lu (lu),
  KEY idx_messages_date (date_envoi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE OR REPLACE VIEW v_commandes_detaillees AS
SELECT
  co.id AS commande_id,
  co.date_commande,
  co.statut,
  co.total,
  co.mode_paiement,
  co.heure_retrait,
  u.id AS utilisateur_id,
  u.nom,
  u.prenom,
  u.email,
  cd.id AS detail_id,
  p.id AS plat_id,
  p.nom AS plat_nom,
  cd.quantite,
  cd.prix_unitaire,
  ROUND(cd.quantite * cd.prix_unitaire, 2) AS sous_total
FROM commandes co
INNER JOIN utilisateurs u ON u.id = co.utilisateur_id
INNER JOIN commande_details cd ON cd.commande_id = co.id
INNER JOIN plats p ON p.id = cd.plat_id;

CREATE OR REPLACE VIEW v_plats_populaires AS
SELECT
  p.id,
  p.nom,
  p.prix,
  c.nom AS categorie,
  COALESCE(s.quantite_vendue, 0) AS quantite_vendue,
  COALESCE(r.note_moyenne, 0) AS note_moyenne,
  COALESCE(r.nb_avis, 0) AS nb_avis
FROM plats p
INNER JOIN categories c ON c.id = p.categorie_id
LEFT JOIN (
  SELECT cd.plat_id, SUM(cd.quantite) AS quantite_vendue
  FROM commande_details cd
  INNER JOIN commandes co ON co.id = cd.commande_id AND co.statut <> 'annulee'
  GROUP BY cd.plat_id
) s ON s.plat_id = p.id
LEFT JOIN (
  SELECT plat_id, ROUND(AVG(note), 1) AS note_moyenne, COUNT(*) AS nb_avis
  FROM avis
  GROUP BY plat_id
) r ON r.plat_id = p.id;

CREATE OR REPLACE VIEW v_stats_ventes AS
SELECT
  DATE(date_commande) AS jour,
  COUNT(*) AS nb_commandes,
  SUM(total) AS chiffre_affaires
FROM commandes
WHERE statut <> 'annulee'
GROUP BY DATE(date_commande);

INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, matricule, faculte, solde, telephone, date_inscription, actif) VALUES
('Benali', 'Hassan', 'admin@mundiafood.com', '$2y$10$/uoUIFYykBTONPpS.h3asOV3W6MOnEhxtMMo75Tu11X00ZiIxQbfu', 'admin', NULL, 'Administration', 0.00, '0537000010', NOW(), 1),
('Bensalem', 'Amina', 'amina.bensalem@student.mundiafood.ma', '$2y$10$fvSTMlVmTh.EPwyK5EGyYeijz74cahH2mSK/JHW9qFBoYgVHnbwHy', 'client', 'ST2024001', 'Sciences', 200.00, '0612345678', NOW(), 1),
('Alami', 'Youssef', 'youssef.alami@student.mundiafood.ma', '$2y$10$fvSTMlVmTh.EPwyK5EGyYeijz74cahH2mSK/JHW9qFBoYgVHnbwHy', 'client', 'ST2024018', 'Droit', 80.00, '0623456789', NOW(), 1),
('El Idrissi', 'Sara', 'sara.elidrissi@staff.mundiafood.ma', '$2y$10$fvSTMlVmTh.EPwyK5EGyYeijz74cahH2mSK/JHW9qFBoYgVHnbwHy', 'client', 'EN2022004', 'Lettres', 45.50, '0537112233', NOW(), 1);

INSERT INTO categories (nom, description, ordre) VALUES
('Entrées', 'Salades, soupes et bouchées pour commencer le repas.', 1),
('Plats', 'Les recettes chaudes du jour, mijotées sur le campus.', 2),
('Desserts', 'Une note sucrée en fin de service.', 3),
('Boissons', 'Thés, cafés, jus et eaux.', 4),
('Végétarien', 'Assiettes sans viande, disponibles chaque jour.', 5),
('Sandwichs', 'Formules à emporter entre deux cours.', 6);

INSERT INTO plats (categorie_id, nom, description, prix, image, calories, stock, disponible) VALUES
(1, 'Salade marocaine', 'Tomates, concombre, oignon et herbes, assaisonnés à l''huile d''olive et au citron.', 18.00, 'assets/images/salade-marocaine.jpg', 220, 40, 1),
(1, 'Soupe harira', 'Soupe de tomate, lentilles, pois chiches et coriandre, servie avec datte et citron.', 16.00, 'assets/images/soupe-harira.jpg', 180, 35, 1),
(1, 'Briouates au fromage', 'Feuilles de brick croustillantes, fromage frais et menthe.', 20.00, 'assets/images/briouates-au-fromage.jpg', 310, 28, 1),
(1, 'Zaalouk', 'Caviar d''aubergine cuit à l''huile d''olive, tomate et cumin.', 15.00, 'assets/images/zaalouk.jpg', 140, 30, 1),
(2, 'Tajine poulet citron', 'Poulet fermier, citron confit, olives et pommes de terre fondantes.', 42.00, 'assets/images/tajine-poulet-citron.jpg', 540, 24, 1),
(2, 'Couscous royal', 'Semoule vapeur, légumes, bouillon parfumé, poulet et merguez.', 48.00, 'assets/images/couscous-royal.jpg', 680, 18, 1),
(2, 'Pastilla au poulet', 'Feuilleté sucré-salé aux amandes, poulet et cannelle.', 45.00, 'assets/images/pastilla-au-poulet.jpg', 620, 16, 1),
(2, 'Brochettes de kefta', 'Kefta grillée, semoule et salade de saison.', 38.00, 'assets/images/brochettes-de-kefta.jpg', 510, 26, 1),
(2, 'Tajine kefta aux œufs', 'Boulettes de bœuf, sauce tomate, œufs et cumin.', 40.00, 'assets/images/tajine-kefta-aux-oeufs.jpg', 560, 20, 1),
(2, 'Poulet rôti et légumes', 'Cuisse rôtie, carottes, courgettes et jus de cuisson.', 36.00, 'assets/images/poulet-roti-et-legumes.jpg', 480, 22, 1),
(2, 'Poisson à la chermoula', 'Filet du jour, chermoula, pommes de terre et citron.', 44.00, 'assets/images/poisson-a-la-chermoula.jpg', 430, 14, 1),
(2, 'Rfissa au poulet', 'Msemen émietté, poulet, lentilles et fenugrec.', 46.00, 'assets/images/rfissa-au-poulet.jpg', 700, 12, 1),
(3, 'Oranges à la cannelle', 'Oranges épluchées, fleur d''oranger et cannelle.', 12.00, 'assets/images/oranges-a-la-cannelle.jpg', 120, 40, 1),
(3, 'Mousse au chocolat', 'Chocolat noir, œufs et une pincée de fleur de sel.', 18.00, 'assets/images/mousse-au-chocolat.jpg', 340, 18, 1),
(3, 'Yaourt au miel', 'Yaourt nature et miel de thym.', 10.00, 'assets/images/yaourt-au-miel.jpg', 150, 36, 1),
(3, 'Pastilla au lait', 'Feuilleté au lait parfumé à la fleur d''oranger. Temporairement indisponible.', 16.00, 'assets/images/pastilla-au-lait.jpg', 280, 0, 0),
(4, 'Thé à la menthe', 'Thé vert gunpowder, menthe fraîche et sucre à part.', 8.00, 'assets/images/the-a-la-menthe.jpg', 40, 80, 1),
(4, 'Jus d''orange pressé', 'Oranges pressées au moment du service.', 12.00, 'assets/images/jus-d-orange-presse.jpg', 110, 30, 1),
(4, 'Eau minérale', 'Bouteille 50 cl.', 6.00, 'assets/images/eau-minerale.jpg', 0, 100, 1),
(4, 'Café noir', 'Expresso serré.', 8.00, 'assets/images/cafe-noir.jpg', 5, 60, 1),
(4, 'Lben', 'Lait fermenté frais, nature.', 9.00, 'assets/images/lben.jpg', 90, 24, 1),
(5, 'Tajine de légumes', 'Courgettes, carottes, pommes de terre, pois chiches et olives.', 32.00, 'assets/images/tajine-de-legumes.jpg', 380, 20, 1),
(5, 'Couscous aux légumes', 'Semoule, bouillon de légumes et pois chiches.', 34.00, 'assets/images/couscous-aux-legumes.jpg', 420, 18, 1),
(5, 'Salade de quinoa', 'Quinoa, concombre, menthe, grenade et citron.', 28.00, 'assets/images/salade-de-quinoa.jpg', 310, 16, 1),
(6, 'Sandwich thon', 'Pain maison, thon, crudités, olives et sauce yaourt.', 22.00, 'assets/images/sandwich-thon.jpg', 410, 25, 1),
(6, 'Panini poulet', 'Pain grillé, poulet, fromage et poivrons.', 26.00, 'assets/images/panini-poulet.jpg', 480, 20, 1),
(6, 'Bocadillo végétarien', 'Pain, houmous, légumes rôtis et herbes.', 24.00, 'assets/images/bocadillo-vegetarien.jpg', 390, 18, 1);

INSERT INTO menus_jour (date_menu, titre) VALUES
(CURDATE(), 'Menu du jour — saveurs du campus');

INSERT INTO menu_jour_plats (menu_id, plat_id)
SELECT m.id, p.id
FROM menus_jour m
INNER JOIN plats p ON p.nom IN (
  'Salade marocaine',
  'Tajine poulet citron',
  'Tajine de légumes',
  'Oranges à la cannelle',
  'Thé à la menthe',
  'Sandwich thon'
)
WHERE m.date_menu = CURDATE();

INSERT INTO horaires (jour_semaine, service, heure_ouverture, heure_fermeture, ferme) VALUES
(1, 'petit_dejeuner', '07:30:00', '10:00:00', 0),
(1, 'dejeuner', '12:00:00', '15:00:00', 0),
(1, 'diner', '18:30:00', '21:00:00', 0),
(2, 'petit_dejeuner', '07:30:00', '10:00:00', 0),
(2, 'dejeuner', '12:00:00', '15:00:00', 0),
(2, 'diner', '18:30:00', '21:00:00', 0),
(3, 'petit_dejeuner', '07:30:00', '10:00:00', 0),
(3, 'dejeuner', '12:00:00', '15:00:00', 0),
(3, 'diner', '18:30:00', '21:00:00', 0),
(4, 'petit_dejeuner', '07:30:00', '10:00:00', 0),
(4, 'dejeuner', '12:00:00', '15:00:00', 0),
(4, 'diner', '18:30:00', '21:00:00', 0),
(5, 'petit_dejeuner', '07:30:00', '10:00:00', 0),
(5, 'dejeuner', '12:00:00', '15:00:00', 0),
(5, 'diner', '18:30:00', '21:00:00', 0),
(6, 'petit_dejeuner', '07:30:00', '10:00:00', 1),
(6, 'dejeuner', '12:00:00', '15:00:00', 0),
(6, 'diner', '18:30:00', '21:00:00', 1),
(7, 'petit_dejeuner', '07:30:00', '10:00:00', 1),
(7, 'dejeuner', '12:00:00', '15:00:00', 1),
(7, 'diner', '18:30:00', '21:00:00', 1);

INSERT INTO fermetures_exceptionnelles (date_debut, date_fin, motif) VALUES
(DATE_ADD(CURDATE(), INTERVAL 9 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'Vacances de fin d''année — cuisines fermées'),
(DATE_ADD(CURDATE(), INTERVAL 21 DAY), DATE_ADD(CURDATE(), INTERVAL 21 DAY), 'Inventaire annuel et maintenance des équipements');

INSERT INTO parametres (cle, valeur) VALUES
('capacite_creneau', '40'),
('duree_creneau', '30'),
('places_max_reservation', '8'),
('adresse', 'Restaurant universitaire MundiaFood, Campus universitaire, Avenue Hassan II, Rabat'),
('telephone', '+212 537 00 00 10'),
('email', 'contact@mundiafood.ma'),
('nom_site', 'MundiaFood');

-- Order A: today, in preparation, balance payment.
INSERT INTO commandes (utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait)
SELECT id, NOW(), 'en_preparation', 62.00, 'solde', '13:00:00'
FROM utilisateurs WHERE email = 'amina.bensalem@student.mundiafood.ma';
SET @cmd = LAST_INSERT_ID();
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Tajine poulet citron';
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Oranges à la cannelle';
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Thé à la menthe';

-- Order B: today, ready, cash.
INSERT INTO commandes (utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait)
SELECT id, NOW(), 'prete', 60.00, 'especes', '12:30:00'
FROM utilisateurs WHERE email = 'youssef.alami@student.mundiafood.ma';
SET @cmd = LAST_INSERT_ID();
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Couscous royal';
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Jus d''orange pressé';

-- Order C: today, pending, card.
INSERT INTO commandes (utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait)
SELECT id, NOW(), 'en_attente', 50.00, 'carte', '14:00:00'
FROM utilisateurs WHERE email = 'sara.elidrissi@staff.mundiafood.ma';
SET @cmd = LAST_INSERT_ID();
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 2, prix FROM plats WHERE nom = 'Sandwich thon';
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Eau minérale';

-- Order D: yesterday, delivered.
INSERT INTO commandes (utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait)
SELECT id, DATE_SUB(NOW(), INTERVAL 1 DAY), 'livree', 134.00, 'solde', '12:30:00'
FROM utilisateurs WHERE email = 'amina.bensalem@student.mundiafood.ma';
SET @cmd = LAST_INSERT_ID();
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 3, prix FROM plats WHERE nom = 'Tajine poulet citron';
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Thé à la menthe';

-- Order E: two days ago, delivered.
INSERT INTO commandes (utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait)
SELECT id, DATE_SUB(NOW(), INTERVAL 2 DAY), 'livree', 80.00, 'especes', '13:00:00'
FROM utilisateurs WHERE email = 'youssef.alami@student.mundiafood.ma';
SET @cmd = LAST_INSERT_ID();
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Couscous royal';
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Tajine de légumes';

-- Order F: three days ago, delivered.
INSERT INTO commandes (utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait)
SELECT id, DATE_SUB(NOW(), INTERVAL 3 DAY), 'livree', 67.00, 'carte', '12:00:00'
FROM utilisateurs WHERE email = 'sara.elidrissi@staff.mundiafood.ma';
SET @cmd = LAST_INSERT_ID();
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Sandwich thon';
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Pastilla au poulet';

-- Order G: four days ago, cancelled. Stock was restored, so seed stock stays unchanged.
INSERT INTO commandes (utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait)
SELECT id, DATE_SUB(NOW(), INTERVAL 4 DAY), 'annulee', 38.00, 'solde', '19:00:00'
FROM utilisateurs WHERE email = 'amina.bensalem@student.mundiafood.ma';
SET @cmd = LAST_INSERT_ID();
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Brochettes de kefta';

-- Order H: five days ago, delivered.
INSERT INTO commandes (utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait)
SELECT id, DATE_SUB(NOW(), INTERVAL 5 DAY), 'livree', 60.00, 'solde', '13:30:00'
FROM utilisateurs WHERE email = 'youssef.alami@student.mundiafood.ma';
SET @cmd = LAST_INSERT_ID();
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Tajine poulet citron';
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Mousse au chocolat';

-- Order I: six days ago, delivered.
INSERT INTO commandes (utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait)
SELECT id, DATE_SUB(NOW(), INTERVAL 6 DAY), 'livree', 42.00, 'especes', '12:30:00'
FROM utilisateurs WHERE email = 'sara.elidrissi@staff.mundiafood.ma';
SET @cmd = LAST_INSERT_ID();
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 1, prix FROM plats WHERE nom = 'Panini poulet';
INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
SELECT @cmd, id, 2, prix FROM plats WHERE nom = 'Thé à la menthe';

INSERT INTO reservations (utilisateur_id, date_reservation, creneau, nb_personnes, statut, commentaire, date_creation)
SELECT id, CURDATE(), '12:30:00', 2, 'confirmee', 'Table près de la fenêtre si possible.', NOW()
FROM utilisateurs WHERE email = 'amina.bensalem@student.mundiafood.ma';

INSERT INTO reservations (utilisateur_id, date_reservation, creneau, nb_personnes, statut, commentaire, date_creation)
SELECT id, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '19:00:00', 2, 'annulee', 'Cours déplacé.', NOW()
FROM utilisateurs WHERE email = 'amina.bensalem@student.mundiafood.ma';

INSERT INTO reservations (utilisateur_id, date_reservation, creneau, nb_personnes, statut, commentaire, date_creation)
SELECT id, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '13:00:00', 4, 'en_attente', 'Groupe de TD.', NOW()
FROM utilisateurs WHERE email = 'youssef.alami@student.mundiafood.ma';

INSERT INTO reservations (utilisateur_id, date_reservation, creneau, nb_personnes, statut, commentaire, date_creation)
SELECT id, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '12:00:00', 3, 'confirmee', 'Déjeuner d''équipe.', DATE_SUB(NOW(), INTERVAL 1 DAY)
FROM utilisateurs WHERE email = 'sara.elidrissi@staff.mundiafood.ma';

INSERT INTO reservations (utilisateur_id, date_reservation, creneau, nb_personnes, statut, commentaire, date_creation)
SELECT id, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '12:30:00', 6, 'en_attente', 'Anniversaire d''un camarade.', NOW()
FROM utilisateurs WHERE email = 'youssef.alami@student.mundiafood.ma';

INSERT INTO avis (plat_id, utilisateur_id, note, commentaire, date_avis)
SELECT p.id, u.id, 5, 'Citron confit parfait, portion généreuse.', DATE_SUB(NOW(), INTERVAL 1 DAY)
FROM plats p, utilisateurs u
WHERE p.nom = 'Tajine poulet citron' AND u.email = 'amina.bensalem@student.mundiafood.ma';

INSERT INTO avis (plat_id, utilisateur_id, note, commentaire, date_avis)
SELECT p.id, u.id, 4, 'Très bon, un peu salé pour moi.', DATE_SUB(NOW(), INTERVAL 5 DAY)
FROM plats p, utilisateurs u
WHERE p.nom = 'Tajine poulet citron' AND u.email = 'youssef.alami@student.mundiafood.ma';

INSERT INTO avis (plat_id, utilisateur_id, note, commentaire, date_avis)
SELECT p.id, u.id, 5, 'Le couscous du vendredi vaut le détour.', DATE_SUB(NOW(), INTERVAL 2 DAY)
FROM plats p, utilisateurs u
WHERE p.nom = 'Couscous royal' AND u.email = 'sara.elidrissi@staff.mundiafood.ma';

INSERT INTO avis (plat_id, utilisateur_id, note, commentaire, date_avis)
SELECT p.id, u.id, 4, 'Bouillon parfumé, semoule légère.', DATE_SUB(NOW(), INTERVAL 8 DAY)
FROM plats p, utilisateurs u
WHERE p.nom = 'Couscous royal' AND u.email = 'amina.bensalem@student.mundiafood.ma';

INSERT INTO avis (plat_id, utilisateur_id, note, commentaire, date_avis)
SELECT p.id, u.id, 4, 'Pratique entre deux cours.', DATE_SUB(NOW(), INTERVAL 3 DAY)
FROM plats p, utilisateurs u
WHERE p.nom = 'Sandwich thon' AND u.email = 'youssef.alami@student.mundiafood.ma';

INSERT INTO avis (plat_id, utilisateur_id, note, commentaire, date_avis)
SELECT p.id, u.id, 5, 'Menthe fraîche, sucre bien séparé.', NOW()
FROM plats p, utilisateurs u
WHERE p.nom = 'Thé à la menthe' AND u.email = 'amina.bensalem@student.mundiafood.ma';

INSERT INTO avis (plat_id, utilisateur_id, note, commentaire, date_avis)
SELECT p.id, u.id, 5, 'Légumes bien cuits, sauce légère.', DATE_SUB(NOW(), INTERVAL 2 DAY)
FROM plats p, utilisateurs u
WHERE p.nom = 'Tajine de légumes' AND u.email = 'sara.elidrissi@staff.mundiafood.ma';

INSERT INTO avis (plat_id, utilisateur_id, note, commentaire, date_avis)
SELECT p.id, u.id, 3, 'Bonne mousse, portion un peu petite.', DATE_SUB(NOW(), INTERVAL 5 DAY)
FROM plats p, utilisateurs u
WHERE p.nom = 'Mousse au chocolat' AND u.email = 'youssef.alami@student.mundiafood.ma';

INSERT INTO avis (plat_id, utilisateur_id, note, commentaire, date_avis)
SELECT p.id, u.id, 4, 'Croustillant et bien équilibré.', DATE_SUB(NOW(), INTERVAL 6 DAY)
FROM plats p, utilisateurs u
WHERE p.nom = 'Pastilla au poulet' AND u.email = 'amina.bensalem@student.mundiafood.ma';

INSERT INTO messages_contact (nom, email, sujet, message, lu, date_envoi) VALUES
('Omar Tazi', 'omar.tazi@student.mundiafood.ma', 'Menu sans gluten', 'Bonjour, proposez-vous un plat sans gluten le midi ? Merci.', 0, NOW()),
('Imane Berrada', 'imane.berrada@staff.mundiafood.ma', 'Facture de groupe', 'Pouvez-vous établir une facture pour un déjeuner de 12 personnes vendredi ?', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
('Mehdi Karim', 'mehdi.karim@student.mundiafood.ma', 'Horaires du samedi', 'Le samedi soir est-il bien fermé pendant les partiels ?', 1, DATE_SUB(NOW(), INTERVAL 4 DAY));

SET FOREIGN_KEY_CHECKS = 1;
