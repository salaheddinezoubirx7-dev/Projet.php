<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$page_title = COPY['menu_day_title'];
$page_key = 'menu';
$plats = plats_menu_du_jour();
$titre = $plats[0]['menu_titre'] ?? COPY['menu_day_title'];

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container">
        <h1><?= e($titre) ?></h1>
        <p><?= e(format_date((new DateTime('today'))->format('Y-m-d'))) ?></p>
        <?php if ($plats === []): ?>
            <p><?= e(COPY['menu_day_empty']) ?></p>
            <p><a class="btn btn--primary" href="<?= e(url('menu.php')) ?>"><?= e(COPY['cta_menu']) ?></a></p>
        <?php else: ?>
            <div class="grid-cards">
                <?php foreach ($plats as $plat): ?>
                    <?php render_plat_card($plat); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
