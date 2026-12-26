<?php
declare(strict_types=1);

$page_title = $page_title ?? SITE_NAME;
$page_key = $page_key ?? '';
$GLOBALS['page_key'] = $page_key;

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e(COPY['meta_description']) ?>">
    <title><?= e($page_title) ?> — <?= e(SITE_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,560;9..144,700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/main.css')) ?>">
    <link rel="icon" href="<?= e(url('images/favicon-mundiapolis.png')) ?>" type="image/png">
</head>
<body class="page-<?= e($page_key !== '' ? $page_key : 'default') ?>">
<a class="skip-link" href="#contenu"><?= e(COPY['skip']) ?></a>
