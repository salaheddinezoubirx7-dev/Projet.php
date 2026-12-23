<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$page_title = 'Menu';
$page_key = 'menu';

$q = trim((string) ($_GET['q'] ?? ''));
$cat = (int) ($_GET['cat'] ?? 0);
$tri = (string) ($_GET['tri'] ?? 'popularite');
if (!isset(TRIS_MENU[$tri])) {
    $tri = 'popularite';
}
$page = max(1, (int) ($_GET['page'] ?? 1));
$categories = lister_categories();
$catIds = array_map(static fn (array $c): int => (int) $c['id'], $categories);
if (!in_array($cat, $catIds, true)) {
    $cat = 0;
}

$state = pagination_state($page, 1);
$result = lister_plats([
    'q' => $q,
    'categorie_id' => $cat,
    'tri' => $tri,
    'limit' => PER_PAGE,
    'offset' => ($page - 1) * PER_PAGE,
]);
$state = pagination_state($page, (int) $result['total']);
if ($state['page'] !== $page) {
    $result = lister_plats([
        'q' => $q,
        'categorie_id' => $cat,
        'tri' => $tri,
        'limit' => PER_PAGE,
        'offset' => $state['offset'],
    ]);
}
$matches = $q !== '' ? rechercher_plats_et_categories($q) : [];
$query = ['q' => $q, 'cat' => $cat, 'tri' => $tri];

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container">
        <h1>Menu</h1>
        <p><?= e(sprintf(COPY['results'], (int) $result['total'])) ?></p>

        <nav class="tabs" aria-label="<?= e(COPY['all_categories']) ?>">
            <?php
            $allQuery = $query;
            $allQuery['cat'] = 0;
            unset($allQuery['page']);
            ?>
            <a class="<?= $cat === 0 ? 'is-active' : '' ?>" href="<?= e(url('menu.php') . '?' . http_build_query($allQuery)) ?>"><?= e(COPY['all_categories']) ?></a>
            <?php foreach ($categories as $categorie): ?>
                <?php $tab = $query; $tab['cat'] = (int) $categorie['id']; ?>
                <a class="<?= $cat === (int) $categorie['id'] ? 'is-active' : '' ?>" href="<?= e(url('menu.php') . '?' . http_build_query($tab)) ?>"><?= e($categorie['nom']) ?></a>
            <?php endforeach; ?>
        </nav>

        <form class="filters" method="get" action="<?= e(url('menu.php')) ?>">
            <label><?= e(COPY['search_label']) ?>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(COPY['search_placeholder']) ?>">
            </label>
            <input type="hidden" name="cat" value="<?= $cat ?>">
            <label><?= e(COPY['sort_label']) ?>
                <select name="tri">
                    <?php foreach (TRIS_MENU as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= $tri === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn btn--primary" type="submit"><?= e(COPY['filter_submit']) ?></button>
        </form>

        <?php if ($matches !== []): ?>
            <p class="eyebrow"><?= e(COPY['also_categories']) ?></p>
            <ul class="footer-links">
                <?php foreach ($matches as $match): ?>
                    <?php if ($match['type'] === 'categorie'): ?>
                        <li><a href="<?= e(url('menu.php?cat=' . (int) $match['ref_id'] . '&q=' . rawurlencode($q))) ?>"><?= e($match['libelle']) ?></a></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($result['items'] === []): ?>
            <p><?= e(COPY['no_results']) ?></p>
        <?php else: ?>
            <div class="grid-cards">
                <?php foreach ($result['items'] as $plat): ?>
                    <?php render_plat_card($plat); ?>
                <?php endforeach; ?>
            </div>
            <?php render_pagination($state['page'], $state['pages'], $query); ?>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
