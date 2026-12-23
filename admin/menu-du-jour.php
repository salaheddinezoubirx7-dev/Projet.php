<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_admin();

$date = (string) ($_GET['date'] ?? $_POST['date'] ?? (new DateTime('today'))->format('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = (new DateTime('today'))->format('Y-m-d');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (post_string('action') === 'delete') {
        $menu = menu_jour_par_date(post_string('date'));
        if ($menu !== null) {
            supprimer_menu_jour((int) $menu['id']);
        }
        flash('success', COPY['deleted']);
        redirect('admin/menu-du-jour.php');
    }
    $titre = post_string('titre');
    $ids = array_map('intval', $_POST['plats'] ?? []);
    if ($titre === '') {
        flash('error', COPY['required']);
        redirect('admin/menu-du-jour.php?date=' . rawurlencode($date));
    }
    enregistrer_menu_jour($date, $titre, $ids);
    flash('success', COPY['saved']);
    redirect('admin/menu-du-jour.php?date=' . rawurlencode($date));
}

$menu = menu_jour_par_date($date);
$selected = $menu ? ids_plats_menu((int) $menu['id']) : [];
$plats = lister_plats(['limit' => 200, 'offset' => 0, 'tri' => 'nom'])['items'];
$menus = lister_menus_jour();
$page_title = 'Menu du jour';
$admin_key = 'menu';
require __DIR__ . '/includes/admin_header.php';
?>
<form class="inline-form" method="get">
    <label>Date <input type="date" name="date" value="<?= e($date) ?>"></label>
    <button class="btn btn--ghost" type="submit">Voir</button>
</form>
<form class="admin-form summary" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="date" value="<?= e($date) ?>">
    <label>Titre <input name="titre" required maxlength="150" value="<?= e((string) ($menu['titre'] ?? 'Menu du jour')) ?>"></label>
    <fieldset>
        <legend>Plats</legend>
        <?php foreach ($plats as $plat): ?>
            <label class="check">
                <input type="checkbox" name="plats[]" value="<?= (int) $plat['id'] ?>"<?= in_array((int) $plat['id'], $selected, true) ? ' checked' : '' ?>>
                <?= e($plat['nom']) ?>
            </label>
        <?php endforeach; ?>
    </fieldset>
    <button class="btn btn--primary" type="submit"><?= e(COPY['save']) ?></button>
</form>
<?php if ($menu): ?>
    <form method="post" data-confirm="<?= e(COPY['confirm_delete']) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="date" value="<?= e($date) ?>">
        <button class="btn btn--danger" type="submit"><?= e(COPY['delete']) ?></button>
    </form>
<?php endif; ?>
<div class="table-wrap section">
    <table>
        <thead><tr><th>Date</th><th>Titre</th><th>Plats</th></tr></thead>
        <tbody>
        <?php foreach ($menus as $item): ?>
            <tr>
                <td><a href="<?= e(url('admin/menu-du-jour.php?date=' . $item['date_menu'])) ?>"><?= e(format_date($item['date_menu'])) ?></a></td>
                <td><?= e($item['titre']) ?></td>
                <td><?= (int) $item['nb_plats'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
