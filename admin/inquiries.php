<?php
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$db = db();
$adminActive = 'inquiries';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($id > 0 && $action === 'status') {
        $status = (string) ($_POST['status'] ?? '');
        if (in_array($status, ['new', 'contacted', 'closed'], true)) {
            $stmt = $db->prepare('UPDATE inquiries SET status = ? WHERE id = ?');
            $stmt->execute([$status, $id]);
            flash('success', 'Inquiry status updated.');
        }
    } elseif ($id > 0 && $action === 'delete') {
        $stmt = $db->prepare('DELETE FROM inquiries WHERE id = ?');
        $stmt->execute([$id]);
        flash('success', 'Inquiry deleted.');
    }
    redirect('admin/inquiries.php');
}

$statusFilter = in_array($_GET['status'] ?? '', ['new', 'contacted', 'closed'], true) ? $_GET['status'] : '';
$sql = 'SELECT i.*, p.title AS property_title, p.slug AS property_slug
        FROM inquiries i LEFT JOIN properties p ON p.id = i.property_id';
$params = [];
if ($statusFilter !== '') {
    $sql .= ' WHERE i.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY i.created_at DESC, i.id DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$inquiries = $stmt->fetchAll();

$counts = ['new' => 0, 'contacted' => 0, 'closed' => 0];
foreach ($db->query('SELECT status, COUNT(*) AS total FROM inquiries GROUP BY status') as $row) {
    $counts[$row['status']] = (int) $row['total'];
}

$pageTitle = 'Inquiries';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<section class="section section--tight">
  <div class="container">
    <div class="admin-head">
      <div>
        <p class="eyebrow eyebrow--plain">Advisory desk</p>
        <h1>Inquiries</h1>
        <p><?= $counts['new'] ?> new · <?= $counts['contacted'] ?> in progress · <?= $counts['closed'] ?> closed</p>
      </div>
      <div class="admin-head__actions">
        <a class="btn btn--sm <?= $statusFilter === '' ? 'btn--dark' : 'btn--outline' ?>" href="<?= url('admin/inquiries.php') ?>">All</a>
        <?php foreach (['new' => 'New', 'contacted' => 'In progress', 'closed' => 'Closed'] as $key => $label): ?>
          <a class="btn btn--sm <?= $statusFilter === $key ? 'btn--dark' : 'btn--outline' ?>" href="<?= url('admin/inquiries.php?status=' . $key) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (!$inquiries): ?>
      <div class="empty-state">
        <?= icon('mail') ?>
        <h3>No inquiries here</h3>
        <p>New enquiries from property pages will appear in this queue.</p>
      </div>
    <?php else: ?>
      <?php foreach ($inquiries as $inquiry): ?>
        <article class="message-card <?= $inquiry['status'] === 'new' ? 'is-unread' : '' ?>">
          <div class="message-card__head">
            <h3><?= e($inquiry['name']) ?></h3>
            <span class="message-card__meta">
              <?= e(nice_date($inquiry['created_at'], 'j M Y, H:i')) ?> ·
              <span class="status-pill status-pill--<?= e($inquiry['status']) ?>"><?= e(ucfirst($inquiry['status'])) ?></span>
            </span>
          </div>
          <p class="message-card__meta" style="margin:0 0 4px;">
            <?php if ($inquiry['property_slug']): ?>
              About <a href="<?= url('property.php?slug=' . rawurlencode($inquiry['property_slug'])) ?>"><?= e($inquiry['property_title']) ?></a>
            <?php else: ?>
              General enquiry
            <?php endif; ?>
          </p>
          <p class="message-card__meta" style="margin:0;">
            <a href="mailto:<?= e($inquiry['email']) ?>"><?= e($inquiry['email']) ?></a>
            <?php if ($inquiry['phone']): ?> · <a href="tel:<?= e(preg_replace('/\s+/', '', (string) $inquiry['phone'])) ?>"><?= e($inquiry['phone']) ?></a><?php endif; ?>
          </p>
          <?php if ($inquiry['message']): ?>
            <p><?= nl2br(e($inquiry['message'])) ?></p>
          <?php endif; ?>
          <div class="message-card__actions">
            <form action="<?= url('admin/inquiries.php') ?>" method="post" style="display:flex;gap:8px;align-items:center;">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $inquiry['id'] ?>">
              <input type="hidden" name="action" value="status">
              <select name="status" aria-label="Inquiry status" style="padding:8px 10px;border:1px solid var(--line);background:#fff;font-size:.76rem;">
                <?php foreach (['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'] as $key => $label): ?>
                  <option value="<?= e($key) ?>" <?= $inquiry['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn--outline" type="submit">Update</button>
            </form>
            <form action="<?= url('admin/inquiries.php') ?>" method="post" onsubmit="return confirm('Delete this inquiry?');">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $inquiry['id'] ?>">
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
