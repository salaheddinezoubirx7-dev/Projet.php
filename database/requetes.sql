-- MundiaFood query catalogue
-- Reference only. Do not import this file.
-- Placeholders use the same names as includes/requetes.php.
-- Every statement is executed through PDO prepared statements.

-- ---------------------------------------------------------------------------
-- Users, login, registration
-- ---------------------------------------------------------------------------

-- Login lookup
SELECT id, nom, prenom, email, mot_de_passe, role, matricule, faculte, solde, telephone, date_inscription, actif
FROM utilisateurs
WHERE email = :email
LIMIT 1;

-- Profile by id
SELECT id, nom, prenom, email, mot_de_passe, role, matricule, faculte, solde, telephone, date_inscription, actif
FROM utilisateurs
WHERE id = :id
LIMIT 1;

-- Registration
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, matricule, faculte, solde, telephone, date_inscription, actif)
VALUES (:nom, :prenom, :email, :mot_de_passe, 'client', :matricule, :faculte, 0, :telephone, NOW(), 1);

-- Profile update
UPDATE utilisateurs
SET nom = :nom, prenom = :prenom, telephone = :telephone, matricule = :matricule, faculte = :faculte
WHERE id = :id;

-- Password change
UPDATE utilisateurs SET mot_de_passe = :hash WHERE id = :id;

-- Admin user list with correlated subquery
SELECT u.id, u.nom, u.prenom, u.email, u.role, u.matricule, u.faculte, u.solde, u.telephone, u.date_inscription, u.actif,
       (SELECT COUNT(*) FROM commandes c WHERE c.utilisateur_id = u.id) AS nb_commandes
FROM utilisateurs u
ORDER BY u.role DESC, u.nom, u.prenom;

-- Activate or deactivate
UPDATE utilisateurs SET actif = :actif WHERE id = :id;

-- Clients who never ordered (NOT EXISTS subquery)
SELECT u.id, u.prenom, u.nom, u.email
FROM utilisateurs u
WHERE u.role = :role
  AND NOT EXISTS (SELECT 1 FROM commandes c WHERE c.utilisateur_id = u.id)
ORDER BY u.nom;

-- ---------------------------------------------------------------------------
-- Categories
-- ---------------------------------------------------------------------------

SELECT id, nom, description, ordre FROM categories ORDER BY ordre, nom;
SELECT id, nom, description, ordre FROM categories WHERE id = :id;
INSERT INTO categories (nom, description, ordre) VALUES (:nom, :description, :ordre);
UPDATE categories SET nom = :nom, description = :description, ordre = :ordre WHERE id = :id;
DELETE FROM categories WHERE id = :id;

-- ---------------------------------------------------------------------------
-- Dishes: search, sort, pagination, ratings (LEFT JOIN + AVG)
-- ---------------------------------------------------------------------------

SELECT COUNT(*)
FROM plats p
WHERE p.categorie_id = :categorie_id
  AND (p.nom LIKE :q ESCAPE '\\' OR p.description LIKE :q2 ESCAPE '\\');

SELECT p.id, p.categorie_id, p.nom, p.description, p.prix, p.image, p.calories, p.stock, p.disponible, p.date_creation,
       c.nom AS categorie_nom,
       COALESCE(r.note_moyenne, 0) AS note_moyenne,
       COALESCE(r.nb_avis, 0) AS nb_avis,
       COALESCE(s.total_vendu, 0) AS total_vendu
FROM plats p
INNER JOIN categories c ON c.id = p.categorie_id
LEFT JOIN (
    SELECT plat_id, ROUND(AVG(note), 1) AS note_moyenne, COUNT(*) AS nb_avis
    FROM avis
    GROUP BY plat_id
) r ON r.plat_id = p.id
LEFT JOIN (
    SELECT cd.plat_id, SUM(cd.quantite) AS total_vendu
    FROM commande_details cd
    INNER JOIN commandes co ON co.id = cd.commande_id AND co.statut <> 'annulee'
    GROUP BY cd.plat_id
) s ON s.plat_id = p.id
WHERE p.categorie_id = :categorie_id
  AND (p.nom LIKE :q ESCAPE '\\' OR p.description LIKE :q2 ESCAPE '\\')
ORDER BY total_vendu DESC, note_moyenne DESC, p.nom ASC
LIMIT :limit OFFSET :offset;

-- Sort variants used by the whitelist: p.prix ASC, p.prix DESC, p.nom ASC.

SELECT p.id, p.nom, p.description, p.prix, p.image, p.calories, p.stock, p.disponible,
       c.nom AS categorie_nom,
       COALESCE(r.note_moyenne, 0) AS note_moyenne,
       COALESCE(r.nb_avis, 0) AS nb_avis
FROM plats p
INNER JOIN categories c ON c.id = p.categorie_id
LEFT JOIN (
    SELECT plat_id, ROUND(AVG(note), 1) AS note_moyenne, COUNT(*) AS nb_avis
    FROM avis
    GROUP BY plat_id
) r ON r.plat_id = p.id
WHERE p.id = :id;

INSERT INTO plats (categorie_id, nom, description, prix, image, calories, stock, disponible, date_creation)
VALUES (:categorie_id, :nom, :description, :prix, :image, :calories, :stock, :disponible, NOW());

UPDATE plats
SET categorie_id = :categorie_id, nom = :nom, description = :description, prix = :prix,
    image = :image, calories = :calories, stock = :stock, disponible = :disponible
WHERE id = :id;

DELETE FROM plats WHERE id = :id;

-- Best sellers from the view (JOIN + ORDER BY + LIMIT)
SELECT p.id, p.nom, p.prix, p.image, p.calories, p.stock, p.disponible,
       c.nom AS categorie_nom, v.quantite_vendue AS total_vendu, v.note_moyenne, v.nb_avis
FROM v_plats_populaires v
INNER JOIN plats p ON p.id = v.id
INNER JOIN categories c ON c.id = p.categorie_id
WHERE v.quantite_vendue > 0
ORDER BY v.quantite_vendue DESC, v.note_moyenne DESC
LIMIT :limit;

-- Dishes above the average price (subquery)
SELECT p.id, p.nom, p.prix
FROM plats p
WHERE p.prix > (SELECT AVG(prix) FROM plats)
ORDER BY p.prix DESC;

-- Dishes without reviews (LEFT JOIN)
SELECT p.id, p.nom
FROM plats p
LEFT JOIN avis a ON a.plat_id = p.id
WHERE a.id IS NULL
ORDER BY p.nom;

-- Global search (UNION)
SELECT p.nom AS libelle, 'plat' AS type, p.id AS ref_id
FROM plats p
WHERE p.nom LIKE :q ESCAPE '\\' OR p.description LIKE :q2 ESCAPE '\\'
UNION
SELECT c.nom AS libelle, 'categorie' AS type, c.id AS ref_id
FROM categories c
WHERE c.nom LIKE :q3 ESCAPE '\\'
ORDER BY libelle
LIMIT 12;

-- ---------------------------------------------------------------------------
-- Reviews
-- ---------------------------------------------------------------------------

SELECT a.id, a.note, a.commentaire, a.date_avis, u.prenom, u.nom
FROM avis a
INNER JOIN utilisateurs u ON u.id = a.utilisateur_id
WHERE a.plat_id = :plat
ORDER BY a.date_avis DESC;

SELECT id, note, commentaire FROM avis WHERE plat_id = :plat AND utilisateur_id = :user;

INSERT INTO avis (plat_id, utilisateur_id, note, commentaire, date_avis)
VALUES (:plat, :user, :note, :commentaire, NOW())
ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire = VALUES(commentaire), date_avis = NOW();

-- ---------------------------------------------------------------------------
-- Daily menu
-- ---------------------------------------------------------------------------

SELECT id, date_menu, titre FROM menus_jour WHERE date_menu = :date LIMIT 1;

SELECT p.id, p.nom, p.description, p.prix, p.image, p.calories, p.stock, p.disponible,
       c.nom AS categorie_nom, m.titre AS menu_titre, m.date_menu
FROM menus_jour m
INNER JOIN menu_jour_plats mp ON mp.menu_id = m.id
INNER JOIN plats p ON p.id = mp.plat_id
INNER JOIN categories c ON c.id = p.categorie_id
WHERE m.date_menu = :date
ORDER BY c.ordre, p.nom;

SELECT m.id, m.date_menu, m.titre, COUNT(mp.plat_id) AS nb_plats
FROM menus_jour m
LEFT JOIN menu_jour_plats mp ON mp.menu_id = m.id
GROUP BY m.id, m.date_menu, m.titre
ORDER BY m.date_menu DESC;

SELECT plat_id FROM menu_jour_plats WHERE menu_id = :id;
INSERT INTO menus_jour (date_menu, titre) VALUES (:date, :titre);
UPDATE menus_jour SET titre = :titre WHERE id = :id;
DELETE FROM menu_jour_plats WHERE menu_id = :id;
INSERT INTO menu_jour_plats (menu_id, plat_id) VALUES (:menu, :plat);
DELETE FROM menus_jour WHERE id = :id;

-- ---------------------------------------------------------------------------
-- Orders, inside a transaction: lock rows, debit balance, decrease stock
-- ---------------------------------------------------------------------------

SELECT id, nom, prix, stock, disponible FROM plats WHERE id = :id FOR UPDATE;
SELECT solde FROM utilisateurs WHERE id = :id FOR UPDATE;
UPDATE utilisateurs SET solde = solde - :total WHERE id = :id;

INSERT INTO commandes (utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait)
VALUES (:uid, NOW(), 'en_attente', :total, :mode, :heure);

INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
VALUES (:cid, :pid, :qty, :prix);

UPDATE plats SET stock = stock - :qty WHERE id = :id AND stock >= :min;
UPDATE plats SET disponible = 0 WHERE id = :id AND stock = 0;

SELECT id, utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait
FROM commandes
WHERE utilisateur_id = :id
ORDER BY date_commande DESC;

SELECT cd.quantite, cd.prix_unitaire, p.nom AS plat_nom
FROM commande_details cd
INNER JOIN plats p ON p.id = cd.plat_id
WHERE cd.commande_id = :id
ORDER BY p.nom;

SELECT co.id, co.date_commande, co.statut, co.total, co.mode_paiement, co.heure_retrait, u.prenom, u.nom, u.email
FROM commandes co
INNER JOIN utilisateurs u ON u.id = co.utilisateur_id
WHERE co.statut = :statut
ORDER BY co.date_commande DESC;

-- Cancel: restore stock and refund the campus balance
SELECT id, utilisateur_id, statut, total, mode_paiement FROM commandes WHERE id = :id FOR UPDATE;
SELECT plat_id, quantite FROM commande_details WHERE commande_id = :id;
UPDATE plats SET stock = stock + :qty, disponible = 1 WHERE id = :pid;
UPDATE utilisateurs SET solde = solde + :total WHERE id = :uid;
UPDATE commandes SET statut = :statut WHERE id = :id;

SELECT statut, COUNT(*) AS nombre FROM commandes GROUP BY statut ORDER BY statut;

-- ---------------------------------------------------------------------------
-- Opening hours and exceptional closures
-- ---------------------------------------------------------------------------

SELECT id, jour_semaine, service, heure_ouverture, heure_fermeture, ferme
FROM horaires
ORDER BY jour_semaine, FIELD(service, 'petit_dejeuner', 'dejeuner', 'diner');

SELECT id, jour_semaine, service, heure_ouverture, heure_fermeture, ferme
FROM horaires
WHERE jour_semaine = :jour
ORDER BY FIELD(service, 'petit_dejeuner', 'dejeuner', 'diner');

INSERT INTO horaires (jour_semaine, service, heure_ouverture, heure_fermeture, ferme)
VALUES (:jour, :service, :ouverture, :fermeture, :ferme)
ON DUPLICATE KEY UPDATE
    heure_ouverture = VALUES(heure_ouverture),
    heure_fermeture = VALUES(heure_fermeture),
    ferme = VALUES(ferme);

SELECT id, date_debut, date_fin, motif
FROM fermetures_exceptionnelles
WHERE :date BETWEEN date_debut AND date_fin
LIMIT 1;

SELECT id, date_debut, date_fin, motif
FROM fermetures_exceptionnelles
WHERE date_fin >= CURDATE()
ORDER BY date_debut;

INSERT INTO fermetures_exceptionnelles (date_debut, date_fin, motif) VALUES (:debut, :fin, :motif);
DELETE FROM fermetures_exceptionnelles WHERE id = :id;

-- ---------------------------------------------------------------------------
-- Reservations: capacity minus booked seats (GROUP BY + HAVING)
-- ---------------------------------------------------------------------------

SELECT creneau, SUM(nb_personnes) AS places
FROM reservations
WHERE date_reservation = :date AND statut <> 'annulee'
GROUP BY creneau;

SELECT date_reservation, creneau, SUM(nb_personnes) AS places
FROM reservations
WHERE statut <> 'annulee' AND date_reservation >= CURDATE()
GROUP BY date_reservation, creneau
HAVING SUM(nb_personnes) >= :capacite
ORDER BY date_reservation, creneau;

INSERT INTO reservations (utilisateur_id, date_reservation, creneau, nb_personnes, statut, commentaire, date_creation)
VALUES (:uid, :date, :creneau, :nb, 'en_attente', :commentaire, NOW());

SELECT nb_personnes
FROM reservations
WHERE date_reservation = :date AND creneau = :creneau AND statut <> 'annulee'
FOR UPDATE;

SELECT id, date_reservation, creneau, nb_personnes, statut, commentaire, date_creation
FROM reservations
WHERE utilisateur_id = :id
ORDER BY date_reservation DESC, creneau DESC;

UPDATE reservations
SET statut = 'annulee'
WHERE id = :id AND utilisateur_id = :uid AND statut <> 'annulee' AND date_reservation >= CURDATE();

SELECT r.id, r.date_reservation, r.creneau, r.nb_personnes, r.statut, r.commentaire, u.prenom, u.nom, u.email
FROM reservations r
INNER JOIN utilisateurs u ON u.id = r.utilisateur_id
WHERE r.statut = :statut
ORDER BY r.date_reservation DESC, r.creneau DESC;

UPDATE reservations SET statut = :statut WHERE id = :id;

-- ---------------------------------------------------------------------------
-- Settings, contact messages, dashboard
-- ---------------------------------------------------------------------------

SELECT cle, valeur FROM parametres ORDER BY cle;
INSERT INTO parametres (cle, valeur) VALUES (:cle, :valeur)
ON DUPLICATE KEY UPDATE valeur = VALUES(valeur);

INSERT INTO messages_contact (nom, email, sujet, message, lu, date_envoi)
VALUES (:nom, :email, :sujet, :message, 0, NOW());

SELECT id, nom, email, sujet, message, lu, date_envoi
FROM messages_contact
ORDER BY lu ASC, date_envoi DESC;

UPDATE messages_contact SET lu = 1 WHERE id = :id;
DELETE FROM messages_contact WHERE id = :id;
SELECT COUNT(*) FROM messages_contact WHERE lu = 0;

-- Dashboard counts and sums, including subqueries
SELECT
    (SELECT COUNT(*) FROM commandes WHERE DATE(date_commande) = CURDATE()) AS commandes_jour,
    (SELECT COALESCE(SUM(total), 0) FROM commandes WHERE statut <> 'annulee' AND DATE(date_commande) = CURDATE()) AS ca_jour,
    (SELECT COALESCE(SUM(total), 0) FROM commandes WHERE statut <> 'annulee' AND YEAR(date_commande) = YEAR(CURDATE()) AND MONTH(date_commande) = MONTH(CURDATE())) AS ca_mois,
    (SELECT COUNT(*) FROM utilisateurs WHERE role = 'client' AND actif = 1) AS clients_actifs,
    (SELECT COUNT(*) FROM reservations WHERE date_reservation = CURDATE() AND statut <> 'annulee') AS reservations_jour,
    (SELECT COUNT(*) FROM messages_contact WHERE lu = 0) AS messages_non_lus,
    (SELECT COUNT(*) FROM plats) AS nb_plats,
    (SELECT COUNT(*) FROM commandes WHERE statut <> 'annulee') AS commandes_total;

-- Daily and monthly revenue comes from the view
SELECT jour, chiffre_affaires AS chiffre, nb_commandes
FROM v_stats_ventes
WHERE jour >= :start
ORDER BY jour;

SELECT commande_id, date_commande, statut, total, prenom, nom, plat_nom, quantite
FROM v_commandes_detaillees
ORDER BY date_commande DESC
LIMIT :limit;
