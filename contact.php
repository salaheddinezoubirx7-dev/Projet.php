<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$page_title = COPY['contact_title'];
$page_key = 'contact';
$errors = [];
$values = [
    'nom' => post_string('nom'),
    'email' => post_string('email'),
    'sujet' => post_string('sujet'),
    'message' => post_string('message'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if ($values['nom'] === '' || mb_strlen($values['nom']) > 120) {
        $errors[] = COPY['contact_invalid'];
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 190) {
        $errors[] = COPY['email_invalid'];
    }
    if ($values['sujet'] === '' || mb_strlen($values['sujet']) > 150) {
        $errors[] = COPY['contact_invalid'];
    }
    if ($values['message'] === '' || mb_strlen($values['message']) > 2000) {
        $errors[] = COPY['contact_invalid'];
    }
    if ($errors === []) {
        creer_message($values['nom'], $values['email'], $values['sujet'], $values['message']);
        flash('success', COPY['contact_ok']);
        redirect('contact.php');
    }
}

$etat = etat_restaurant();
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">
    <div class="container contact-grid">
        <section>
            <h1><?= e(COPY['contact_title']) ?></h1>
            <p><?= e(COPY['contact_intro']) ?></p>
            <?php render_errors($errors); ?>
            <form class="stack auth-card" method="post">
                <?= csrf_field() ?>
                <label><?= e(COPY['contact_name']) ?>
                    <input name="nom" required maxlength="120" value="<?= e($values['nom']) ?>">
                </label>
                <label><?= e(COPY['contact_email']) ?>
                    <input type="email" name="email" required maxlength="190" value="<?= e($values['email']) ?>">
                </label>
                <label><?= e(COPY['contact_subject']) ?>
                    <input name="sujet" required maxlength="150" value="<?= e($values['sujet']) ?>">
                </label>
                <label><?= e(COPY['contact_message']) ?>
                    <textarea name="message" required maxlength="2000"><?= e($values['message']) ?></textarea>
                </label>
                <button class="btn btn--primary" type="submit"><?= e(COPY['contact_submit']) ?></button>
            </form>
        </section>
        <aside class="summary" id="reseaux">
            <h2><?= e(COPY['contact_info']) ?></h2>
            <p><?= e(adresse_site()) ?></p>
            <p><a href="tel:<?= e(preg_replace('/\s+/', '', telephone_site())) ?>"><?= e(telephone_site()) ?></a></p>
            <p><a href="mailto:<?= e(email_site()) ?>"><?= e(email_site()) ?></a></p>
            <?php render_badge_ouverture(); ?>
            <?php render_horaires_jour($etat['horaires']); ?>
            <ul>
                <?php foreach (SOCIAL_LINKS as $social): ?>
                    <li><?= e($social['label']) ?></li>
                <?php endforeach; ?>
            </ul>
        </aside>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
