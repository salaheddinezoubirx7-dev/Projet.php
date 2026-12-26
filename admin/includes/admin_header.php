<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/config.php';
require_admin();

$page_title = $page_title ?? COPY['admin_dashboard'];
$admin_key = $admin_key ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> — <?= e(SITE_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,560;9..144,700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/main.css')) ?>">
    <link rel="icon" href="<?= e(url('images/favicon-mundiapolis.png')) ?>" type="image/png">
</head>
<body class="admin-body">
<div class="admin-shell">
    <?php require __DIR__ . '/admin_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-top">
            <h1><?= e($page_title) ?></h1>
            <a class="btn btn--ghost" href="<?= e(url('index.php')) ?>"><?= e(COPY['admin_site']) ?></a>
        </div>
        <?php render_flash(); ?>
