<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$page_title = 'À propos';
$page_key = 'about';
$stats = stats_dashboard();

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container stack stack--lg">
        <section class="about-hero split">
            <div class="stack">
                <div class="uni-badge">
                    <img src="<?= e(url('images/logo-mundiapolis.png')) ?>" width="539" height="156" alt="Université Mundiapolis — Honoris United Universities">
                </div>
                <p class="eyebrow"><?= e(SITE_TAGLINE) ?></p>
                <h1><?= e(COPY['about_story_title']) ?></h1>
                <p><?= e(COPY['about_story']) ?></p>
            </div>
            <div>
                <img class="about-photo" src="<?= e(url('assets/images/a-propos-salle.jpg')) ?>" alt="Salle du restaurant, tables dressées" width="1400" height="1867">
            </div>
        </section>
        <section class="summary stack">
            <h2><?= e(COPY['about_mission_title']) ?></h2>
            <p><?= e(COPY['about_mission']) ?></p>
        </section>
        <section class="stack">
            <h2><?= e(COPY['about_values_title']) ?></h2>
            <div class="grid-4">
                <?php foreach (VALUES as $value): ?>
                    <article class="value-card">
                        <h3><?= e($value['titre']) ?></h3>
                        <p><?= e($value['texte']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="stack">
            <h2><?= e(COPY['about_figures_title']) ?></h2>
            <div class="grid-4">
                <?php foreach (FIGURES as $figure): ?>
                    <p class="figure"><strong><?= e($figure['valeur']) ?></strong><span><?= e($figure['label']) ?></span></p>
                <?php endforeach; ?>
            </div>
            <p class="about-live"><?= e(sprintf(COPY['about_live'], (int) ($stats['commandes_total'] ?? 0))) ?></p>
        </section>
        <section class="stack">
            <h2><?= e(COPY['about_team_title']) ?></h2>
            <div class="grid-3">
                <?php foreach (TEAM as $member): ?>
                    <article class="team-card">
                        <h3><?= e($member['nom']) ?></h3>
                        <p class="eyebrow"><?= e($member['role']) ?></p>
                        <p><?= e($member['texte']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
