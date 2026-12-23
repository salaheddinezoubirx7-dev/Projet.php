<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$page_title = 'Accueil';
$page_key = 'accueil';
$todayMenu = plats_menu_du_jour();
$menuTitle = $todayMenu[0]['menu_titre'] ?? COPY['home_today'];
$best = meilleurs_vendeurs(4);
if ($best === []) {
    $best = lister_plats(['limit' => 4, 'offset' => 0, 'tri' => 'nom'])['items'];
}
$etat = etat_restaurant();

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container">
        <section class="hero">
            <p class="eyebrow"><?= e(COPY['hero_kicker']) ?></p>
            <h1><?= e(COPY['hero_title']) ?></h1>
            <p><?= e(COPY['hero_text']) ?></p>
            <div class="hero__actions">
                <a class="btn btn--primary" href="<?= e(url('menu.php')) ?>"><?= e(COPY['cta_menu']) ?></a>
                <a class="btn btn--ghost" href="<?= e(url('reservation.php')) ?>"><?= e(COPY['cta_reserve']) ?></a>
            </div>
            <img class="hero__photo" src="<?= e(url('assets/images/accueil-plat.jpg')) ?>" alt="Table du restaurant : tajine, pain et thé à la menthe" width="1400" height="788">
        </section>

        <section class="section split">
            <div>
                <div class="section-head">
                    <h2><?= e(COPY['home_status']) ?></h2>
                </div>
                <?php render_badge_ouverture(); ?>
                <p><?= e(jour_label((int) $etat['jour'])) ?> <?= e(format_date($etat['date'])) ?></p>
                <?php render_horaires_jour($etat['horaires']); ?>
                <?php if ($etat['closure'] !== null): ?>
                    <p><?= e($etat['closure']['motif']) ?></p>
                <?php endif; ?>
            </div>
            <div class="summary">
                <h2><?= e(COPY['home_about_title']) ?></h2>
                <p><?= e(COPY['home_about_text']) ?></p>
                <p><a class="btn btn--accent" href="<?= e(url('about.php')) ?>"><?= e(COPY['home_about_more']) ?></a></p>
            </div>
        </section>

        <section class="section">
            <div class="section-head">
                <div>
                    <h2><?= e(COPY['home_today']) ?></h2>
                    <p><?= e($menuTitle) ?></p>
                </div>
                <a href="<?= e(url('menu-du-jour.php')) ?>"><?= e(COPY['home_today_link']) ?></a>
            </div>
            <?php if ($todayMenu === []): ?>
                <p><?= e(COPY['home_today_empty']) ?></p>
            <?php else: ?>
                <div class="grid-cards">
                    <?php foreach ($todayMenu as $plat): ?>
                        <?php render_plat_card($plat); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="section">
            <div class="section-head">
                <h2><?= e(COPY['home_best']) ?></h2>
            </div>
            <?php if ($best === []): ?>
                <p><?= e(COPY['home_best_empty']) ?></p>
            <?php else: ?>
                <div class="grid-cards">
                    <?php foreach ($best as $plat): ?>
                        <?php render_plat_card($plat); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
