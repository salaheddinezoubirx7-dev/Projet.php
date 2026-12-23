<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$id = (int) ($_GET['id'] ?? 0);
$plat = $id > 0 ? plat_par_id($id) : null;
if ($plat === null) {
    http_response_code(404);
    $page_title = COPY['not_found_title'];
    $page_key = '';
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/includes/navbar.php';
    echo '<main id="contenu"><div class="container"><h1>' . e(COPY['not_found_title']) . '</h1><p>' . e(COPY['not_found_text']) . '</p><p><a class="btn btn--primary" href="' . e(url('menu.php')) . '">' . e(COPY['dish_back']) . '</a></p></div></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$errors = [];
$user = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    $user = current_user();
    require_csrf();
    $note = (int) ($_POST['note'] ?? 0);
    $commentaire = post_string('commentaire');
    if ($note < 1 || $note > 5) {
        $errors[] = COPY['review_invalid'];
    }
    if (mb_strlen($commentaire) > 500) {
        $errors[] = COPY['review_invalid'];
    }
    if ($errors === []) {
        enregistrer_avis((int) $plat['id'], (int) $user['id'], $note, $commentaire);
        flash('success', COPY['review_saved']);
        redirect('plat.php?id=' . (int) $plat['id']);
    }
    $plat = plat_par_id((int) $plat['id']) ?? $plat;
}

$page_title = (string) $plat['nom'];
$page_key = 'menu';
$avis = avis_du_plat((int) $plat['id']);
$mien = $user ? avis_utilisateur_plat((int) $plat['id'], (int) $user['id']) : null;

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container">
        <p><a href="<?= e(url('menu.php')) ?>"><?= e(COPY['dish_back']) ?></a></p>
        <article class="detail">
            <div class="detail__photo">
                <img src="<?= e(image_url((string) $plat['image'])) ?>" alt="<?= e($plat['nom']) ?>">
            </div>
            <div class="stack">
                <p class="eyebrow"><?= e($plat['categorie_nom']) ?></p>
                <h1><?= e($plat['nom']) ?></h1>
                <p><?= e($plat['description']) ?></p>
                <?php render_note((float) $plat['note_moyenne'], (int) $plat['nb_avis']); ?>
                <p class="price-row"><span class="price"><?= e(format_prix($plat['prix'])) ?></span><span><?= e(sprintf(COPY['calories'], (int) $plat['calories'])) ?></span></p>
                <?php if (plat_disponible($plat)): ?>
                    <p class="badge badge--open"><?= e(COPY['available']) ?></p>
                <?php else: ?>
                    <p class="badge badge--closed"><?= e(COPY['unavailable']) ?></p>
                <?php endif; ?>
                <form method="post" action="<?= e(url('panier.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="plat_id" value="<?= (int) $plat['id'] ?>">
                    <input type="hidden" name="retour" value="<?= e('plat.php?id=' . (int) $plat['id']) ?>">
                    <button class="btn btn--primary" type="submit"<?= plat_disponible($plat) ? '' : ' disabled' ?>><?= e(COPY['add_cart']) ?></button>
                </form>
            </div>
        </article>

        <section class="section">
            <h2><?= e(COPY['dish_reviews']) ?></h2>
            <?php render_errors($errors); ?>
            <?php if ($user === null): ?>
                <p><a href="<?= e(url('login.php?redirect=' . rawurlencode('plat.php?id=' . (int) $plat['id']))) ?>"><?= e(COPY['dish_review_login']) ?></a></p>
            <?php else: ?>
                <form class="stack auth-card" method="post">
                    <?= csrf_field() ?>
                    <h3><?= e(COPY['dish_review_form']) ?></h3>
                    <label><?= e(COPY['review_note']) ?>
                        <select name="note" required>
                            <?php for ($n = 5; $n >= 1; $n--): ?>
                                <option value="<?= $n ?>"<?= ((int) ($mien['note'] ?? 5) === $n) ? ' selected' : '' ?>><?= $n ?>/5</option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <label><?= e(COPY['review_comment']) ?>
                        <textarea name="commentaire" maxlength="500"><?= e((string) ($mien['commentaire'] ?? '')) ?></textarea>
                    </label>
                    <button class="btn btn--primary" type="submit"><?= e(COPY['review_submit']) ?></button>
                </form>
            <?php endif; ?>
            <div class="stack section">
                <?php foreach ($avis as $item): ?>
                    <article class="review">
                        <strong><?= e($item['prenom'] . ' ' . $item['nom']) ?></strong>
                        <?php render_note((float) $item['note'], 1); ?>
                        <?php if ($item['commentaire'] !== ''): ?>
                            <p><?= e($item['commentaire']) ?></p>
                        <?php endif; ?>
                        <p><?= e(format_datetime($item['date_avis'])) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
