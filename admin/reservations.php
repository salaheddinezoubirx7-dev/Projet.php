<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $statut = post_string('statut');
    if (isset(STATUTS_RESERVATION[$statut])) {
        changer_statut_reservation((int) ($_POST['id'] ?? 0), $statut);
        flash('success', COPY['saved']);
    }
    redirect('admin/reservations.php');
}

$filtre = (string) ($_GET['statut'] ?? '');
if (!isset(STATUTS_RESERVATION[$filtre])) {
    $filtre = '';
}
$reservations = lister_reservations($filtre !== '' ? $filtre : null);
$complets = creneaux_complets(capacite_creneau());
$page_title = 'Réservations';
$admin_key = 'reservations';
require __DIR__ . '/includes/admin_header.php';
?>
<section class="summary">
    <h2><?= e(COPY['full_slots']) ?></h2>
    <?php if ($complets === []): ?>
        <p><?= e(COPY['no_data']) ?></p>
    <?php else: ?>
        <ul>
            <?php foreach ($complets as $slot): ?>
                <li><?= e(format_date($slot['date_reservation'])) ?> <?= e(format_heure($slot['creneau'])) ?> · <?= (int) $slot['places'] ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<form class="inline-form section" method="get">
    <label><?= e(COPY['status']) ?>
        <select name="statut">
            <option value="">Tous</option>
            <?php foreach (STATUTS_RESERVATION as $code => $label): ?>
                <option value="<?= e($code) ?>"<?= $filtre === $code ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="btn btn--ghost" type="submit"><?= e(COPY['filter_submit']) ?></button>
</form>
<div class="table-wrap">
    <table>
        <thead><tr><th><?= e(COPY['user']) ?></th><th><?= e(COPY['date']) ?></th><th>Créneau</th><th>Pers.</th><th>Note</th><th><?= e(COPY['status']) ?></th></tr></thead>
        <tbody>
        <?php foreach ($reservations as $reservation): ?>
            <tr>
                <td><?= e($reservation['prenom'] . ' ' . $reservation['nom']) ?><br><?= e($reservation['email']) ?></td>
                <td><?= e(format_date($reservation['date_reservation'])) ?></td>
                <td><?= e(format_heure($reservation['creneau'])) ?></td>
                <td><?= (int) $reservation['nb_personnes'] ?></td>
                <td><?= e($reservation['commentaire']) ?></td>
                <td>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $reservation['id'] ?>">
                        <select name="statut">
                            <?php foreach (STATUTS_RESERVATION as $code => $label): ?>
                                <option value="<?= e($code) ?>"<?= $reservation['statut'] === $code ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn--primary" type="submit"><?= e(COPY['save']) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
