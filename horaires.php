<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$page_title = 'Horaires';
$page_key = 'horaires';
$etat = etat_restaurant();
$rows = horaires_semaine();
$byDay = [];
foreach ($rows as $row) {
    $byDay[(int) $row['jour_semaine']][$row['service']] = $row;
}
$fermetures = fermetures_a_venir();

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container stack">
        <header>
            <h1>Horaires</h1>
            <p><?= e(COPY['hours_intro']) ?></p>
            <?php render_badge_ouverture(); ?>
        </header>
        <div class="table-wrap">
            <table>
                <caption class="sr-only"><?= e(COPY['hours_table']) ?></caption>
                <thead>
                    <tr>
                        <th><?= e(COPY['hours_day']) ?></th>
                        <?php foreach (SERVICES as $label): ?>
                            <th><?= e($label) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (JOURS as $num => $nom): ?>
                        <tr class="<?= $num === (int) $etat['jour'] ? 'is-today' : '' ?>">
                            <th scope="row"><?= e($nom) ?></th>
                            <?php foreach (SERVICES as $code => $label): ?>
                                <?php $row = $byDay[$num][$code] ?? null; ?>
                                <td>
                                    <?php if ($row === null || (int) $row['ferme'] === 1): ?>
                                        <?= e(COPY['hours_closed']) ?>
                                    <?php else: ?>
                                        <?= e(format_heure($row['heure_ouverture'])) ?> – <?= e(format_heure($row['heure_fermeture'])) ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <section>
            <h2><?= e(COPY['hours_closures']) ?></h2>
            <?php if ($fermetures === []): ?>
                <p><?= e(COPY['hours_no_closure']) ?></p>
            <?php else: ?>
                <ul class="stack">
                    <?php foreach ($fermetures as $fermeture): ?>
                        <li class="summary">
                            <strong><?= e(format_date($fermeture['date_debut'])) ?> – <?= e(format_date($fermeture['date_fin'])) ?></strong>
                            <p><?= e($fermeture['motif']) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <section class="contact-grid">
            <div>
                <h2><?= e(COPY['hours_address']) ?></h2>
                <p><?= e(adresse_site()) ?></p>
                <p><a href="tel:<?= e(preg_replace('/\s+/', '', telephone_site())) ?>"><?= e(telephone_site()) ?></a></p>
                <p><a href="mailto:<?= e(email_site()) ?>"><?= e(email_site()) ?></a></p>
            </div>
            <div class="map-placeholder" role="img" aria-label="<?= e(COPY['hours_map']) ?>">
                <p><?= e(COPY['hours_map']) ?><br><?= e(adresse_site()) ?></p>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
