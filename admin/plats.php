<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_admin();

$errors = [];
$edit = null;
$page = max(1, (int) ($_GET['page'] ?? $_POST['page'] ?? 1));
if (isset($_GET['edit'])) {
    $edit = plat_par_id((int) $_GET['edit']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_string('action');
    try {
        if ($action === 'delete') {
            $plat = plat_par_id((int) ($_POST['id'] ?? 0));
            supprimer_plat((int) ($_POST['id'] ?? 0));
            if ($plat !== null) {
                supprimer_image_locale((string) $plat['image']);
            }
            flash('success', COPY['deleted']);
            redirect('admin/plats.php?page=' . $page);
        }
        $data = [
            'categorie_id' => (int) ($_POST['categorie_id'] ?? 0),
            'nom' => post_string('nom'),
            'description' => post_string('description'),
            'prix' => (float) str_replace(',', '.', post_string('prix')),
            'calories' => (int) ($_POST['calories'] ?? 0),
            'stock' => (int) ($_POST['stock'] ?? 0),
            'disponible' => isset($_POST['disponible']) ? 1 : 0,
            'image' => post_string('image_actuelle'),
        ];
        if ($data['nom'] === '' || $data['description'] === '' || categorie_par_id($data['categorie_id']) === null) {
            $errors[] = COPY['required'];
        }
        if ($data['prix'] <= 0 || $data['calories'] < 0 || $data['stock'] < 0) {
            $errors[] = COPY['contact_invalid'];
        }
        $upload = upload_plat_image($_FILES['image'] ?? []);
        if ($upload['ok']) {
            if ($data['image'] !== '') {
                supprimer_image_locale($data['image']);
            }
            $data['image'] = $upload['path'];
        } elseif (($upload['error'] ?? '') !== 'nofile') {
            $errors[] = $upload['error'];
        }
        if ($action === 'create' && $data['image'] === '') {
            $errors[] = COPY['upload_required'];
        }
        if ($errors === []) {
            if ($action === 'update') {
                modifier_plat((int) ($_POST['id'] ?? 0), $data);
            } else {
                creer_plat($data);
            }
            flash('success', COPY['saved']);
            redirect('admin/plats.php?page=' . $page);
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        flash('error', COPY['delete_blocked']);
        redirect('admin/plats.php?page=' . $page);
    }
}

$page_title = 'Plats';
$admin_key = 'plats';
$categories = lister_categories();
$plats = lister_plats([
    'limit' => PER_PAGE,
    'offset' => ($page - 1) * PER_PAGE,
    'tri' => 'nom',
]);
$pagination = pagination_state($page, (int) $plats['total']);
if ($pagination['page'] !== $page) {
    $page = $pagination['page'];
    $plats = lister_plats([
        'limit' => PER_PAGE,
        'offset' => $pagination['offset'],
        'tri' => 'nom',
    ]);
}
$form = $edit ?? [
    'id' => 0,
    'categorie_id' => (int) ($categories[0]['id'] ?? 0),
    'nom' => '',
    'description' => '',
    'prix' => '',
    'calories' => 0,
    'stock' => 0,
    'disponible' => 1,
    'image' => '',
];
require __DIR__ . '/includes/admin_header.php';
?>
<?php render_errors($errors); ?>
<form class="admin-form summary" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="page" value="<?= $page ?>">
    <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
    <input type="hidden" name="id" value="<?= (int) ($form['id'] ?? 0) ?>">
    <input type="hidden" name="image_actuelle" value="<?= e((string) ($form['image'] ?? '')) ?>">
    <h2><?= e($edit ? COPY['edit'] : COPY['create']) ?></h2>
    <label>Nom <input name="nom" required maxlength="120" value="<?= e((string) $form['nom']) ?>"></label>
    <label>Description <textarea name="description" required><?= e((string) $form['description']) ?></textarea></label>
    <label>Catégorie
        <select name="categorie_id" required>
            <?php foreach ($categories as $categorie): ?>
                <option value="<?= (int) $categorie['id'] ?>"<?= (int) $form['categorie_id'] === (int) $categorie['id'] ? ' selected' : '' ?>><?= e($categorie['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Prix (MAD) <input name="prix" required inputmode="decimal" value="<?= e((string) $form['prix']) ?>"></label>
    <label>Calories <input type="number" name="calories" min="0" required value="<?= (int) $form['calories'] ?>"></label>
    <label>Stock <input type="number" name="stock" min="0" required value="<?= (int) $form['stock'] ?>"></label>
    <label class="check"><input type="checkbox" name="disponible" value="1"<?= (int) $form['disponible'] === 1 ? ' checked' : '' ?>> <?= e(COPY['available']) ?></label>
    <label>Image <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif"<?= $edit ? '' : ' required' ?>></label>
    <?php if (!empty($form['image'])): ?>
        <img src="<?= e(image_url((string) $form['image'])) ?>" alt="" width="120">
    <?php endif; ?>
    <button class="btn btn--primary" type="submit"><?= e(COPY['save']) ?></button>
</form>

<label><?= e(COPY['search_table']) ?>
    <input type="search" data-table-search="table-plats" placeholder="<?= e(COPY['search_placeholder']) ?>">
</label>
<div class="table-wrap">
    <table id="table-plats">
        <thead><tr><th>Plat</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($plats['items'] as $plat): ?>
            <tr>
                <td><?= e($plat['nom']) ?></td>
                <td><?= e($plat['categorie_nom']) ?></td>
                <td><?= e(format_prix($plat['prix'])) ?></td>
                <td><?= (int) $plat['stock'] ?></td>
                <td class="inline-form">
                    <a class="btn btn--ghost" href="<?= e(url('admin/plats.php?edit=' . (int) $plat['id'] . '&page=' . $page)) ?>"><?= e(COPY['edit']) ?></a>
                    <form method="post" data-confirm="<?= e(COPY['confirm_delete']) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="page" value="<?= $page ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $plat['id'] ?>">
                        <button class="btn btn--danger" type="submit"><?= e(COPY['delete']) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php render_pagination($pagination['page'], $pagination['pages'], [], 'admin/plats.php'); ?>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
