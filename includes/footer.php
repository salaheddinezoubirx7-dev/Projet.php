<?php
declare(strict_types=1);
$etat = etat_restaurant();
?>
<footer class="site-footer">
    <div class="container footer__grid">
        <div>
            <p class="brand brand--footer"><img src="<?= e(url('images/logo.svg')) ?>" width="36" height="36" alt=""><span><?= e(SITE_NAME) ?></span></p>
            <p><?= e(SITE_TAGLINE) ?></p>
            <?php render_badge_ouverture(); ?>
        </div>
        <div>
            <h2><?= e(COPY['footer_nav']) ?></h2>
            <ul class="footer-links">
                <?php foreach (NAV_LINKS as $link): ?>
                    <li><a href="<?= e(url($link['url'])) ?>"><?= e($link['label']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <h2><?= e(COPY['footer_hours']) ?></h2>
            <?php render_horaires_jour($etat['horaires']); ?>
        </div>
        <div>
            <h2><?= e(COPY['footer_contact']) ?></h2>
            <p><?= e(adresse_site()) ?></p>
            <p><a href="tel:<?= e(preg_replace('/\s+/', '', telephone_site())) ?>"><?= e(telephone_site()) ?></a></p>
            <p><a href="mailto:<?= e(email_site()) ?>"><?= e(email_site()) ?></a></p>
            <ul class="footer-links">
                <?php foreach (SOCIAL_LINKS as $social): ?>
                    <li><a href="<?= e(url($social['url'])) ?>"><?= e($social['label']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <p class="footer__legal">© <?= date('Y') ?> <?= e(SITE_NAME) ?>. <?= e(COPY['footer_rights']) ?></p>
</footer>
<script src="<?= e(url('js/main.js')) ?>"></script>
<?php if (!empty($page_script)): ?>
    <script src="<?= e(url('js/' . $page_script)) ?>"></script>
<?php endif; ?>
</body>
</html>
