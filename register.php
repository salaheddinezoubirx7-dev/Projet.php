<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

if (is_logged_in()) {
    redirect('profil.php');
}

$errors = [];
$values = [
    'prenom' => post_string('prenom'),
    'nom' => post_string('nom'),
    'email' => mb_strtolower(post_string('email')),
    'telephone' => post_string('telephone'),
    'matricule' => post_string('matricule'),
    'faculte' => post_string('faculte'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $password = (string) ($_POST['mot_de_passe'] ?? '');
    $confirm = (string) ($_POST['mot_de_passe_confirm'] ?? '');
    if ($values['prenom'] === '' || $values['nom'] === '') {
        $errors[] = COPY['required'];
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = COPY['email_invalid'];
    }
    if ($password !== $confirm) {
        $errors[] = COPY['register_mismatch'];
    } elseif (!mot_de_passe_valide($password)) {
        $errors[] = COPY['register_weak'];
    }
    if (mb_strlen($values['telephone']) > 20 || mb_strlen($values['matricule']) > 30 || mb_strlen($values['faculte']) > 120) {
        $errors[] = COPY['contact_invalid'];
    }
    if ($errors === [] && utilisateur_par_email($values['email']) !== null) {
        $errors[] = COPY['register_email_taken'];
    }
    if ($errors === []) {
        creer_utilisateur([
            'prenom' => $values['prenom'],
            'nom' => $values['nom'],
            'email' => $values['email'],
            'telephone' => $values['telephone'],
            'matricule' => $values['matricule'],
            'faculte' => $values['faculte'],
            'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        flash('success', COPY['register_ok']);
        redirect('login.php');
    }
}

$page_title = COPY['register_title'];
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
            <h1><?= e(COPY['register_title']) ?></h1>
            <?php render_errors($errors); ?>
            <?= csrf_field() ?>
            <label><?= e(COPY['firstname']) ?>
                <input name="prenom" required maxlength="80" value="<?= e($values['prenom']) ?>">
            </label>
            <label><?= e(COPY['lastname']) ?>
                <input name="nom" required maxlength="80" value="<?= e($values['nom']) ?>">
            </label>
            <label><?= e(COPY['contact_email']) ?>
                <input type="email" name="email" required maxlength="190" value="<?= e($values['email']) ?>" autocomplete="username">
            </label>
            <label><?= e(COPY['phone']) ?>
                <input name="telephone" maxlength="20" value="<?= e($values['telephone']) ?>">
            </label>
            <label><?= e(COPY['student_id']) ?>
                <input name="matricule" maxlength="30" value="<?= e($values['matricule']) ?>">
            </label>
            <label><?= e(COPY['faculty']) ?>
                <input name="faculte" maxlength="120" value="<?= e($values['faculte']) ?>">
            </label>
            <label><?= e(COPY['password']) ?>
                <input type="password" name="mot_de_passe" required minlength="8" autocomplete="new-password">
            </label>
            <label><?= e(COPY['password_confirm']) ?>
                <input type="password" name="mot_de_passe_confirm" required minlength="8" autocomplete="new-password">
            </label>
            <button class="btn btn--primary" type="submit"><?= e(COPY['register_submit']) ?></button>
            <p><a href="<?= e(url('login.php')) ?>"><?= e(COPY['login_title']) ?></a></p>
        </form>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
