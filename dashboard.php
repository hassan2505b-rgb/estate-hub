<?php
require_once __DIR__ . '/includes/functions.php';

require_login();
$user = current_user();
$db = db();

$savedStmt = $db->prepare(
    'SELECT p.*, sp.created_at AS saved_at
     FROM saved_properties sp
     INNER JOIN properties p ON p.id = sp.property_id
     WHERE sp.user_id = ?
     ORDER BY sp.created_at DESC'
);
$savedStmt->execute([$user['id']]);
$saved = $savedStmt->fetchAll();

$inquiryStmt = $db->prepare(
    'SELECT i.*, p.title AS property_title, p.slug AS property_slug
     FROM inquiries i
     LEFT JOIN properties p ON p.id = i.property_id
     WHERE i.email = ?
     ORDER BY i.created_at DESC LIMIT 10'
);
$inquiryStmt->execute([$user['email']]);
$inquiries = $inquiryStmt->fetchAll();

$pageTitle = 'My Account';
$bodyClass = 'page-dashboard';
require __DIR__ . '/includes/header.php';
?>

<section class="dash-hero">
  <div class="container">
    <div class="dash-hero__inner">
      <div>
        <p class="eyebrow eyebrow--light">Your account</p>
        <h1>Good to see you, <?= e(explode(' ', $user['name'])[0]) ?>.</h1>
        <p>Your shortlist and enquiries, kept in one quiet place.</p>
      </div>
      <div class="dash-hero__actions">
        <a class="btn btn--light" href="<?= url('properties.php') ?>">Browse residences</a>
        <a class="btn btn--gold" href="<?= url('contact.php') ?>">Speak to an advisor</a>
      </div>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <div class="dash-stats">
      <div class="dash-stat">
        <strong><?= count($saved) ?></strong>
        <span>Saved residences</span>
      </div>
      <div class="dash-stat">
        <strong><?= count($inquiries) ?></strong>
        <span>Enquiries sent</span>
      </div>
      <div class="dash-stat">
        <strong><?= e(nice_date($user['created_at'], 'M Y')) ?></strong>
        <span>Member since</span>
      </div>
    </div>

    <div class="dash-grid">
      <div>
        <div class="dash-section">
          <div class="dash-section__head">
            <h2>Your shortlist</h2>
            <a href="<?= url('properties.php') ?>">Add more</a>
          </div>

          <?php if (!$saved): ?>
            <div class="empty-state">
              <?= icon('heart') ?>
              <h3>Nothing saved yet</h3>
              <p>Tap the heart on any residence to keep it here for later.</p>
              <a class="btn btn--outline" href="<?= url('properties.php') ?>">Explore the collection</a>
            </div>
          <?php else: ?>
            <div class="saved-list">
              <?php foreach ($saved as $property): ?>
                <article class="saved-item">
                  <a href="<?= property_url($property) ?>">
                    <img src="<?= e(img(property_cover((int) $property['id']))) ?>"
                         alt="<?= e($property['title']) ?>" loading="lazy"
                         onerror="this.src='<?= e(url('assets/img/placeholder.svg')) ?>'">
                  </a>
                  <div>
                    <h3><a href="<?= property_url($property) ?>"><?= e($property['title']) ?></a></h3>
                    <p><?= e($property['location']) ?>, <?= e($property['city']) ?> · <?= e(category_label($property['category'])) ?></p>
                    <p>Saved <?= e(nice_date($property['saved_at'])) ?></p>
                    <strong><?= money($property['price']) ?><?= $property['purpose'] === 'rent' ? ' / mo' : '' ?></strong>
                  </div>
                  <form action="<?= url('save-property.php') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="property_id" value="<?= (int) $property['id'] ?>">
                    <input type="hidden" name="action" value="remove">
                    <button class="saved-item__remove" type="submit" aria-label="Remove <?= e($property['title']) ?> from shortlist">
                      <?= icon('trash') ?>
                    </button>
                  </form>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="dash-section">
          <div class="dash-section__head">
            <h2>Your enquiries</h2>
            <a href="<?= url('contact.php') ?>">New enquiry</a>
          </div>

          <?php if (!$inquiries): ?>
            <div class="empty-state">
              <?= icon('mail') ?>
              <h3>No enquiries yet</h3>
              <p>When you ask about a residence, the conversation will appear here.</p>
            </div>
          <?php else: ?>
            <div class="inquiry-list">
              <?php foreach ($inquiries as $inquiry): ?>
                <article class="inquiry-item">
                  <div class="inquiry-item__top">
                    <h3>
                      <?php if ($inquiry['property_slug']): ?>
                        <a href="<?= url('property.php?slug=' . rawurlencode($inquiry['property_slug'])) ?>"><?= e($inquiry['property_title']) ?></a>
                      <?php else: ?>
                        General enquiry
                      <?php endif; ?>
                    </h3>
                    <time datetime="<?= e($inquiry['created_at']) ?>"><?= e(nice_date($inquiry['created_at'], 'j M Y')) ?></time>
                  </div>
                  <p><?= e(excerpt($inquiry['message'], 180)) ?></p>
                  <p style="margin-top:8px;">
                    <span class="status-pill status-pill--<?= e($inquiry['status']) ?>"><?= e(ucfirst($inquiry['status'])) ?></span>
                  </p>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <aside class="dash-aside">
        <h2>Your details</h2>
        <p>Contact us if anything here needs updating.</p>
        <dl class="profile-list">
          <div class="profile-row"><dt>Name</dt><dd><?= e($user['name']) ?></dd></div>
          <div class="profile-row"><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
          <div class="profile-row"><dt>Phone</dt><dd><?= e($user['phone'] ?: 'Not provided') ?></dd></div>
          <div class="profile-row"><dt>Member since</dt><dd><?= e(nice_date($user['created_at'])) ?></dd></div>
          <div class="profile-row"><dt>Account</dt><dd><?= e(ucfirst($user['role'])) ?></dd></div>
        </dl>

        <a class="btn btn--outline btn--block" href="<?= url('account.php') ?>">Edit profile &amp; password</a>
        <?php if (is_admin()): ?>
          <a class="btn btn--dark btn--block" href="<?= url('admin/index.php') ?>" style="margin-top:10px;">Open admin panel</a>
        <?php endif; ?>
        <a class="btn btn--outline btn--block" href="<?= url('logout.php') ?>" style="margin-top:10px;">Sign out</a>

        <div style="margin-top:26px;padding-top:20px;border-top:1px solid var(--line);">
          <h2 style="font-size:1.1rem;">Need a hand?</h2>
          <p style="font-size:.8rem;color:var(--ink-soft);margin:6px 0 12px;">Your advisor is one message away.</p>
          <a class="link-arrow" href="<?= url('contact.php') ?>">Contact the desk <?= icon('arrow') ?></a>
        </div>
      </aside>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
