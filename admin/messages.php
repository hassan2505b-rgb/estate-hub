<?php
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$db = db();
$adminActive = 'messages';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($id > 0 && $action === 'toggle-read') {
        $stmt = $db->prepare('UPDATE messages SET is_read = 1 - is_read WHERE id = ?');
        $stmt->execute([$id]);
    } elseif ($id > 0 && $action === 'delete') {
        $stmt = $db->prepare('DELETE FROM messages WHERE id = ?');
        $stmt->execute([$id]);
        flash('success', 'Message deleted.');
    }
    redirect('admin/messages.php' . (($_POST['filter'] ?? '') === 'unread' ? '?filter=unread' : ''));
}

$filter = ($_GET['filter'] ?? '') === 'unread' ? 'unread' : '';
$sql = 'SELECT * FROM messages' . ($filter === 'unread' ? ' WHERE is_read = 0' : '') . ' ORDER BY created_at DESC, id DESC';
$messages = $db->query($sql)->fetchAll();
$unread = (int) $db->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();

$pageTitle = 'Messages';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<section class="section section--tight">
  <div class="container">
    <div class="admin-head">
      <div>
        <p class="eyebrow eyebrow--plain">Contact desk</p>
        <h1>Messages</h1>
        <p><?= $unread ?> unread message<?= $unread === 1 ? '' : 's' ?> from the contact page.</p>
      </div>
      <div class="admin-head__actions">
        <a class="btn btn--sm <?= $filter === '' ? 'btn--dark' : 'btn--outline' ?>" href="<?= url('admin/messages.php') ?>">All</a>
        <a class="btn btn--sm <?= $filter === 'unread' ? 'btn--dark' : 'btn--outline' ?>" href="<?= url('admin/messages.php?filter=unread') ?>">Unread</a>
      </div>
    </div>

    <?php if (!$messages): ?>
      <div class="empty-state">
        <?= icon('mail') ?>
        <h3><?= $filter === 'unread' ? 'No unread messages' : 'Inbox is empty' ?></h3>
        <p><?= $filter === 'unread' ? 'Everything has been read. Nicely done.' : 'Notes sent through the contact page will appear here.' ?></p>
      </div>
    <?php else: ?>
      <?php foreach ($messages as $message): ?>
        <article class="message-card <?= (int) $message['is_read'] === 0 ? 'is-unread' : '' ?>">
          <div class="message-card__head">
            <h3><?= e($message['subject'] ?: 'General message') ?></h3>
            <span class="message-card__meta">
              <?= e(nice_date($message['created_at'], 'j M Y, H:i')) ?>
              <?php if ((int) $message['is_read'] === 0): ?> · <strong style="color:#a33a2b;">Unread</strong><?php endif; ?>
            </span>
          </div>
          <p class="message-card__meta" style="margin:0;">
            <?= e($message['name']) ?> ·
            <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>
            <?php if ($message['phone']): ?> · <a href="tel:<?= e(preg_replace('/\s+/', '', (string) $message['phone'])) ?>"><?= e($message['phone']) ?></a><?php endif; ?>
          </p>
          <p><?= nl2br(e($message['message'])) ?></p>
          <div class="message-card__actions">
            <form action="<?= url('admin/messages.php') ?>" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
              <input type="hidden" name="action" value="toggle-read">
              <input type="hidden" name="filter" value="<?= e($filter) ?>">
              <button class="btn btn--outline" type="submit"><?= (int) $message['is_read'] === 0 ? 'Mark as read' : 'Mark as unread' ?></button>
            </form>
            <a class="btn btn--outline" href="mailto:<?= e($message['email']) ?>?subject=<?= rawurlencode('Re: ' . ($message['subject'] ?: 'Your message to Estate Hub')) ?>">Reply by email</a>
            <form action="<?= url('admin/messages.php') ?>" method="post" onsubmit="return confirm('Delete this message?');">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
              <input type="hidden" name="action" value="delete">
              <button class="btn btn--outline" type="submit">Delete</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
