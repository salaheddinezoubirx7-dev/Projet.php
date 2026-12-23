<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $statut = post_string('statut');
    $result = changer_statut_commande((int) ($_POST['id'] ?? 0), $statut);
    flash($result['ok'] ? 'success' : 'error', $result['ok'] ? COPY['saved'] : $result['error']);
    redirect('admin/commandes.php');
}

$filtre = (string) ($_GET['statut'] ?? '');
if (!isset(STATUTS_COMMANDE[$filtre])) {
    $filtre = '';
}
$commandes = lister_commandes($filtre !== '' ? $filtre : null);
$page_title = 'Commandes';
$admin_key = 'commandes';
require __DIR__ . '/includes/admin_header.php';
?>
<form class="inline-form" method="get">
    <label><?= e(COPY['status']) ?>
        <select name="statut">
            <option value="">Tous</option>
            <?php foreach (STATUTS_COMMANDE as $code => $label): ?>
                <option value="<?= e($code) ?>"<?= $filtre === $code ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="btn btn--ghost" type="submit"><?= e(COPY['filter_submit']) ?></button>
</form>
<label><?= e(COPY['search_table']) ?><input type="search" data-table-search="table-commandes"></label>
<div class="table-wrap">
    <table id="table-commandes">
        <thead><tr><th>#</th><th><?= e(COPY['user']) ?></th><th><?= e(COPY['date']) ?></th><th><?= e(COPY['total']) ?></th><th>Retrait</th><th><?= e(COPY['status']) ?></th><th>Détail</th></tr></thead>
        <tbody>
        <?php foreach ($commandes as $commande): ?>
            <tr>
                <td><?= (int) $commande['id'] ?></td>
                <td><?= e($commande['prenom'] . ' ' . $commande['nom']) ?><br><?= e($commande['email']) ?></td>
                <td><?= e(format_datetime($commande['date_commande'])) ?></td>
                <td><?= e(format_prix($commande['total'])) ?><br><?= e(mode_paiement_label($commande['mode_paiement'])) ?></td>
                <td><?= e(format_heure($commande['heure_retrait'])) ?></td>
                <td>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $commande['id'] ?>">
                        <select name="statut">
                            <?php foreach (STATUTS_COMMANDE as $code => $label): ?>
                                <option value="<?= e($code) ?>"<?= $commande['statut'] === $code ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn--primary" type="submit"><?= e(COPY['save']) ?></button>
                    </form>
                </td>
                <td>
                    <?php foreach (details_commande((int) $commande['id']) as $detail): ?>
                        <?= (int) $detail['quantite'] ?> × <?= e($detail['plat_nom']) ?><br>
                    <?php endforeach; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
