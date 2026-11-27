<?php
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$db = db();
$adminActive = 'dashboard';

$propertyCount   = (int) $db->query('SELECT COUNT(*) FROM properties')->fetchColumn();
$availableCount  = (int) $db->query("SELECT COUNT(*) FROM properties WHERE status = 'available'")->fetchColumn();
$userCount       = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$agentCount      = (int) $db->query('SELECT COUNT(*) FROM agents')->fetchColumn();
$savedCount      = (int) $db->query('SELECT COUNT(*) FROM saved_properties')->fetchColumn();
$newInquiries    = (int) $db->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
$inquiryCount    = (int) $db->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
$unreadMessages  = (int) $db->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
$messageCount    = (int) $db->query('SELECT COUNT(*) FROM messages')->fetchColumn();

$recentInquiries = $db->query(
    'SELECT i.*, p.title AS property_title
     FROM inquiries i LEFT JOIN properties p ON p.id = i.property_id
     ORDER BY i.created_at DESC LIMIT 5'
)->fetchAll();

$recentMessages = $db->query(
    'SELECT * FROM messages ORDER BY created_at DESC LIMIT 5'
)->fetchAll();

$pageTitle = 'Admin Dashboard';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<section class="section section--tight">
  <div class="container">
    <div class="admin-head">
      <div>
        <p class="eyebrow eyebrow--plain">Overview</p>
        <h1>Admin dashboard</h1>
        <p>Everything happening across the collection, in one place.</p>
      </div>
      <div class="admin-head__actions">
        <a class="btn btn--gold btn--sm" href="<?= url('admin/property-edit.php') ?>"><?= icon('plus') ?> Add property</a>
        <a class="btn btn--outline btn--sm" href="<?= url('admin/messages.php') ?>">Inbox<?= $unreadMessages ? ' (' . $unreadMessages . ')' : '' ?></a>
      </div>
    </div>

    <div class="admin-stat-grid">
      <a class="admin-stat" href="<?= url('admin/properties.php') ?>">
        <strong><?= $propertyCount ?></strong>
        <span><?= $availableCount ?> available · <?= $savedCount ?> saves</span>
      </a>
      <a class="admin-stat" href="<?= url('admin/inquiries.php') ?>">
        <strong><?= $inquiryCount ?></strong>
        <span><?= $newInquiries ?> new inquiries</span>
      </a>
      <a class="admin-stat <?= $unreadMessages ? 'admin-stat--alert' : '' ?>" href="<?= url('admin/messages.php') ?>">
        <strong><?= $messageCount ?></strong>
        <span><?= $unreadMessages ?> unread messages</span>
      </a>
      <a class="admin-stat" href="<?= url('admin/users.php') ?>">
        <strong><?= $userCount ?></strong>
        <span><?= $agentCount ?> advisors</span>
      </a>
    </div>

    <div class="dash-grid">
      <div>
        <div class="dash-section">
          <div class="dash-section__head">
            <h2>Latest inquiries</h2>
            <a href="<?= url('admin/inquiries.php') ?>">View all</a>
          </div>
          <?php if (!$recentInquiries): ?>
            <div class="empty-state"><h3>No inquiries yet</h3><p>Enquiries from property pages will appear here.</p></div>
          <?php else: ?>
            <div class="inquiry-list">
              <?php foreach ($recentInquiries as $inquiry): ?>
                <article class="inquiry-item">
                  <div class="inquiry-item__top">
                    <h3><?= e($inquiry['name']) ?></h3>
                    <time datetime="<?= e($inquiry['created_at']) ?>"><?= e(nice_date($inquiry['created_at'], 'j M Y')) ?></time>
                  </div>
                  <p><?= e($inquiry['property_title'] ?: 'General enquiry') ?> · <?= e($inquiry['email']) ?></p>
                  <p style="margin-top:6px;"><?= e(excerpt($inquiry['message'], 150)) ?></p>
                  <p style="margin-top:8px;"><span class="status-pill status-pill--<?= e($inquiry['status']) ?>"><?= e(ucfirst($inquiry['status'])) ?></span></p>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="dash-section">
          <div class="dash-section__head">
            <h2>Latest messages</h2>
            <a href="<?= url('admin/messages.php') ?>">Open inbox</a>
          </div>
          <?php if (!$recentMessages): ?>
            <div class="empty-state"><h3>No messages yet</h3><p>Notes from the contact page will appear here.</p></div>
          <?php else: ?>
            <?php foreach ($recentMessages as $message): ?>
              <article class="message-card <?= (int) $message['is_read'] === 0 ? 'is-unread' : '' ?>">
                <div class="message-card__head">
                  <h3><?= e($message['name']) ?></h3>
                  <span class="message-card__meta"><?= e(nice_date($message['created_at'], 'j M Y, H:i')) ?></span>
                </div>
                <p style="margin:0;"><?= e(excerpt($message['message'], 150)) ?></p>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <aside class="dash-aside">
        <h2>Quick actions</h2>
        <p>Common tasks, one click away.</p>
        <div style="display:grid;gap:9px;">
          <a class="btn btn--dark btn--block" href="<?= url('admin/property-edit.php') ?>"><?= icon('plus') ?> Add a property</a>
          <a class="btn btn--outline btn--block" href="<?= url('admin/properties.php') ?>">Manage properties</a>
          <a class="btn btn--outline btn--block" href="<?= url('admin/inquiries.php') ?>">Review inquiries</a>
          <a class="btn btn--outline btn--block" href="<?= url('admin/agents.php') ?>">Manage advisors</a>
          <a class="btn btn--outline btn--block" href="<?= url('admin/users.php') ?>">Manage users</a>
        </div>
        <div style="margin-top:24px;padding-top:18px;border-top:1px solid var(--line);">
          <p class="admin-note">Signed in as <?= e(current_user()['name']) ?>. <a href="<?= url('logout.php') ?>">Sign out</a></p>
        </div>
      </aside>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
