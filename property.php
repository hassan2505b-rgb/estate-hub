<?php
require_once __DIR__ . '/includes/functions.php';

$db = db();
$slug = trim((string) ($_GET['slug'] ?? ''));

$stmt = $db->prepare('SELECT * FROM properties WHERE slug = ? LIMIT 1');
$stmt->execute([$slug]);
$property = $stmt->fetch();

if (!$property) {
    http_response_code(404);
    $pageTitle = 'Residence not found';
    $activeNav = 'properties';
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
      <div class="container">
        <div class="empty-state">
          <?= icon('search') ?>
          <h3>This residence is no longer listed</h3>
          <p>It may have been sold, withdrawn, or the link is incorrect. Our current collection is still worth a look.</p>
          <div class="btn-row" style="justify-content:center;">
            <a class="btn btn--gold" href="<?= url('properties.php') ?>">Browse the collection</a>
            <a class="btn btn--outline" href="<?= url('contact.php') ?>">Speak to an advisor</a>
          </div>
        </div>
      </div>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$propertyId = (int) $property['id'];
$images     = property_images($propertyId);
$cover      = $images[0] ?? '';
$agent      = null;
if (!empty($property['agent_id'])) {
    $agentStmt = $db->prepare('SELECT * FROM agents WHERE id = ? LIMIT 1');
    $agentStmt->execute([$property['agent_id']]);
    $agent = $agentStmt->fetch() ?: null;
}

$amenities = $db->prepare(
    'SELECT a.name, a.icon FROM amenities a
     INNER JOIN property_amenities pa ON pa.amenity_id = a.id
     WHERE pa.property_id = ? ORDER BY a.name'
);
$amenities->execute([$propertyId]);
$amenities = $amenities->fetchAll();

$similarStmt = $db->prepare(
    "SELECT * FROM properties
     WHERE id <> ? AND status = 'available' AND (city = ? OR category = ?)
     ORDER BY featured DESC, created_at DESC LIMIT 3"
);
$similarStmt->execute([$propertyId, $property['city'], $property['category']]);
$similar = $similarStmt->fetchAll();

$old = $_SESSION['inquiry_old'] ?? [];
unset($_SESSION['inquiry_old']);
$user = current_user();
if ($user && !$old) {
    $old = ['name' => $user['name'], 'email' => $user['email'], 'phone' => $user['phone'] ?? '', 'message' => ''];
}

$saved = is_saved($propertyId);
$photos = count($images) ?: 1;

$pageTitle = $property['title'];
$activeNav = 'properties';
require __DIR__ . '/includes/header.php';
?>

<section class="section section--tight">
  <div class="container">
    <nav class="breadcrumb breadcrumb--ink" aria-label="Breadcrumb">
      <a href="<?= url('index.php') ?>">Home</a>
      <span class="breadcrumb__sep">/</span>
      <a href="<?= url('properties.php') ?>">Properties</a>
      <span class="breadcrumb__sep">/</span>
      <a href="<?= url('properties.php?city=' . rawurlencode($property['city'])) ?>"><?= e($property['city']) ?></a>
      <span class="breadcrumb__sep">/</span>
      <span><?= e($property['title']) ?></span>
    </nav>

    <div class="detail-gallery">
      <?php if ($images): ?>
        <?php foreach (array_slice($images, 0, 5) as $index => $imageUrl): ?>
          <a class="detail-gallery__item" href="<?= e(img($imageUrl)) ?>" data-lightbox="<?= e(img($imageUrl)) ?>"
             aria-label="View photo <?= $index + 1 ?> of <?= $photos ?> of <?= e($property['title']) ?>">
            <img src="<?= e(img($imageUrl)) ?>" alt="<?= e($property['title']) ?> — photo <?= $index + 1 ?>" loading="<?= $index === 0 ? 'eager' : 'lazy' ?>"
                 onerror="this.src='<?= e(url('assets/img/placeholder.svg')) ?>'">
            <?php if ($index === 4 && $photos > 5): ?>
              <span class="detail-gallery__more">+<?= $photos - 5 ?> more photos</span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
        <?php foreach (array_slice($images, 5) as $imageUrl): ?>
          <span hidden data-lightbox="<?= e(img($imageUrl)) ?>"></span>
        <?php endforeach; ?>
      <?php else: ?>
        <a class="detail-gallery__item" href="<?= e(url('assets/img/placeholder.svg')) ?>" data-lightbox="<?= e(url('assets/img/placeholder.svg')) ?>">
          <img src="<?= e(url('assets/img/placeholder.svg')) ?>" alt="<?= e($property['title']) ?>">
        </a>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section section--tight" style="padding-top: 0;">
  <div class="container">
    <div class="detail-layout">
      <div>
        <div class="detail-head">
          <div class="detail-head__top">
            <span class="badge <?= $property['purpose'] === 'rent' ? 'badge--gold' : '' ?>"><?= purpose_label($property['purpose']) ?></span>
            <span class="status-pill status-pill--<?= e($property['status']) ?>"><?= status_label($property['status']) ?></span>
            <?php if ((int) $property['featured'] === 1): ?>
              <span class="badge badge--light">Featured</span>
            <?php endif; ?>
            <span class="badge badge--light"><?= e(category_label($property['category'])) ?></span>
          </div>
          <h1 class="detail-title"><?= e($property['title']) ?></h1>
          <p class="detail-address"><?= icon('pin') ?> <?= e($property['address'] ?: $property['location'] . ', ' . $property['city']) ?></p>

          <div class="detail-price-row">
            <p class="detail-price">
              <?= money($property['price']) ?>
              <small><?= $property['purpose'] === 'rent' ? 'Per month, unfurnished' : 'Guide price' ?></small>
            </p>
            <div class="detail-keyfacts">
              <?php if ((int) $property['bedrooms'] > 0): ?>
                <div class="keyfact">
                  <span class="keyfact__icon"><?= icon('bed') ?></span>
                  <span><strong><?= (int) $property['bedrooms'] ?></strong><span>Bedrooms</span></span>
                </div>
              <?php endif; ?>
              <?php if ((int) $property['bathrooms'] > 0): ?>
                <div class="keyfact">
                  <span class="keyfact__icon"><?= icon('bath') ?></span>
                  <span><strong><?= (int) $property['bathrooms'] ?></strong><span>Bathrooms</span></span>
                </div>
              <?php endif; ?>
              <div class="keyfact">
                <span class="keyfact__icon"><?= icon('area') ?></span>
                <span><strong><?= number_format((int) $property['area_sqft']) ?></strong><span>Sq. ft.</span></span>
              </div>
            </div>
          </div>
        </div>

        <section class="detail-section">
          <h2>About this residence</h2>
          <div class="detail-description">
            <?php
              $paragraphs = preg_split('/\n\s*\n/', trim((string) $property['description'])) ?: [];
              foreach ($paragraphs as $paragraph):
            ?>
              <p><?= nl2br(e($paragraph)) ?></p>
            <?php endforeach; ?>
            <?php if (!$paragraphs || trim((string) $property['description']) === ''): ?>
              <p>Full details for this residence are available on request. Please contact the advisory desk and we will share the complete brochure, floor plans and viewing availability.</p>
            <?php endif; ?>
          </div>
        </section>

        <?php if ($amenities): ?>
          <section class="detail-section">
            <h2>Amenities &amp; features</h2>
            <div class="amenity-grid">
              <?php foreach ($amenities as $amenity): ?>
                <div class="amenity">
                  <?= icon($amenity['icon']) ?>
                  <span><?= e($amenity['name']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <section class="detail-section">
          <h2>The particulars</h2>
          <dl class="detail-facts">
            <div class="detail-fact"><dt>Reference</dt><dd>EH-<?= str_pad((string) $propertyId, 4, '0', STR_PAD_LEFT) ?></dd></div>
            <div class="detail-fact"><dt>Property type</dt><dd><?= e(category_label($property['category'])) ?></dd></div>
            <div class="detail-fact"><dt>Purpose</dt><dd><?= purpose_label($property['purpose']) ?></dd></div>
            <div class="detail-fact"><dt>Status</dt><dd><?= status_label($property['status']) ?></dd></div>
            <div class="detail-fact"><dt>Bedrooms</dt><dd><?= (int) $property['bedrooms'] ?: '—' ?></dd></div>
            <div class="detail-fact"><dt>Bathrooms</dt><dd><?= (int) $property['bathrooms'] ?: '—' ?></dd></div>
            <div class="detail-fact"><dt>Carpet area</dt><dd><?= number_format((int) $property['area_sqft']) ?> sq. ft.</dd></div>
            <div class="detail-fact"><dt>Locality</dt><dd><?= e($property['location']) ?>, <?= e($property['city']) ?></dd></div>
            <div class="detail-fact"><dt>Listed</dt><dd><?= e(nice_date($property['created_at'])) ?></dd></div>
            <div class="detail-fact"><dt>Price</dt><dd><?= money($property['price']) ?><?= $property['purpose'] === 'rent' ? ' / month' : '' ?></dd></div>
          </dl>
        </section>
      </div>

      <aside class="detail-aside">
        <?php if ($agent): ?>
          <div class="agent-panel">
            <div class="agent-panel__head">
              <img src="<?= e(img($agent['photo'])) ?>" alt="<?= e($agent['name']) ?>"
                   onerror="this.src='<?= e(url('assets/img/placeholder.svg')) ?>'">
              <div>
                <p class="agent-panel__label">Your advisor</p>
                <h2 class="agent-panel__name"><?= e($agent['name']) ?></h2>
                <p class="agent-panel__role"><?= e($agent['designation']) ?></p>
              </div>
            </div>
            <p><?= e(excerpt($agent['bio'], 150)) ?></p>
            <div class="agent-panel__contacts">
              <?php if ($agent['phone']): ?>
                <a href="tel:<?= e(preg_replace('/\s+/', '', (string) $agent['phone'])) ?>"><?= icon('phone') ?> <?= e($agent['phone']) ?></a>
              <?php endif; ?>
              <?php if ($agent['email']): ?>
                <a href="mailto:<?= e($agent['email']) ?>"><?= icon('mail') ?> <?= e($agent['email']) ?></a>
              <?php endif; ?>
            </div>
            <form action="<?= url('save-property.php') ?>" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="property_id" value="<?= $propertyId ?>">
              <input type="hidden" name="action" value="<?= $saved ? 'remove' : 'save' ?>">
              <button class="btn btn--light btn--block" type="submit">
                <?= icon('heart') ?> <?= $saved ? 'Saved to shortlist' : 'Save this residence' ?>
              </button>
            </form>
          </div>
        <?php endif; ?>

        <div class="inquiry-card" id="enquire">
          <h3>Enquire privately</h3>
          <p>One advisor, one reply — within a working day. No listings flood.</p>
          <form action="<?= url('inquiry.php') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="property_id" value="<?= $propertyId ?>">
            <div class="field">
              <label for="inq-name">Name</label>
              <input type="text" id="inq-name" name="name" required minlength="2"
                     value="<?= e($old['name'] ?? '') ?>" placeholder="Your full name">
            </div>
            <div class="field">
              <label for="inq-email">Email</label>
              <input type="email" id="inq-email" name="email" required
                     value="<?= e($old['email'] ?? '') ?>" placeholder="you@example.com">
            </div>
            <div class="field">
              <label for="inq-phone">Phone <span class="field__hint">(optional)</span></label>
              <input type="tel" id="inq-phone" name="phone"
                     value="<?= e($old['phone'] ?? '') ?>" placeholder="+91 98200 11223">
            </div>
            <div class="field">
              <label for="inq-message">Message</label>
              <textarea id="inq-message" name="message" placeholder="I would like to arrange a private viewing…"><?= e(($old['message'] ?? '') !== '' ? $old['message'] : 'I would like to arrange a private viewing of ' . $property['title'] . '.') ?></textarea>
            </div>
            <button class="btn btn--gold btn--block" type="submit"><?= icon('mail') ?> Send enquiry</button>
            <p class="form-note">By sending this enquiry you agree to be contacted about this residence. Your details are never shared.</p>
          </form>
        </div>
      </aside>
    </div>
  </div>
</section>

<?php if ($similar): ?>
  <section class="section section--soft">
    <div class="container">
      <div class="section-head">
        <div class="section-head__text">
          <p class="eyebrow">Also considered</p>
          <h2>Residences you may also like</h2>
        </div>
        <a class="link-arrow" href="<?= url('properties.php') ?>">View all <?= icon('arrow') ?></a>
      </div>
      <div class="property-grid">
        <?php foreach ($similar as $property): ?>
          <?php include __DIR__ . '/includes/property-card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>

<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Photo viewer">
  <button class="lightbox__close" type="button" aria-label="Close">&times;</button>
  <button class="lightbox__prev" type="button" aria-label="Previous photo"><?= icon('arrow') ?></button>
  <img src="" alt="Property photo">
  <button class="lightbox__next" type="button" aria-label="Next photo"><?= icon('arrow') ?></button>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
