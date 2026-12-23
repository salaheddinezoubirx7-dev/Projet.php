<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

require_login();
$user = current_user();
if (panier_lignes() === []) {
    flash('info', COPY['cart_empty']);
    redirect('panier.php');
}

$slots = creneaux_retrait_aujourdhui();
$errors = [];
$mode = post_string('mode_paiement');
$heure = post_string('heure_retrait');
if (!isset(MODES_PAIEMENT[$mode])) {
    $mode = 'especes';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if ($slots === [] || !in_array($heure, $slots, true)) {
        $errors[] = $slots === [] ? COPY['checkout_no_slot'] : COPY['checkout_slot_invalid'];
    }
    if (!isset(MODES_PAIEMENT[$mode])) {
        $errors[] = COPY['checkout_slot_invalid'];
    }
    if ($mode === 'solde' && (float) $user['solde'] + 0.0001 < panier_total()) {
        $errors[] = COPY['checkout_balance_low'];
    }
    if ($errors === []) {
        $result = creer_commande((int) $user['id'], panier_brut(), $mode, $heure);
        if ($result['ok']) {
            panier_vider();
            current_user(true);
            flash('success', COPY['checkout_ok']);
            redirect('mes-commandes.php');
        }
        $errors[] = $result['error'];
    }
}

$page_title = COPY['checkout_title'];
$page_key = '';
$lignes = panier_lignes();
$user = current_user();

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container split">
        <section>
            <h1><?= e(COPY['checkout_title']) ?></h1>
            <?php render_errors($errors); ?>
            <?php if ($slots === []): ?>
                <p class="alert alert--error"><?= e(COPY['checkout_no_slot']) ?></p>
            <?php endif; ?>
            <form class="stack auth-card" method="post">
                <?= csrf_field() ?>
                <fieldset>
                    <legend><?= e(COPY['checkout_payment']) ?></legend>
                    <?php foreach (MODES_PAIEMENT as $code => $label): ?>
                        <label class="check"><input type="radio" name="mode_paiement" value="<?= e($code) ?>"<?= $mode === $code ? ' checked' : '' ?> required> <?= e($label) ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <p><?= e(COPY['checkout_balance']) ?> : <strong><?= e(format_prix($user['solde'])) ?></strong></p>
                <label><?= e(COPY['checkout_pickup']) ?>
                    <select name="heure_retrait" required <?= $slots === [] ? 'disabled' : '' ?>>
                        <?php foreach ($slots as $slot): ?>
                            <option value="<?= e($slot) ?>"<?= $heure === $slot ? ' selected' : '' ?>><?= e($slot) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="btn btn--primary" type="submit"<?= $slots === [] ? ' disabled' : '' ?>><?= e(COPY['checkout_submit']) ?></button>
            </form>
        </section>
        <aside class="summary stack">
            <h2><?= e(COPY['cart_title']) ?></h2>
            <?php foreach ($lignes as $ligne): ?>
                <p><?= (int) $ligne['quantite'] ?> × <?= e($ligne['plat']['nom']) ?> — <?= e(format_prix($ligne['sous_total'])) ?></p>
            <?php endforeach; ?>
            <p><strong><?= e(COPY['cart_total']) ?> <?= e(format_prix(panier_total())) ?></strong></p>
        </aside>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
