<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    flash('error', COPY['csrf_invalid']);
    redirect('index.php');
}

logout_user();
flash('success', COPY['logout_ok']);
redirect('index.php');
