<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$retour = safe_internal_path((string) ($_POST['retour'] ?? 'panier.php'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_string('action');
    if ($action === 'add') {
        $result = panier_ajouter((int) ($_POST['plat_id'] ?? 0), 1);
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? COPY['cart_added'] : $result['error']);
        redirect($retour);
    }
    if ($action === 'update' && isset($_POST['remove_id'])) {
        panier_definir((int) $_POST['remove_id'], 0);
        flash('success', COPY['cart_updated']);
        redirect('panier.php');
    }
    if ($action === 'update') {
        $qtys = $_POST['qty'] ?? [];
        $error = null;
        if (is_array($qtys)) {
            foreach ($qtys as $id => $qty) {
                $result = panier_definir((int) $id, (int) $qty);
                if (!$result['ok']) {
                    $error = $result['error'];
                }
            }
        }
        flash($error ? 'error' : 'success', $error ?? COPY['cart_updated']);
        redirect('panier.php');
    }
}

$page_title = COPY['cart_title'];
$page_key = '';
$page_script = 'panier.js';
$lignes = panier_lignes();
$total = panier_total();

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container">
        <h1><?= e(COPY['cart_title']) ?></h1>
        <?php if ($lignes === []): ?>
            <p><?= e(COPY['cart_empty']) ?></p>
            <p><a class="btn btn--primary" href="<?= e(url('menu.php')) ?>"><?= e(COPY['cta_menu']) ?></a></p>
        <?php else: ?>
            <form method="post" id="panier-form" class="stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <?php foreach ($lignes as $ligne): ?>
                    <?php $plat = $ligne['plat']; ?>
                    <article class="cart-line summary" data-line>
                        <img src="<?= e(image_url((string) $plat['image'])) ?>" alt="">
                        <div>
                            <h2><a href="<?= e(url('plat.php?id=' . (int) $plat['id'])) ?>"><?= e($plat['nom']) ?></a></h2>
                            <p class="price"><?= e(format_prix($plat['prix'])) ?></p>
                        </div>
                        <label><?= e(COPY['cart_qty']) ?>
                            <input class="qty-input" data-qty data-price="<?= e((string) $plat['prix']) ?>" type="number" name="qty[<?= (int) $plat['id'] ?>]" min="0" max="<?= (int) min(QTY_MAX, (int) $plat['stock']) ?>" value="<?= (int) $ligne['quantite'] ?>">
                        </label>
                        <p data-line-total><?= e(format_prix($ligne['sous_total'])) ?></p>
                        <button class="btn btn--ghost" type="submit" name="remove_id" value="<?= (int) $plat['id'] ?>"><?= e(COPY['cart_remove']) ?></button>
                    </article>
                <?php endforeach; ?>
                <p class="summary"><strong><?= e(COPY['cart_total']) ?></strong> <span id="panier-total" data-total><?= e(format_prix($total)) ?></span></p>
                <div class="hero__actions">
                    <button class="btn btn--ghost" type="submit"><?= e(COPY['cart_update']) ?></button>
                    <a class="btn btn--primary" href="<?= e(url('commande.php')) ?>"><?= e(COPY['cart_checkout']) ?></a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
