<?php
declare(strict_types=1);
$user = current_user();
?>
<header class="site-header">
    <nav class="navbar" aria-label="<?= e(COPY['nav_main']) ?>">
        <div class="container navbar__inner">
            <a class="brand" href="<?= e(url('index.php')) ?>">
                <img class="brand__logo" src="<?= e(url('images/logo-mundiapolis.png')) ?>" width="539" height="156" alt="Université Mundiapolis">
            </a>
            <input class="nav-toggle" id="nav-toggle" type="checkbox" aria-label="<?= e(COPY['nav_toggle']) ?>">
            <label class="burger" for="nav-toggle" role="button" tabindex="0" aria-controls="nav-menu" aria-expanded="false">
                <span class="sr-only"><?= e(COPY['nav_toggle']) ?></span>
                <span></span><span></span><span></span>
            </label>
            <div class="navbar__panel" id="nav-menu">
                <ul class="nav-links">
                    <?php foreach (NAV_LINKS as $link): ?>
                        <?php $active = is_active_page($link['key']); ?>
                        <li>
                            <a class="nav-link<?= $active ? ' is-active' : '' ?>"
                               href="<?= e(url($link['url'])) ?>"
                               <?= $active ? 'aria-current="page"' : '' ?>><?= e($link['label']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="nav-actions">
                    <a class="cart-link" href="<?= e(url('panier.php')) ?>" aria-label="<?= e(COPY['nav_cart']) ?>, <?= (int) panier_count() ?>">
                        <span aria-hidden="true">🛒</span>
                        <span class="cart-count"><?= (int) panier_count() ?></span>
                    </a>
                    <?php if ($user !== null): ?>
                        <a class="nav-action" href="<?= e(url('profil.php')) ?>"><?= e(COPY['nav_profile']) ?></a>
                        <a class="nav-action" href="<?= e(url('mes-commandes.php')) ?>"><?= e(COPY['nav_orders']) ?></a>
                        <?php if ($user['role'] === 'admin'): ?>
                            <a class="nav-action nav-action--admin" href="<?= e(url('admin/index.php')) ?>"><?= e(COPY['nav_admin']) ?></a>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--ghost"><?= e(COPY['nav_logout']) ?></button>
                        </form>
                    <?php else: ?>
                        <a class="nav-action" href="<?= e(url('login.php')) ?>"><?= e(COPY['nav_login']) ?></a>
                        <a class="btn btn--primary" href="<?= e(url('register.php')) ?>"><?= e(COPY['nav_register']) ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>
<?php render_flash(); ?>
