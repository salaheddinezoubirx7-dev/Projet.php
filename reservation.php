<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

require_login();
$user = current_user();
$page_title = COPY['reserve_title'];
$page_key = 'reservation';
$planning = planning_reservation();
$errors = [];
$values = [
    'date' => (string) ($_POST['date'] ?? array_key_first($planning)),
    'service' => (string) ($_POST['service'] ?? 'dejeuner'),
    'creneau' => (string) ($_POST['creneau'] ?? ''),
    'nb_personnes' => (string) ($_POST['nb_personnes'] ?? '1'),
    'commentaire' => (string) ($_POST['commentaire'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $nb = (int) $values['nb_personnes'];
    $error = creneau_reservable($values['date'], $values['service'], $values['creneau'], $nb);
    if ($error !== null) {
        $errors[] = $error;
    }
    if (mb_strlen($values['commentaire']) > 500) {
        $errors[] = COPY['reserve_invalid'];
    }
    if ($errors === []) {
        $result = creer_reservation((int) $user['id'], $values['date'], $values['creneau'], $nb, $values['commentaire']);
        if ($result['ok']) {
            flash('success', COPY['reserve_ok']);
            redirect('mes-reservations.php');
        }
        $errors[] = $result['error'];
    }
}

$page_script = 'reservation.js';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container reserve-grid">
        <section>
            <h1><?= e(COPY['reserve_title']) ?></h1>
            <p><?= e(COPY['reserve_intro']) ?></p>
            <?php render_errors($errors); ?>
            <form class="stack auth-card" method="post" id="reservation-form">
                <?= csrf_field() ?>
                <label><?= e(COPY['reserve_date']) ?>
                    <input type="date" name="date" id="date" required min="<?= e(array_key_first($planning)) ?>" max="<?= e(array_key_last($planning)) ?>" value="<?= e($values['date']) ?>">
                </label>
                <label><?= e(COPY['reserve_service']) ?>
                    <select name="service" id="service" required>
                        <?php foreach (SERVICES as $code => $label): ?>
                            <option value="<?= e($code) ?>"<?= $values['service'] === $code ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label><?= e(COPY['reserve_slot']) ?>
                    <select name="creneau" id="creneau" required></select>
                </label>
                <label><?= e(COPY['reserve_people']) ?>
                    <input type="number" name="nb_personnes" min="1" max="<?= (int) places_max_reservation() ?>" required value="<?= e($values['nb_personnes']) ?>">
                </label>
                <label><?= e(COPY['reserve_comment']) ?>
                    <textarea name="commentaire" maxlength="500"><?= e($values['commentaire']) ?></textarea>
                </label>
                <button class="btn btn--primary" type="submit"><?= e(COPY['reserve_submit']) ?></button>
            </form>
            <script type="application/json" id="planning-data"><?= json_encode($planning, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
            <script type="application/json" id="planning-labels"><?= json_encode([
                'remaining' => COPY['reserve_remaining'],
                'full' => COPY['reserve_full_label'],
                'past' => COPY['reserve_past'],
                'closed' => COPY['hours_closed'],
                'selected' => $values['creneau'],
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
        </section>
        <aside class="summary">
            <h2><?= e(COPY['footer_hours']) ?></h2>
            <?php render_badge_ouverture(); ?>
            <?php render_horaires_jour(etat_restaurant()['horaires']); ?>
            <p><a href="<?= e(url('horaires.php')) ?>">Horaires</a></p>
        </aside>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
