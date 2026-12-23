<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

require_login();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $commande = commande_par_id($id);
    if ($commande === null || (int) $commande['utilisateur_id'] !== (int) $user['id'] || $commande['statut'] !== 'en_attente') {
        flash('error', COPY['orders_cancel_denied']);
    } else {
        $result = changer_statut_commande($id, 'annulee');
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? COPY['orders_cancelled'] : $result['error']);
        current_user(true);
    }
    redirect('mes-commandes.php');
}

$page_title = COPY['orders_title'];
$page_key = '';
$commandes = commandes_utilisateur((int) $user['id']);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container stack">
        <h1><?= e(COPY['orders_title']) ?></h1>
        <?php if ($commandes === []): ?>
            <p><?= e(COPY['orders_empty']) ?></p>
        <?php endif; ?>
        <?php foreach ($commandes as $commande): ?>
            <article class="summary stack">
                <div class="section-head">
                    <h2><?= e(sprintf(COPY['orders_number'], (int) $commande['id'])) ?></h2>
                    <span class="badge badge--<?= e($commande['statut']) ?>"><?= e(statut_commande_label($commande['statut'])) ?></span>
                </div>
                <p><?= e(format_datetime($commande['date_commande'])) ?> · <?= e(COPY['checkout_pickup']) ?> <?= e(format_heure($commande['heure_retrait'])) ?></p>
                <p><?= e(mode_paiement_label($commande['mode_paiement'])) ?> · <strong><?= e(format_prix($commande['total'])) ?></strong></p>
                <ul>
                    <?php foreach (details_commande((int) $commande['id']) as $detail): ?>
                        <li><?= (int) $detail['quantite'] ?> × <?= e($detail['plat_nom']) ?> — <?= e(format_prix((float) $detail['prix_unitaire'] * (int) $detail['quantite'])) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($commande['statut'] === 'en_attente'): ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $commande['id'] ?>">
                        <button class="btn btn--danger" type="submit"><?= e(COPY['orders_cancel']) ?></button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
