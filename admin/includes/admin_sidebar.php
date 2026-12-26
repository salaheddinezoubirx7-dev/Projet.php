<?php
declare(strict_types=1);

$links = [
    'dashboard' => ['Tableau de bord', 'admin/index.php'],
    'plats' => ['Plats', 'admin/plats.php'],
    'categories' => ['Catégories', 'admin/categories.php'],
    'menu' => ['Menu du jour', 'admin/menu-du-jour.php'],
    'horaires' => ['Horaires', 'admin/horaires.php'],
    'commandes' => ['Commandes', 'admin/commandes.php'],
    'reservations' => ['Réservations', 'admin/reservations.php'],
    'utilisateurs' => ['Utilisateurs', 'admin/utilisateurs.php'],
    'messages' => ['Messages', 'admin/messages.php'],
];
$unread = compter_messages_non_lus();
?>
<aside class="admin-sidebar">
    <a class="uni-badge uni-badge--sidebar" href="<?= e(url('admin/index.php')) ?>">
        <img src="<?= e(url('images/logo-mundiapolis.png')) ?>" width="539" height="156" alt="Université Mundiapolis">
    </a>
    <nav aria-label="<?= e(COPY['nav_admin']) ?>">
        <?php foreach ($links as $key => [$label, $href]): ?>
            <a class="<?= ($admin_key ?? '') === $key ? 'is-active' : '' ?>" href="<?= e(url($href)) ?>"<?= ($admin_key ?? '') === $key ? ' aria-current="page"' : '' ?>>
                <span><?= e($label) ?></span>
                <?php if ($key === 'messages' && $unread > 0): ?>
                    <span class="cart-count"><?= (int) $unread ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <form method="post" action="<?= e(url('logout.php')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn--ghost" type="submit"><?= e(COPY['admin_logout']) ?></button>
    </form>
</aside>
