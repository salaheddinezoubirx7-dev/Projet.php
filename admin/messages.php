<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if (post_string('action') === 'delete') {
        supprimer_message($id);
        flash('success', COPY['deleted']);
    } else {
        marquer_message_lu($id);
        flash('success', COPY['saved']);
    }
    redirect('admin/messages.php');
}

$voir = isset($_GET['id']) ? message_par_id((int) $_GET['id']) : null;
if ($voir !== null && (int) $voir['lu'] === 0) {
    marquer_message_lu((int) $voir['id']);
    $voir['lu'] = 1;
}
$messages = lister_messages();
$page_title = 'Messages';
$admin_key = 'messages';
require __DIR__ . '/includes/admin_header.php';
?>
<?php if ($voir !== null): ?>
    <article class="summary stack">
        <h2><?= e($voir['sujet']) ?></h2>
        <p><?= e($voir['nom']) ?> · <a href="mailto:<?= e($voir['email']) ?>"><?= e($voir['email']) ?></a></p>
        <p><?= e(format_datetime($voir['date_envoi'])) ?></p>
        <p><?= nl2br(e($voir['message'])) ?></p>
    </article>
<?php endif; ?>
<div class="table-wrap section">
    <table>
        <thead>
            <tr>
                <th><?= e(COPY['date']) ?></th>
                <th>De</th>
                <th>Sujet</th>
                <th></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($messages as $message): ?>
            <tr>
                <td><?= e(format_datetime($message['date_envoi'])) ?></td>
                <td><?= e($message['nom']) ?><br><?= e($message['email']) ?></td>
                <td>
                    <a href="<?= e(url('admin/messages.php?id=' . (int) $message['id'])) ?>"><?= e($message['sujet']) ?></a>
                    <?php if ((int) $message['lu'] === 0): ?>
                        <span class="badge badge--warning"><?= e(COPY['unread']) ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ((int) $message['lu'] === 0): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="read">
                            <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                            <button class="btn btn--ghost" type="submit"><?= e(COPY['mark_read']) ?></button>
                        </form>
                    <?php else: ?>
                        <?= e(COPY['read']) ?>
                    <?php endif; ?>
                </td>
                <td>
                    <form method="post" data-confirm="<?= e(COPY['confirm_delete']) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                        <button class="btn btn--danger" type="submit"><?= e(COPY['delete']) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>