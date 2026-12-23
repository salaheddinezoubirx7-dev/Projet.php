<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_admin();

$me = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $actif = (int) ($_POST['actif'] ?? 0) === 1 ? 1 : 0;
    if ($id === (int) $me['id'] && $actif === 0) {
        flash('error', COPY['cannot_disable_self']);
    } else {
        definir_actif_utilisateur($id, $actif);
        flash('success', COPY['saved']);
    }
    redirect('admin/utilisateurs.php');
}

$page_title = 'Utilisateurs';
$admin_key = 'utilisateurs';
$users = lister_utilisateurs();
$sans = clients_sans_commande();
$sansIds = array_map(static fn (array $row): int => (int) $row['id'], $sans);
require __DIR__ . '/includes/admin_header.php';
?>
<p><?= e(COPY['clients_without_orders']) ?> : <?= count($sans) ?></p>
<label><?= e(COPY['search_table']) ?><input type="search" data-table-search="table-users"></label>
<div class="table-wrap">
    <table id="table-users">
        <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Solde</th><th>État</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?= e($user['prenom'] . ' ' . $user['nom']) ?><?php if (in_array((int) $user['id'], $sansIds, true)): ?> <span class="badge badge--warning"><?= e(COPY['clients_without_orders']) ?></span><?php endif; ?></td>
                <td><?= e($user['email']) ?><br><?= e((string) $user['faculte']) ?></td>
                <td><?= e(ROLES[$user['role']] ?? $user['role']) ?></td>
                <td><?= e(format_prix($user['solde'])) ?></td>
                <td><?= (int) $user['actif'] === 1 ? e(COPY['active']) : e(COPY['inactive']) ?></td>
                <td>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                        <input type="hidden" name="actif" value="<?= (int) $user['actif'] === 1 ? 0 : 1 ?>">
                        <button class="btn btn--ghost" type="submit"><?= (int) $user['actif'] === 1 ? e(COPY['deactivate']) : e(COPY['activate']) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
