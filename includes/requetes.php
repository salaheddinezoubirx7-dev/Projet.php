<?php
declare(strict_types=1);

function requete(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    foreach ($params as $key => $value) {
        $name = is_int($key) ? $key + 1 : (str_starts_with((string) $key, ':') ? (string) $key : ':' . $key);
        if (is_int($value)) {
            $type = PDO::PARAM_INT;
        } elseif (is_bool($value)) {
            $type = PDO::PARAM_BOOL;
        } elseif ($value === null) {
            $type = PDO::PARAM_NULL;
        } else {
            $type = PDO::PARAM_STR;
            if (is_float($value)) {
                $value = (string) $value;
            }
        }
        $stmt->bindValue($name, $value, $type);
    }
    $stmt->execute();
    return $stmt;
}

function requete_une(string $sql, array $params = []): ?array
{
    $row = requete($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function requete_toutes(string $sql, array $params = []): array
{
    return requete($sql, $params)->fetchAll();
}

function utilisateur_par_email(string $email): ?array
{
    return requete_une(
        'SELECT id, nom, prenom, email, mot_de_passe, role, matricule, faculte, solde, telephone, date_inscription, actif
         FROM utilisateurs WHERE email = :email LIMIT 1',
        ['email' => $email]
    );
}

function utilisateur_par_id(int $id): ?array
{
    return requete_une(
        'SELECT id, nom, prenom, email, mot_de_passe, role, matricule, faculte, solde, telephone, date_inscription, actif
         FROM utilisateurs WHERE id = :id LIMIT 1',
        ['id' => $id]
    );
}

function creer_utilisateur(array $data): int
{
    requete(
        'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, matricule, faculte, solde, telephone, date_inscription, actif)
         VALUES (:nom, :prenom, :email, :mot_de_passe, :role, :matricule, :faculte, 0, :telephone, NOW(), 1)',
        [
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'email' => $data['email'],
            'mot_de_passe' => $data['mot_de_passe'],
            'role' => 'client',
            'matricule' => $data['matricule'] !== '' ? $data['matricule'] : null,
            'faculte' => $data['faculte'] !== '' ? $data['faculte'] : null,
            'telephone' => $data['telephone'] !== '' ? $data['telephone'] : null,
        ]
    );
    return (int) db()->lastInsertId();
}

function modifier_profil(int $id, array $data): void
{
    requete(
        'UPDATE utilisateurs
         SET nom = :nom, prenom = :prenom, telephone = :telephone, matricule = :matricule, faculte = :faculte
         WHERE id = :id',
        [
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'telephone' => $data['telephone'] !== '' ? $data['telephone'] : null,
            'matricule' => $data['matricule'] !== '' ? $data['matricule'] : null,
            'faculte' => $data['faculte'] !== '' ? $data['faculte'] : null,
            'id' => $id,
        ]
    );
}

function modifier_mot_de_passe(int $id, string $hash): void
{
    requete('UPDATE utilisateurs SET mot_de_passe = :hash WHERE id = :id', ['hash' => $hash, 'id' => $id]);
}

function lister_utilisateurs(): array
{
    return requete_toutes(
        'SELECT u.id, u.nom, u.prenom, u.email, u.role, u.matricule, u.faculte, u.solde, u.telephone, u.date_inscription, u.actif,
                (SELECT COUNT(*) FROM commandes c WHERE c.utilisateur_id = u.id) AS nb_commandes
         FROM utilisateurs u
         ORDER BY u.role DESC, u.nom, u.prenom'
    );
}

function definir_actif_utilisateur(int $id, int $actif): void
{
    requete('UPDATE utilisateurs SET actif = :actif WHERE id = :id', ['actif' => $actif, 'id' => $id]);
}

function clients_sans_commande(): array
{
    return requete_toutes(
        'SELECT u.id, u.prenom, u.nom, u.email
         FROM utilisateurs u
         WHERE u.role = :role
           AND NOT EXISTS (SELECT 1 FROM commandes c WHERE c.utilisateur_id = u.id)
         ORDER BY u.nom',
        ['role' => 'client']
    );
}

function lister_categories(): array
{
    return requete_toutes('SELECT id, nom, description, ordre FROM categories ORDER BY ordre, nom');
}

function categorie_par_id(int $id): ?array
{
    return requete_une('SELECT id, nom, description, ordre FROM categories WHERE id = :id', ['id' => $id]);
}

function creer_categorie(string $nom, string $description, int $ordre): int
{
    requete(
        'INSERT INTO categories (nom, description, ordre) VALUES (:nom, :description, :ordre)',
        ['nom' => $nom, 'description' => $description, 'ordre' => $ordre]
    );
    return (int) db()->lastInsertId();
}

function modifier_categorie(int $id, string $nom, string $description, int $ordre): void
{
    requete(
        'UPDATE categories SET nom = :nom, description = :description, ordre = :ordre WHERE id = :id',
        ['nom' => $nom, 'description' => $description, 'ordre' => $ordre, 'id' => $id]
    );
}

function supprimer_categorie(int $id): void
{
    requete('DELETE FROM categories WHERE id = :id', ['id' => $id]);
}

function lister_plats(array $filtres): array
{
    $where = [];
    $params = [];
    if (!empty($filtres['categorie_id'])) {
        $where[] = 'p.categorie_id = :categorie_id';
        $params['categorie_id'] = (int) $filtres['categorie_id'];
    }
    if (!empty($filtres['q'])) {
        $like = '%' . like_value((string) $filtres['q']) . '%';
        $where[] = '(p.nom LIKE :q ESCAPE \'\\\\\' OR p.description LIKE :q2 ESCAPE \'\\\\\')';
        $params['q'] = $like;
        $params['q2'] = $like;
    }
    $sqlWhere = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);
    $tris = [
        'prix_asc' => 'p.prix ASC, p.nom ASC',
        'prix_desc' => 'p.prix DESC, p.nom ASC',
        'nom' => 'p.nom ASC',
        'popularite' => 'total_vendu DESC, note_moyenne DESC, p.nom ASC',
    ];
    $tri = $tris[$filtres['tri'] ?? ''] ?? $tris['popularite'];
    $limit = max(1, (int) ($filtres['limit'] ?? PER_PAGE));
    $offset = max(0, (int) ($filtres['offset'] ?? 0));

    $total = (int) requete("SELECT COUNT(*) FROM plats p {$sqlWhere}", $params)->fetchColumn();

    $sql = "SELECT p.id, p.categorie_id, p.nom, p.description, p.prix, p.image, p.calories, p.stock, p.disponible, p.date_creation,
                   c.nom AS categorie_nom,
                   COALESCE(r.note_moyenne, 0) AS note_moyenne,
                   COALESCE(r.nb_avis, 0) AS nb_avis,
                   COALESCE(s.total_vendu, 0) AS total_vendu
            FROM plats p
            INNER JOIN categories c ON c.id = p.categorie_id
            LEFT JOIN (
                SELECT plat_id, ROUND(AVG(note), 1) AS note_moyenne, COUNT(*) AS nb_avis
                FROM avis GROUP BY plat_id
            ) r ON r.plat_id = p.id
            LEFT JOIN (
                SELECT cd.plat_id, SUM(cd.quantite) AS total_vendu
                FROM commande_details cd
                INNER JOIN commandes co ON co.id = cd.commande_id AND co.statut <> 'annulee'
                GROUP BY cd.plat_id
            ) s ON s.plat_id = p.id
            {$sqlWhere}
            ORDER BY {$tri}
            LIMIT :limit OFFSET :offset";
    $params['limit'] = $limit;
    $params['offset'] = $offset;
    return ['items' => requete_toutes($sql, $params), 'total' => $total];
}

function plat_par_id(int $id): ?array
{
    return requete_une(
        'SELECT p.id, p.categorie_id, p.nom, p.description, p.prix, p.image, p.calories, p.stock, p.disponible, p.date_creation,
                c.nom AS categorie_nom,
                COALESCE(r.note_moyenne, 0) AS note_moyenne,
                COALESCE(r.nb_avis, 0) AS nb_avis
         FROM plats p
         INNER JOIN categories c ON c.id = p.categorie_id
         LEFT JOIN (
             SELECT plat_id, ROUND(AVG(note), 1) AS note_moyenne, COUNT(*) AS nb_avis
             FROM avis GROUP BY plat_id
         ) r ON r.plat_id = p.id
         WHERE p.id = :id',
        ['id' => $id]
    );
}

function creer_plat(array $data): int
{
    requete(
        'INSERT INTO plats (categorie_id, nom, description, prix, image, calories, stock, disponible, date_creation)
         VALUES (:categorie_id, :nom, :description, :prix, :image, :calories, :stock, :disponible, NOW())',
        [
            'categorie_id' => (int) $data['categorie_id'],
            'nom' => $data['nom'],
            'description' => $data['description'],
            'prix' => number_format((float) $data['prix'], 2, '.', ''),
            'image' => $data['image'],
            'calories' => (int) $data['calories'],
            'stock' => (int) $data['stock'],
            'disponible' => (int) $data['disponible'],
        ]
    );
    return (int) db()->lastInsertId();
}

function modifier_plat(int $id, array $data): void
{
    requete(
        'UPDATE plats
         SET categorie_id = :categorie_id, nom = :nom, description = :description, prix = :prix,
             image = :image, calories = :calories, stock = :stock, disponible = :disponible
         WHERE id = :id',
        [
            'categorie_id' => (int) $data['categorie_id'],
            'nom' => $data['nom'],
            'description' => $data['description'],
            'prix' => number_format((float) $data['prix'], 2, '.', ''),
            'image' => $data['image'],
            'calories' => (int) $data['calories'],
            'stock' => (int) $data['stock'],
            'disponible' => (int) $data['disponible'],
            'id' => $id,
        ]
    );
}

function supprimer_plat(int $id): void
{
    requete('DELETE FROM plats WHERE id = :id', ['id' => $id]);
}

function meilleurs_vendeurs(int $limit): array
{
    return requete_toutes(
        'SELECT p.id, p.categorie_id, p.nom, p.description, p.prix, p.image, p.calories, p.stock, p.disponible,
                c.nom AS categorie_nom, v.quantite_vendue AS total_vendu, v.note_moyenne, v.nb_avis
         FROM v_plats_populaires v
         INNER JOIN plats p ON p.id = v.id
         INNER JOIN categories c ON c.id = p.categorie_id
         WHERE v.quantite_vendue > 0
         ORDER BY v.quantite_vendue DESC, v.note_moyenne DESC
         LIMIT :limit',
        ['limit' => $limit]
    );
}

function plats_prix_superieur_moyenne(): array
{
    return requete_toutes(
        'SELECT p.id, p.nom, p.prix
         FROM plats p
         WHERE p.prix > (SELECT AVG(prix) FROM plats)
         ORDER BY p.prix DESC'
    );
}

function plats_sans_avis(): array
{
    return requete_toutes(
        'SELECT p.id, p.nom
         FROM plats p
         LEFT JOIN avis a ON a.plat_id = p.id
         WHERE a.id IS NULL
         ORDER BY p.nom'
    );
}

function rechercher_plats_et_categories(string $q): array
{
    $like = '%' . like_value($q) . '%';
    return requete_toutes(
        'SELECT p.nom AS libelle, \'plat\' AS type, p.id AS ref_id
         FROM plats p
         WHERE p.nom LIKE :q ESCAPE \'\\\\\' OR p.description LIKE :q2 ESCAPE \'\\\\\'
         UNION
         SELECT c.nom AS libelle, \'categorie\' AS type, c.id AS ref_id
         FROM categories c
         WHERE c.nom LIKE :q3 ESCAPE \'\\\\\'
         ORDER BY libelle
         LIMIT 12',
        ['q' => $like, 'q2' => $like, 'q3' => $like]
    );
}

function avis_du_plat(int $platId): array
{
    return requete_toutes(
        'SELECT a.id, a.note, a.commentaire, a.date_avis, u.prenom, u.nom
         FROM avis a
         INNER JOIN utilisateurs u ON u.id = a.utilisateur_id
         WHERE a.plat_id = :plat
         ORDER BY a.date_avis DESC',
        ['plat' => $platId]
    );
}

function avis_utilisateur_plat(int $platId, int $userId): ?array
{
    return requete_une(
        'SELECT id, note, commentaire FROM avis WHERE plat_id = :plat AND utilisateur_id = :user',
        ['plat' => $platId, 'user' => $userId]
    );
}

function enregistrer_avis(int $platId, int $userId, int $note, string $commentaire): void
{
    requete(
        'INSERT INTO avis (plat_id, utilisateur_id, note, commentaire, date_avis)
         VALUES (:plat, :user, :note, :commentaire, NOW())
         ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire = VALUES(commentaire), date_avis = NOW()',
        ['plat' => $platId, 'user' => $userId, 'note' => $note, 'commentaire' => $commentaire]
    );
}

function menu_jour_par_date(string $date): ?array
{
    return requete_une(
        'SELECT id, date_menu, titre FROM menus_jour WHERE date_menu = :date LIMIT 1',
        ['date' => $date]
    );
}

function plats_menu_du_jour(?string $date = null): array
{
    $date = $date ?? (new DateTime('today'))->format('Y-m-d');
    return requete_toutes(
        'SELECT p.id, p.categorie_id, p.nom, p.description, p.prix, p.image, p.calories, p.stock, p.disponible,
                c.nom AS categorie_nom,
                COALESCE(r.note_moyenne, 0) AS note_moyenne,
                COALESCE(r.nb_avis, 0) AS nb_avis,
                m.titre AS menu_titre, m.date_menu
         FROM menus_jour m
         INNER JOIN menu_jour_plats mp ON mp.menu_id = m.id
         INNER JOIN plats p ON p.id = mp.plat_id
         INNER JOIN categories c ON c.id = p.categorie_id
         LEFT JOIN (
             SELECT plat_id, ROUND(AVG(note), 1) AS note_moyenne, COUNT(*) AS nb_avis
             FROM avis GROUP BY plat_id
         ) r ON r.plat_id = p.id
         WHERE m.date_menu = :date
         ORDER BY c.ordre, p.nom',
        ['date' => $date]
    );
}

function lister_menus_jour(): array
{
    return requete_toutes(
        'SELECT m.id, m.date_menu, m.titre, COUNT(mp.plat_id) AS nb_plats
         FROM menus_jour m
         LEFT JOIN menu_jour_plats mp ON mp.menu_id = m.id
         GROUP BY m.id, m.date_menu, m.titre
         ORDER BY m.date_menu DESC'
    );
}

function ids_plats_menu(int $menuId): array
{
    $rows = requete_toutes('SELECT plat_id FROM menu_jour_plats WHERE menu_id = :id', ['id' => $menuId]);
    return array_map(static fn (array $row): int => (int) $row['plat_id'], $rows);
}

function enregistrer_menu_jour(string $date, string $titre, array $platIds): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $existing = menu_jour_par_date($date);
        if ($existing === null) {
            requete(
                'INSERT INTO menus_jour (date_menu, titre) VALUES (:date, :titre)',
                ['date' => $date, 'titre' => $titre]
            );
            $menuId = (int) $pdo->lastInsertId();
        } else {
            $menuId = (int) $existing['id'];
            requete('UPDATE menus_jour SET titre = :titre WHERE id = :id', ['titre' => $titre, 'id' => $menuId]);
            requete('DELETE FROM menu_jour_plats WHERE menu_id = :id', ['id' => $menuId]);
        }
        $insert = $pdo->prepare('INSERT INTO menu_jour_plats (menu_id, plat_id) VALUES (:menu, :plat)');
        foreach (array_unique(array_map('intval', $platIds)) as $platId) {
            if ($platId > 0 && plat_par_id($platId) !== null) {
                $insert->bindValue(':menu', $menuId, PDO::PARAM_INT);
                $insert->bindValue(':plat', $platId, PDO::PARAM_INT);
                $insert->execute();
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function supprimer_menu_jour(int $id): void
{
    requete('DELETE FROM menus_jour WHERE id = :id', ['id' => $id]);
}

function creer_commande(int $userId, array $panier, string $mode, string $heureRetrait): array
{
    if (!isset(MODES_PAIEMENT[$mode]) || $panier === []) {
        return ['ok' => false, 'error' => COPY['cart_empty']];
    }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $select = $pdo->prepare('SELECT id, nom, prix, stock, disponible FROM plats WHERE id = :id FOR UPDATE');
        $items = [];
        $total = 0.0;
        foreach ($panier as $platId => $qty) {
            $platId = (int) $platId;
            $qty = (int) $qty;
            if ($platId <= 0 || $qty <= 0) {
                throw new RuntimeException(COPY['cart_stock']);
            }
            $select->bindValue(':id', $platId, PDO::PARAM_INT);
            $select->execute();
            $plat = $select->fetch();
            if ($plat === false || (int) $plat['disponible'] !== 1 || (int) $plat['stock'] < $qty) {
                $nom = is_array($plat) ? (string) $plat['nom'] : 'sélectionné';
                throw new RuntimeException('Le plat « ' . $nom . ' » n’est plus disponible en quantité suffisante.');
            }
            $total += round((float) $plat['prix'] * $qty, 2);
            $plat['quantite'] = $qty;
            $items[] = $plat;
        }
        $total = round($total, 2);
        if ($mode === 'solde') {
            $soldeStmt = $pdo->prepare('SELECT solde FROM utilisateurs WHERE id = :id FOR UPDATE');
            $soldeStmt->bindValue(':id', $userId, PDO::PARAM_INT);
            $soldeStmt->execute();
            $solde = (float) $soldeStmt->fetchColumn();
            if ($solde + 0.0001 < $total) {
                throw new RuntimeException(COPY['checkout_balance_low']);
            }
            $debit = $pdo->prepare('UPDATE utilisateurs SET solde = solde - :total WHERE id = :id');
            $debit->bindValue(':total', number_format($total, 2, '.', ''));
            $debit->bindValue(':id', $userId, PDO::PARAM_INT);
            $debit->execute();
        }
        $cmd = $pdo->prepare(
            'INSERT INTO commandes (utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait)
             VALUES (:uid, NOW(), \'en_attente\', :total, :mode, :heure)'
        );
        $cmd->bindValue(':uid', $userId, PDO::PARAM_INT);
        $cmd->bindValue(':total', number_format($total, 2, '.', ''));
        $cmd->bindValue(':mode', $mode);
        $cmd->bindValue(':heure', strlen($heureRetrait) === 5 ? $heureRetrait . ':00' : $heureRetrait);
        $cmd->execute();
        $commandeId = (int) $pdo->lastInsertId();
        $detail = $pdo->prepare(
            'INSERT INTO commande_details (commande_id, plat_id, quantite, prix_unitaire)
             VALUES (:cid, :pid, :qty, :prix)'
        );
        $stock = $pdo->prepare('UPDATE plats SET stock = stock - :qty WHERE id = :id AND stock >= :min');
        $epuise = $pdo->prepare('UPDATE plats SET disponible = 0 WHERE id = :id AND stock = 0');
        foreach ($items as $item) {
            $detail->bindValue(':cid', $commandeId, PDO::PARAM_INT);
            $detail->bindValue(':pid', (int) $item['id'], PDO::PARAM_INT);
            $detail->bindValue(':qty', (int) $item['quantite'], PDO::PARAM_INT);
            $detail->bindValue(':prix', number_format((float) $item['prix'], 2, '.', ''));
            $detail->execute();
            $stock->bindValue(':qty', (int) $item['quantite'], PDO::PARAM_INT);
            $stock->bindValue(':id', (int) $item['id'], PDO::PARAM_INT);
            $stock->bindValue(':min', (int) $item['quantite'], PDO::PARAM_INT);
            $stock->execute();
            if ($stock->rowCount() !== 1) {
                throw new RuntimeException(COPY['cart_stock']);
            }
            $epuise->bindValue(':id', (int) $item['id'], PDO::PARAM_INT);
            $epuise->execute();
        }
        $pdo->commit();
        return ['ok' => true, 'id' => $commandeId];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException) {
            error_log($e->getMessage());
            return ['ok' => false, 'error' => 'La commande n’a pas pu être enregistrée.'];
        }
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

function commandes_utilisateur(int $userId): array
{
    return requete_toutes(
        'SELECT id, utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait
         FROM commandes WHERE utilisateur_id = :id ORDER BY date_commande DESC',
        ['id' => $userId]
    );
}

function commande_par_id(int $id): ?array
{
    return requete_une(
        'SELECT id, utilisateur_id, date_commande, statut, total, mode_paiement, heure_retrait
         FROM commandes WHERE id = :id',
        ['id' => $id]
    );
}

function details_commande(int $commandeId): array
{
    return requete_toutes(
        'SELECT cd.id, cd.quantite, cd.prix_unitaire, p.nom AS plat_nom, p.id AS plat_id
         FROM commande_details cd
         INNER JOIN plats p ON p.id = cd.plat_id
         WHERE cd.commande_id = :id
         ORDER BY p.nom',
        ['id' => $commandeId]
    );
}

function lister_commandes(?string $statut = null): array
{
    $sql = 'SELECT co.id, co.date_commande, co.statut, co.total, co.mode_paiement, co.heure_retrait,
                   u.prenom, u.nom, u.email
            FROM commandes co
            INNER JOIN utilisateurs u ON u.id = co.utilisateur_id';
    $params = [];
    if ($statut !== null && isset(STATUTS_COMMANDE[$statut])) {
        $sql .= ' WHERE co.statut = :statut';
        $params['statut'] = $statut;
    }
    $sql .= ' ORDER BY co.date_commande DESC';
    return requete_toutes($sql, $params);
}

function changer_statut_commande(int $id, string $statut): array
{
    if (!isset(STATUTS_COMMANDE[$statut])) {
        return ['ok' => false, 'error' => 'Statut invalide.'];
    }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT id, utilisateur_id, statut, total, mode_paiement FROM commandes WHERE id = :id FOR UPDATE');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $commande = $stmt->fetch();
        if ($commande === false) {
            throw new RuntimeException('Commande introuvable.');
        }
        if ($commande['statut'] === 'annulee') {
            throw new RuntimeException('Une commande annulée ne peut plus changer de statut.');
        }
        if ($commande['statut'] === $statut) {
            $pdo->commit();
            return ['ok' => true];
        }
        if ($statut === 'annulee') {
            $details = $pdo->prepare('SELECT plat_id, quantite FROM commande_details WHERE commande_id = :id');
            $details->bindValue(':id', $id, PDO::PARAM_INT);
            $details->execute();
            $detailRows = $details->fetchAll();
            $details->closeCursor();
            $restore = $pdo->prepare('UPDATE plats SET stock = stock + :qty, disponible = 1 WHERE id = :pid');
            foreach ($detailRows as $row) {
                $restore->bindValue(':qty', (int) $row['quantite'], PDO::PARAM_INT);
                $restore->bindValue(':pid', (int) $row['plat_id'], PDO::PARAM_INT);
                $restore->execute();
            }
            if ($commande['mode_paiement'] === 'solde') {
                $refund = $pdo->prepare('UPDATE utilisateurs SET solde = solde + :total WHERE id = :uid');
                $refund->bindValue(':total', number_format((float) $commande['total'], 2, '.', ''));
                $refund->bindValue(':uid', (int) $commande['utilisateur_id'], PDO::PARAM_INT);
                $refund->execute();
            }
        }
        $update = $pdo->prepare('UPDATE commandes SET statut = :statut WHERE id = :id');
        $update->bindValue(':statut', $statut);
        $update->bindValue(':id', $id, PDO::PARAM_INT);
        $update->execute();
        $pdo->commit();
        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException) {
            error_log($e->getMessage());
            return ['ok' => false, 'error' => 'Mise à jour impossible.'];
        }
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

function compter_commandes_par_statut(): array
{
    return requete_toutes('SELECT statut, COUNT(*) AS nombre FROM commandes GROUP BY statut ORDER BY statut');
}

function horaires_semaine(): array
{
    return requete_toutes(
        'SELECT id, jour_semaine, service, heure_ouverture, heure_fermeture, ferme
         FROM horaires
         ORDER BY jour_semaine, FIELD(service, \'petit_dejeuner\', \'dejeuner\', \'diner\')'
    );
}

function horaires_par_jour(int $jour): array
{
    return requete_toutes(
        'SELECT id, jour_semaine, service, heure_ouverture, heure_fermeture, ferme
         FROM horaires
         WHERE jour_semaine = :jour
         ORDER BY FIELD(service, \'petit_dejeuner\', \'dejeuner\', \'diner\')',
        ['jour' => $jour]
    );
}

function enregistrer_horaires(array $rows): void
{
    $sql = 'INSERT INTO horaires (jour_semaine, service, heure_ouverture, heure_fermeture, ferme)
            VALUES (:jour, :service, :ouverture, :fermeture, :ferme)
            ON DUPLICATE KEY UPDATE
              heure_ouverture = VALUES(heure_ouverture),
              heure_fermeture = VALUES(heure_fermeture),
              ferme = VALUES(ferme)';
    foreach ($rows as $row) {
        requete($sql, [
            'jour' => (int) $row['jour'],
            'service' => $row['service'],
            'ouverture' => $row['ouverture'],
            'fermeture' => $row['fermeture'],
            'ferme' => (int) $row['ferme'],
        ]);
    }
}

function fermeture_couvrant(string $date): ?array
{
    return requete_une(
        'SELECT id, date_debut, date_fin, motif
         FROM fermetures_exceptionnelles
         WHERE :date BETWEEN date_debut AND date_fin
         ORDER BY date_debut
         LIMIT 1',
        ['date' => $date]
    );
}

function fermetures_a_venir(): array
{
    return requete_toutes(
        'SELECT id, date_debut, date_fin, motif
         FROM fermetures_exceptionnelles
         WHERE date_fin >= CURDATE()
         ORDER BY date_debut'
    );
}

function lister_fermetures(): array
{
    return requete_toutes(
        'SELECT id, date_debut, date_fin, motif
         FROM fermetures_exceptionnelles
         ORDER BY date_debut DESC'
    );
}

function creer_fermeture(string $debut, string $fin, string $motif): int
{
    requete(
        'INSERT INTO fermetures_exceptionnelles (date_debut, date_fin, motif) VALUES (:debut, :fin, :motif)',
        ['debut' => $debut, 'fin' => $fin, 'motif' => $motif]
    );
    return (int) db()->lastInsertId();
}

function supprimer_fermeture(int $id): void
{
    requete('DELETE FROM fermetures_exceptionnelles WHERE id = :id', ['id' => $id]);
}

function places_par_creneau(string $date): array
{
    $rows = requete_toutes(
        'SELECT creneau, SUM(nb_personnes) AS places
         FROM reservations
         WHERE date_reservation = :date AND statut <> \'annulee\'
         GROUP BY creneau',
        ['date' => $date]
    );
    $map = [];
    foreach ($rows as $row) {
        $map[substr((string) $row['creneau'], 0, 5)] = (int) $row['places'];
    }
    return $map;
}

function creneaux_complets(int $capacite): array
{
    return requete_toutes(
        'SELECT date_reservation, creneau, SUM(nb_personnes) AS places
         FROM reservations
         WHERE statut <> \'annulee\' AND date_reservation >= CURDATE()
         GROUP BY date_reservation, creneau
         HAVING SUM(nb_personnes) >= :capacite
         ORDER BY date_reservation, creneau',
        ['capacite' => $capacite]
    );
}

function creer_reservation(int $userId, string $date, string $creneau, int $nb, string $commentaire): array
{
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $insert = $pdo->prepare(
            'INSERT INTO reservations (utilisateur_id, date_reservation, creneau, nb_personnes, statut, commentaire, date_creation)
             VALUES (:uid, :date, :creneau, :nb, \'en_attente\', :commentaire, NOW())'
        );
        $insert->bindValue(':uid', $userId, PDO::PARAM_INT);
        $insert->bindValue(':date', $date);
        $insert->bindValue(':creneau', $creneau . ':00');
        $insert->bindValue(':nb', $nb, PDO::PARAM_INT);
        $insert->bindValue(':commentaire', $commentaire);
        $insert->execute();
        $id = (int) $pdo->lastInsertId();
        $sum = $pdo->prepare(
            'SELECT nb_personnes
             FROM reservations
             WHERE date_reservation = :date AND creneau = :creneau AND statut <> \'annulee\'
             FOR UPDATE'
        );
        $sum->bindValue(':date', $date);
        $sum->bindValue(':creneau', $creneau . ':00');
        $sum->execute();
        $sumRows = $sum->fetchAll();
        $sum->closeCursor();
        $places = 0;
        foreach ($sumRows as $row) {
            $places += (int) $row['nb_personnes'];
        }
        if ($places > capacite_creneau()) {
            throw new RuntimeException(COPY['reserve_full']);
        }
        $pdo->commit();
        return ['ok' => true, 'id' => $id];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException) {
            error_log($e->getMessage());
            return ['ok' => false, 'error' => 'La réservation n’a pas pu être enregistrée.'];
        }
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

function reservations_utilisateur(int $userId): array
{
    return requete_toutes(
        'SELECT id, date_reservation, creneau, nb_personnes, statut, commentaire, date_creation
         FROM reservations
         WHERE utilisateur_id = :id
         ORDER BY date_reservation DESC, creneau DESC',
        ['id' => $userId]
    );
}

function annuler_reservation(int $id, int $userId): bool
{
    $stmt = requete(
        'UPDATE reservations
         SET statut = \'annulee\'
         WHERE id = :id AND utilisateur_id = :uid AND statut <> \'annulee\' AND date_reservation >= CURDATE()',
        ['id' => $id, 'uid' => $userId]
    );
    return $stmt->rowCount() > 0;
}

function lister_reservations(?string $statut = null): array
{
    $sql = 'SELECT r.id, r.date_reservation, r.creneau, r.nb_personnes, r.statut, r.commentaire, r.date_creation,
                   u.prenom, u.nom, u.email
            FROM reservations r
            INNER JOIN utilisateurs u ON u.id = r.utilisateur_id';
    $params = [];
    if ($statut !== null && isset(STATUTS_RESERVATION[$statut])) {
        $sql .= ' WHERE r.statut = :statut';
        $params['statut'] = $statut;
    }
    $sql .= ' ORDER BY r.date_reservation DESC, r.creneau DESC';
    return requete_toutes($sql, $params);
}

function changer_statut_reservation(int $id, string $statut): void
{
    if (!isset(STATUTS_RESERVATION[$statut])) {
        return;
    }
    requete('UPDATE reservations SET statut = :statut WHERE id = :id', ['statut' => $statut, 'id' => $id]);
}

function tous_parametres(): array
{
    $rows = requete_toutes('SELECT cle, valeur FROM parametres ORDER BY cle');
    $map = [];
    foreach ($rows as $row) {
        $map[(string) $row['cle']] = (string) $row['valeur'];
    }
    return $map;
}

function definir_parametre(string $cle, string $valeur): void
{
    requete(
        'INSERT INTO parametres (cle, valeur) VALUES (:cle, :valeur)
         ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)',
        ['cle' => $cle, 'valeur' => $valeur]
    );
}

function creer_message(string $nom, string $email, string $sujet, string $message): int
{
    requete(
        'INSERT INTO messages_contact (nom, email, sujet, message, lu, date_envoi)
         VALUES (:nom, :email, :sujet, :message, 0, NOW())',
        ['nom' => $nom, 'email' => $email, 'sujet' => $sujet, 'message' => $message]
    );
    return (int) db()->lastInsertId();
}

function lister_messages(): array
{
    return requete_toutes(
        'SELECT id, nom, email, sujet, message, lu, date_envoi
         FROM messages_contact
         ORDER BY lu ASC, date_envoi DESC'
    );
}

function message_par_id(int $id): ?array
{
    return requete_une(
        'SELECT id, nom, email, sujet, message, lu, date_envoi FROM messages_contact WHERE id = :id',
        ['id' => $id]
    );
}

function marquer_message_lu(int $id): void
{
    requete('UPDATE messages_contact SET lu = 1 WHERE id = :id', ['id' => $id]);
}

function supprimer_message(int $id): void
{
    requete('DELETE FROM messages_contact WHERE id = :id', ['id' => $id]);
}

function compter_messages_non_lus(): int
{
    return (int) requete('SELECT COUNT(*) FROM messages_contact WHERE lu = 0')->fetchColumn();
}

function stats_dashboard(): array
{
    $row = requete_une(
        'SELECT
            (SELECT COUNT(*) FROM commandes WHERE DATE(date_commande) = CURDATE()) AS commandes_jour,
            (SELECT COALESCE(SUM(total), 0) FROM commandes WHERE statut <> \'annulee\' AND DATE(date_commande) = CURDATE()) AS ca_jour,
            (SELECT COALESCE(SUM(total), 0) FROM commandes WHERE statut <> \'annulee\' AND YEAR(date_commande) = YEAR(CURDATE()) AND MONTH(date_commande) = MONTH(CURDATE())) AS ca_mois,
            (SELECT COUNT(*) FROM utilisateurs WHERE role = \'client\' AND actif = 1) AS clients_actifs,
            (SELECT COUNT(*) FROM reservations WHERE date_reservation = CURDATE() AND statut <> \'annulee\') AS reservations_jour,
            (SELECT COUNT(*) FROM messages_contact WHERE lu = 0) AS messages_non_lus,
            (SELECT COUNT(*) FROM plats) AS nb_plats,
            (SELECT COUNT(*) FROM commandes WHERE statut <> \'annulee\') AS commandes_total'
    );
    return $row ?? [];
}

function revenus_recents(int $jours = 7): array
{
    $start = (new DateTime('today'))->modify('-' . max(1, $jours - 1) . ' days')->format('Y-m-d');
    return requete_toutes(
        'SELECT jour, chiffre_affaires AS chiffre, nb_commandes
         FROM v_stats_ventes
         WHERE jour >= :start
         ORDER BY jour',
        ['start' => $start]
    );
}

function lire_vue_commandes(int $limit = 8): array
{
    return requete_toutes(
        'SELECT commande_id, date_commande, statut, total, prenom, nom, plat_nom, quantite
         FROM v_commandes_detaillees
         ORDER BY date_commande DESC, commande_id DESC
         LIMIT :limit',
        ['limit' => $limit]
    );
}
