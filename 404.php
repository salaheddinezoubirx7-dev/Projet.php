<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

http_response_code(404);
$page_title = COPY['not_found_title'];
$page_key = '';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container stack">
        <h1><?= e(COPY['not_found_title']) ?></h1>
        <p><?= e(COPY['not_found_text']) ?></p>
        <p><a class="btn btn--primary" href="<?= e(url('index.php')) ?>"><?= e(COPY['back_home']) ?></a></p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
