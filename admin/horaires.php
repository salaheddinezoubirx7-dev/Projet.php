<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_string('action');
    if ($action === 'horaires') {
        $rows = [];
        $posted = $_POST['horaires'] ?? [];
        if (is_array($posted)) {
            foreach (JOURS as $jour => $nom) {
                foreach (SERVICES as $service => $label) {
                    $cell = $posted[$jour][$service] ?? [];
                    $ouverture = is_array($cell) ? (string) ($cell['ouverture'] ?? '08:00') : '08:00';
                    $fermeture = is_array($cell) ? (string) ($cell['fermeture'] ?? '10:00') : '10:00';
                    $ferme = is_array($cell) && isset($cell['ferme']) ? 1 : 0;
                    if (!preg_match('/^\d{2}:\d{2}$/', $ouverture) || !preg_match('/^\d{2}:\d{2}$/', $fermeture)) {
                        flash('error', COPY['contact_invalid']);
                        redirect('admin/horaires.php');
                    }
                    $rows[] = [
                        'jour' => $jour,
                        'service' => $service,
                        'ouverture' => $ouverture . ':00',
                        'fermeture' => $fermeture . ':00',
                        'ferme' => $ferme,
                    ];
                }
            }
        }
        enregistrer_horaires($rows);
        flash('success', COPY['saved']);
        redirect('admin/horaires.php');
    }
    if ($action === 'fermeture') {
        $debut = post_string('date_debut');
        $fin = post_string('date_fin');
        $motif = post_string('motif');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $debut) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fin) || $fin < $debut || $motif === '') {
            flash('error', COPY['contact_invalid']);
        } else {
            creer_fermeture($debut, $fin, $motif);
            flash('success', COPY['saved']);
        }
        redirect('admin/horaires.php');
    }
    if ($action === 'supprimer_fermeture') {
        supprimer_fermeture((int) ($_POST['id'] ?? 0));
        flash('success', COPY['deleted']);
        redirect('admin/horaires.php');
    }
}

$byDay = [];
foreach (horaires_semaine() as $row) {
    $byDay[(int) $row['jour_semaine']][$row['service']] = $row;
}
$fermetures = lister_fermetures();
$page_title = 'Horaires';
$admin_key = 'horaires';
require __DIR__ . '/includes/admin_header.php';
?>
<?php render_badge_ouverture(); ?>
<form method="post" class="section">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="horaires">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Jour</th><?php foreach (SERVICES as $label): ?><th><?= e($label) ?></th><?php endforeach; ?></tr>
            </thead>
            <tbody>
            <?php foreach (JOURS as $jour => $nom): ?>
                <tr>
                    <th><?= e($nom) ?></th>
                    <?php foreach (SERVICES as $service => $label): ?>
                        <?php $row = $byDay[$jour][$service] ?? ['heure_ouverture' => '08:00:00', 'heure_fermeture' => '10:00:00', 'ferme' => 1]; ?>
                        <td>
                            <input type="time" name="horaires[<?= (int) $jour ?>][<?= e($service) ?>][ouverture]" value="<?= e(format_heure($row['heure_ouverture'])) ?>" required>
                            <input type="time" name="horaires[<?= (int) $jour ?>][<?= e($service) ?>][fermeture]" value="<?= e(format_heure($row['heure_fermeture'])) ?>" required>
                            <label class="check"><input type="checkbox" name="horaires[<?= (int) $jour ?>][<?= e($service) ?>][ferme]" value="1"<?= (int) $row['ferme'] === 1 ? ' checked' : '' ?>> <?= e(COPY['hours_closed']) ?></label>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <button class="btn btn--primary" type="submit"><?= e(COPY['save']) ?></button>
</form>

<section class="section">
    <h2><?= e(COPY['hours_closures']) ?></h2>
    <form class="admin-form summary" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="fermeture">
        <label>Début <input type="date" name="date_debut" required></label>
        <label>Fin <input type="date" name="date_fin" required></label>
        <label>Motif <input name="motif" required maxlength="200"></label>
        <button class="btn btn--primary" type="submit"><?= e(COPY['create']) ?></button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Du</th><th>Au</th><th>Motif</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($fermetures as $fermeture): ?>
                <tr>
                    <td><?= e(format_date($fermeture['date_debut'])) ?></td>
                    <td><?= e(format_date($fermeture['date_fin'])) ?></td>
                    <td><?= e($fermeture['motif']) ?></td>
                    <td>
                        <form method="post" data-confirm="<?= e(COPY['confirm_delete']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="supprimer_fermeture">
                            <input type="hidden" name="id" value="<?= (int) $fermeture['id'] ?>">
                            <button class="btn btn--danger" type="submit"><?= e(COPY['delete']) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
