<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

require_login();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $ok = annuler_reservation((int) ($_POST['id'] ?? 0), (int) $user['id']);
    flash($ok ? 'success' : 'error', $ok ? COPY['reservations_cancelled'] : COPY['reservations_cancel_denied']);
    redirect('mes-reservations.php');
}

$page_title = COPY['reservations_title'];
$page_key = 'reservation';
$reservations = reservations_utilisateur((int) $user['id']);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container stack">
        <div class="section-head">
            <h1><?= e(COPY['reservations_title']) ?></h1>
            <a class="btn btn--primary" href="<?= e(url('reservation.php')) ?>"><?= e(COPY['reserve_submit']) ?></a>
        </div>
        <?php if ($reservations === []): ?>
            <p><?= e(COPY['reservations_empty']) ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th><?= e(COPY['date']) ?></th>
                            <th><?= e(COPY['reserve_slot']) ?></th>
                            <th><?= e(COPY['reserve_people']) ?></th>
                            <th><?= e(COPY['status']) ?></th>
                            <th><?= e(COPY['reserve_comment']) ?></th>
                            <th><?= e(COPY['actions']) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $reservation): ?>
                            <tr>
                                <td><?= e(format_date($reservation['date_reservation'])) ?></td>
                                <td><?= e(format_heure($reservation['creneau'])) ?></td>
                                <td><?= (int) $reservation['nb_personnes'] ?></td>
                                <td><span class="badge badge--<?= e($reservation['statut']) ?>"><?= e(statut_reservation_label($reservation['statut'])) ?></span></td>
                                <td><?= e($reservation['commentaire']) ?></td>
                                <td>
                                    <?php if ($reservation['statut'] !== 'annulee' && $reservation['date_reservation'] >= (new DateTime('today'))->format('Y-m-d')): ?>
                                        <form method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $reservation['id'] ?>">
                                            <button class="btn btn--ghost" type="submit"><?= e(COPY['reservations_cancel']) ?></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
