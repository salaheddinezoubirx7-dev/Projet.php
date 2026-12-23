<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

require_login();
$user = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_string('action');
    if ($action === 'profil') {
        $data = [
            'prenom' => post_string('prenom'),
            'nom' => post_string('nom'),
            'telephone' => post_string('telephone'),
            'matricule' => post_string('matricule'),
            'faculte' => post_string('faculte'),
        ];
        if ($data['prenom'] === '' || $data['nom'] === '') {
            $errors[] = COPY['required'];
        }
        if (mb_strlen($data['telephone']) > 20 || mb_strlen($data['matricule']) > 30 || mb_strlen($data['faculte']) > 120) {
            $errors[] = COPY['contact_invalid'];
        }
        if ($errors === []) {
            modifier_profil((int) $user['id'], $data);
            current_user(true);
            flash('success', COPY['profile_saved']);
            redirect('profil.php');
        }
    }
    if ($action === 'password') {
        $stored = utilisateur_par_id((int) $user['id']);
        $current = (string) ($_POST['actuel'] ?? '');
        $next = (string) ($_POST['nouveau'] ?? '');
        $confirm = (string) ($_POST['confirmer'] ?? '');
        if ($stored === null || !password_verify($current, (string) $stored['mot_de_passe'])) {
            $errors[] = COPY['profile_password_wrong'];
        } elseif ($next !== $confirm) {
            $errors[] = COPY['register_mismatch'];
        } elseif (!mot_de_passe_valide($next)) {
            $errors[] = COPY['register_weak'];
        } else {
            modifier_mot_de_passe((int) $user['id'], password_hash($next, PASSWORD_DEFAULT));
            flash('success', COPY['profile_password_saved']);
            redirect('profil.php');
        }
    }
}

$user = current_user();
$page_title = COPY['profile_title'];
$page_key = '';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container stack">
        <h1><?= e(COPY['profile_title']) ?></h1>
        <?php render_errors($errors); ?>
        <section class="summary">
            <p><?= e($user['email']) ?> · <?= e(ROLES[$user['role']] ?? $user['role']) ?></p>
            <p><?= e(COPY['profile_balance']) ?> : <strong><?= e(format_prix($user['solde'])) ?></strong></p>
            <p><?= e(COPY['profile_since']) ?> <?= e(format_date($user['date_inscription'])) ?></p>
            <p><a href="<?= e(url('mes-commandes.php')) ?>"><?= e(COPY['nav_orders']) ?></a> · <a href="<?= e(url('mes-reservations.php')) ?>"><?= e(COPY['nav_reservations']) ?></a></p>
        </section>
        <form class="auth-card stack" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profil">
            <h2><?= e(COPY['profile_save']) ?></h2>
            <label><?= e(COPY['firstname']) ?>
                <input name="prenom" required maxlength="80" value="<?= e($user['prenom']) ?>">
            </label>
            <label><?= e(COPY['lastname']) ?>
                <input name="nom" required maxlength="80" value="<?= e($user['nom']) ?>">
            </label>
            <label><?= e(COPY['phone']) ?>
                <input name="telephone" maxlength="20" value="<?= e((string) $user['telephone']) ?>">
            </label>
            <label><?= e(COPY['student_id']) ?>
                <input name="matricule" maxlength="30" value="<?= e((string) $user['matricule']) ?>">
            </label>
            <label><?= e(COPY['faculty']) ?>
                <input name="faculte" maxlength="120" value="<?= e((string) $user['faculte']) ?>">
            </label>
            <button class="btn btn--primary" type="submit"><?= e(COPY['profile_save']) ?></button>
        </form>
        <form class="auth-card stack" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <h2><?= e(COPY['profile_password_title']) ?></h2>
            <label><?= e(COPY['profile_current']) ?>
                <input type="password" name="actuel" required autocomplete="current-password">
            </label>
            <label><?= e(COPY['profile_new']) ?>
                <input type="password" name="nouveau" required minlength="8" autocomplete="new-password">
            </label>
            <label><?= e(COPY['password_confirm']) ?>
                <input type="password" name="confirmer" required minlength="8" autocomplete="new-password">
            </label>
            <button class="btn btn--primary" type="submit"><?= e(COPY['profile_password_saved']) ?></button>
        </form>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
