<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_admin();

$page_title = COPY['admin_dashboard'];
$admin_key = 'dashboard';
$stats = stats_dashboard();
$serie = serie_revenus(7);
$max = 0.0;
foreach ($serie as $point) {
    $max = max($max, $point['chiffre']);
}
$statuts = compter_commandes_par_statut();
$populaires = meilleurs_vendeurs(5);
$chers = plats_prix_superieur_moyenne();
$sansAvis = plats_sans_avis();
$lignes = lire_vue_commandes(6);

require __DIR__ . '/includes/admin_header.php';
?>
<section class="stat-grid">
    <article class="stat-card"><span>Commandes du jour</span><strong><?= (int) $stats['commandes_jour'] ?></strong></article>
    <article class="stat-card"><span>CA du jour</span><strong><?= e(format_prix($stats['ca_jour'])) ?></strong></article>
    <article class="stat-card"><span>CA du mois</span><strong><?= e(format_prix($stats['ca_mois'])) ?></strong></article>
    <article class="stat-card"><span>Clients actifs</span><strong><?= (int) $stats['clients_actifs'] ?></strong></article>
    <article class="stat-card"><span>Réservations du jour</span><strong><?= (int) $stats['reservations_jour'] ?></strong></article>
    <article class="stat-card"><span>Messages non lus</span><strong><?= (int) $stats['messages_non_lus'] ?></strong></article>
</section>

<section class="section">
    <h2>Chiffre d’affaires sur 7 jours</h2>
    <div class="chart" role="img" aria-label="Chiffre d’affaires des sept derniers jours">
        <?php foreach ($serie as $point): ?>
            <?php $pct = $max > 0 ? round(($point['chiffre'] / $max) * 100) : 0; ?>
            <div class="chart__col">
                <span class="chart__value"><?= e(number_format($point['chiffre'], 0, ',', ' ')) ?></span>
                <div class="chart__bar" style="--bar: <?= (int) $pct ?>"></div>
                <span class="chart__label"><?= e(format_jour_court($point['jour'])) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="section grid-3">
    <article class="summary">
        <h2><?= e(COPY['status']) ?></h2>
        <ul>
            <?php foreach ($statuts as $row): ?>
                <li><?= e(statut_commande_label($row['statut'])) ?> : <?= (int) $row['nombre'] ?></li>
            <?php endforeach; ?>
        </ul>
    </article>
    <article class="summary">
        <h2><?= e(COPY['home_best']) ?></h2>
        <ul>
            <?php foreach ($populaires as $plat): ?>
                <li><?= e($plat['nom']) ?> · <?= (int) $plat['total_vendu'] ?></li>
            <?php endforeach; ?>
        </ul>
    </article>
    <article class="summary">
        <h2><?= e(COPY['above_average']) ?></h2>
        <ul>
            <?php foreach (array_slice($chers, 0, 6) as $plat): ?>
                <li><?= e($plat['nom']) ?> · <?= e(format_prix($plat['prix'])) ?></li>
            <?php endforeach; ?>
        </ul>
        <p><?= e(COPY['without_reviews']) ?> : <?= count($sansAvis) ?></p>
    </article>
</section>

<section class="section">
    <h2>Dernières lignes de commande</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th><?= e(COPY['user']) ?></th><th>Plat</th><th>Qté</th><th><?= e(COPY['total']) ?></th><th><?= e(COPY['status']) ?></th></tr></thead>
            <tbody>
            <?php foreach ($lignes as $ligne): ?>
                <tr>
                    <td><?= (int) $ligne['commande_id'] ?></td>
                    <td><?= e($ligne['prenom'] . ' ' . $ligne['nom']) ?></td>
                    <td><?= e($ligne['plat_nom']) ?></td>
                    <td><?= (int) $ligne['quantite'] ?></td>
                    <td><?= e(format_prix($ligne['total'])) ?></td>
                    <td><?= e(statut_commande_label($ligne['statut'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
