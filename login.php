<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$redirect = safe_internal_path((string) ($_GET['redirect'] ?? $_POST['redirect'] ?? 'index.php'));
$errors = [];
$email = post_string('email');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $result = attempt_login($email, (string) ($_POST['mot_de_passe'] ?? ''));
    if ($result['ok']) {
        flash('success', COPY['login_ok']);
        redirect($redirect);
    }
    $errors[] = $result['error'];
}

$page_title = COPY['login_title'];
$page_key = '';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container">
        <form class="auth-card stack" method="post">
            <div class="auth-card__brand">
                <img src="<?= e(url('images/logo-mundiapolis.png')) ?>" width="539" height="156" alt="Université Mundiapolis">
            </div>
            <h1><?= e(COPY['login_title']) ?></h1>
            <?php render_errors($errors); ?>
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
            <label><?= e(COPY['contact_email']) ?>
                <input type="email" name="email" required value="<?= e($email) ?>" autocomplete="username">
            </label>
            <label><?= e(COPY['password']) ?>
                <input type="password" name="mot_de_passe" required autocomplete="current-password">
            </label>
            <button class="btn btn--primary" type="submit"><?= e(COPY['login_submit']) ?></button>
            <p><a href="<?= e(url('register.php')) ?>"><?= e(COPY['register_title']) ?></a></p>
        </form>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
