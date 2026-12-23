<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_admin();

$errors = [];
$edit = isset($_GET['edit']) ? categorie_par_id((int) $_GET['edit']) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_string('action');
    try {
        if ($action === 'delete') {
            supprimer_categorie((int) ($_POST['id'] ?? 0));
            flash('success', COPY['deleted']);
            redirect('admin/categories.php');
        }
        $nom = post_string('nom');
        $description = post_string('description');
        $ordre = (int) ($_POST['ordre'] ?? 0);
        if ($nom === '' || mb_strlen($nom) > 80) {
            $errors[] = COPY['required'];
        }
        if ($errors === []) {
            if ($action === 'update') {
                modifier_categorie((int) ($_POST['id'] ?? 0), $nom, $description, $ordre);
            } else {
                creer_categorie($nom, $description, $ordre);
            }
            flash('success', COPY['saved']);
            redirect('admin/categories.php');
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        flash('error', COPY['delete_blocked']);
        redirect('admin/categories.php');
    }
}

$page_title = 'Catégories';
$admin_key = 'categories';
$categories = lister_categories();
require __DIR__ . '/includes/admin_header.php';
?>
<?php render_errors($errors); ?>
<form class="admin-form summary" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
    <label>Nom <input name="nom" required maxlength="80" value="<?= e((string) ($edit['nom'] ?? '')) ?>"></label>
    <label>Description <input name="description" maxlength="255" value="<?= e((string) ($edit['description'] ?? '')) ?>"></label>
    <label>Ordre <input type="number" name="ordre" value="<?= (int) ($edit['ordre'] ?? 0) ?>"></label>
    <button class="btn btn--primary" type="submit"><?= e(COPY['save']) ?></button>
</form>
<div class="table-wrap">
    <table>
        <thead><tr><th>Nom</th><th>Ordre</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($categories as $categorie): ?>
            <tr>
                <td><?= e($categorie['nom']) ?><br><span><?= e($categorie['description']) ?></span></td>
                <td><?= (int) $categorie['ordre'] ?></td>
                <td class="inline-form">
                    <a class="btn btn--ghost" href="<?= e(url('admin/categories.php?edit=' . (int) $categorie['id'])) ?>"><?= e(COPY['edit']) ?></a>
                    <form method="post" data-confirm="<?= e(COPY['confirm_delete']) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $categorie['id'] ?>">
                        <button class="btn btn--danger" type="submit"><?= e(COPY['delete']) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
