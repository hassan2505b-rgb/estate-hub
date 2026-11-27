<?php
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$db = db();
$adminActive = 'properties';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$editing = $id > 0;
$property = null;

if ($editing) {
    $stmt = $db->prepare('SELECT * FROM properties WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $property = $stmt->fetch();
    if (!$property) {
        flash('error', 'That property could not be found.');
        redirect('admin/properties.php');
    }
}

$agents = $db->query('SELECT id, name FROM agents ORDER BY name')->fetchAll();
$allAmenities = $db->query('SELECT * FROM amenities ORDER BY name')->fetchAll();
$knownAmenityIds = array_map('intval', array_column($allAmenities, 'id'));

$selectedAmenities = [];
if ($editing) {
    $stmt = $db->prepare('SELECT amenity_id FROM property_amenities WHERE property_id = ?');
    $stmt->execute([$id]);
    $selectedAmenities = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

$form = [
    'title'       => $property['title'] ?? '',
    'slug'        => $property['slug'] ?? '',
    'category'    => $property['category'] ?? 'villa',
    'purpose'     => $property['purpose'] ?? 'sale',
    'price'       => (string) ($property['price'] ?? ''),
    'location'    => $property['location'] ?? '',
    'city'        => $property['city'] ?? '',
    'address'     => $property['address'] ?? '',
    'bedrooms'    => (string) ($property['bedrooms'] ?? '0'),
    'bathrooms'   => (string) ($property['bathrooms'] ?? '0'),
    'area_sqft'   => (string) ($property['area_sqft'] ?? ''),
    'description' => $property['description'] ?? '',
    'status'      => $property['status'] ?? 'available',
    'featured'    => (int) ($property['featured'] ?? 0),
    'agent_id'    => (string) ($property['agent_id'] ?? ''),
];
$imagesText = $editing ? implode("\n", property_images($id)) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form = [
        'title'       => trim((string) ($_POST['title'] ?? '')),
        'slug'        => trim((string) ($_POST['slug'] ?? '')),
        'category'    => (string) ($_POST['category'] ?? ''),
        'purpose'     => (string) ($_POST['purpose'] ?? ''),
        'price'       => trim((string) ($_POST['price'] ?? '0')),
        'location'    => trim((string) ($_POST['location'] ?? '')),
        'city'        => trim((string) ($_POST['city'] ?? '')),
        'address'     => trim((string) ($_POST['address'] ?? '')),
        'bedrooms'    => (string) max(0, (int) ($_POST['bedrooms'] ?? 0)),
        'bathrooms'   => (string) max(0, (int) ($_POST['bathrooms'] ?? 0)),
        'area_sqft'   => (string) max(0, (int) ($_POST['area_sqft'] ?? 0)),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'status'      => (string) ($_POST['status'] ?? 'available'),
        'featured'    => isset($_POST['featured']) ? 1 : 0,
        'agent_id'    => (string) ($_POST['agent_id'] ?? ''),
    ];
    $imagesText = trim((string) ($_POST['images'] ?? ''));
    $selectedAmenities = array_values(array_intersect(
        $knownAmenityIds,
        array_map('intval', (array) ($_POST['amenities'] ?? []))
    ));

    $errors = [];
    if ($form['title'] === '') {
        $errors[] = 'A title is required.';
    }
    if (!isset(categories()[$form['category']])) {
        $errors[] = 'Choose a valid property type.';
    }
    if (!in_array($form['purpose'], ['sale', 'rent'], true)) {
        $errors[] = 'Choose a valid purpose.';
    }
    if (!in_array($form['status'], ['available', 'sold', 'rented'], true)) {
        $errors[] = 'Choose a valid status.';
    }
    if ($form['location'] === '' || $form['city'] === '') {
        $errors[] = 'Locality and city are required.';
    }
    if (!is_numeric($form['price']) || (float) $form['price'] < 0) {
        $errors[] = 'Enter a valid price.';
    }
    if ($form['agent_id'] !== '') {
        $agentIds = array_map('intval', array_column($agents, 'id'));
        if (!in_array((int) $form['agent_id'], $agentIds, true)) {
            $form['agent_id'] = '';
        }
    }

    if (!$errors) {
        $base = $form['slug'] !== '' ? slugify($form['slug']) : slugify($form['title']);
        $slug = $base;
        $suffix = 2;
        while (true) {
            $check = $db->prepare('SELECT id FROM properties WHERE slug = ? AND id <> ? LIMIT 1');
            $check->execute([$slug, $id]);
            if (!$check->fetchColumn()) {
                break;
            }
            $slug = $base . '-' . $suffix++;
        }

        $values = [
            $form['title'],
            $slug,
            $form['category'],
            $form['purpose'],
            (int) $form['price'],
            $form['location'],
            $form['city'],
            $form['address'] !== '' ? $form['address'] : null,
            (int) $form['bedrooms'],
            (int) $form['bathrooms'],
            (int) $form['area_sqft'],
            $form['description'] !== '' ? $form['description'] : null,
            $form['status'],
            $form['featured'],
            $form['agent_id'] !== '' ? (int) $form['agent_id'] : null,
        ];

        if ($editing) {
            $values[] = $id;
            $stmt = $db->prepare(
                'UPDATE properties SET title = ?, slug = ?, category = ?, purpose = ?, price = ?,
                 location = ?, city = ?, address = ?, bedrooms = ?, bathrooms = ?, area_sqft = ?,
                 description = ?, status = ?, featured = ?, agent_id = ? WHERE id = ?'
            );
        } else {
            $stmt = $db->prepare(
                'INSERT INTO properties (title, slug, category, purpose, price, location, city, address,
                 bedrooms, bathrooms, area_sqft, description, status, featured, agent_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
        }
        $stmt->execute($values);
        if (!$editing) {
            $id = (int) $db->lastInsertId();
            $editing = true;
        }

        /* images: one URL per line */
        $db->prepare('DELETE FROM property_images WHERE property_id = ?')->execute([$id]);
        $imageStmt = $db->prepare('INSERT INTO property_images (property_id, image_url, sort_order) VALUES (?, ?, ?)');
        $lines = preg_split('/\r?\n/', $imagesText) ?: [];
        $sort = 0;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $imageStmt->execute([$id, $line, $sort++]);
        }

        /* amenities */
        $db->prepare('DELETE FROM property_amenities WHERE property_id = ?')->execute([$id]);
        $amenityStmt = $db->prepare('INSERT IGNORE INTO property_amenities (property_id, amenity_id) VALUES (?, ?)');
        foreach ($selectedAmenities as $amenityId) {
            $amenityStmt->execute([$id, $amenityId]);
        }

        flash('success', $property !== null ? 'Property updated.' : 'Property added to the collection.');
        redirect('admin/properties.php');
    }

    flash('error', implode(' ', $errors));
}

$pageTitle = $editing ? 'Edit Property' : 'Add Property';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<section class="section section--tight">
  <div class="container">
    <div class="admin-head">
      <div>
        <p class="eyebrow eyebrow--plain"><?= $editing ? 'Editing' : 'New residence' ?></p>
        <h1><?= $editing ? e($property['title']) : 'Add a property' ?></h1>
        <p><?= $editing ? 'Update the details, gallery and amenities below.' : 'Add a residence to the collection.' ?></p>
      </div>
      <div class="admin-head__actions">
        <?php if ($editing): ?>
          <a class="btn btn--outline btn--sm" href="<?= url('property.php?slug=' . rawurlencode($property['slug'])) ?>">View page</a>
        <?php endif; ?>
        <a class="btn btn--outline btn--sm" href="<?= url('admin/properties.php') ?>">Back to list</a>
      </div>
    </div>

    <form class="form-card" action="<?= url('admin/property-edit.php') ?>" method="post">
      <?= csrf_field() ?>
      <?php if ($editing): ?>
        <input type="hidden" name="id" value="<?= $id ?>">
      <?php endif; ?>

      <h2>Essentials</h2>
      <p>Start with the facts buyers and renters search by.</p>
      <div class="form-grid">
        <div class="field field--full">
          <label for="p-title">Title *</label>
          <input type="text" id="p-title" name="title" required value="<?= e($form['title']) ?>" placeholder="The Verde Residence">
        </div>
        <div class="field">
          <label for="p-slug">URL slug</label>
          <input type="text" id="p-slug" name="slug" value="<?= e($form['slug']) ?>" placeholder="auto-generated from title">
        </div>
        <div class="field">
          <label for="p-category">Property type *</label>
          <select id="p-category" name="category" required>
            <?php foreach (categories() as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= $form['category'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="p-purpose">Purpose *</label>
          <select id="p-purpose" name="purpose" required>
            <option value="sale" <?= $form['purpose'] === 'sale' ? 'selected' : '' ?>>For sale</option>
            <option value="rent" <?= $form['purpose'] === 'rent' ? 'selected' : '' ?>>For rent</option>
          </select>
        </div>
        <div class="field">
          <label for="p-price">Price (₹) *</label>
          <input type="number" id="p-price" name="price" min="0" step="1000" required value="<?= e($form['price']) ?>" placeholder="185000000">
        </div>
        <div class="field">
          <label for="p-location">Locality *</label>
          <input type="text" id="p-location" name="location" required value="<?= e($form['location']) ?>" placeholder="Juhu Tara Road">
        </div>
        <div class="field">
          <label for="p-city">City *</label>
          <input type="text" id="p-city" name="city" required value="<?= e($form['city']) ?>" placeholder="Mumbai">
        </div>
        <div class="field field--full">
          <label for="p-address">Address</label>
          <input type="text" id="p-address" name="address" value="<?= e($form['address']) ?>" placeholder="Plot 14, Juhu Tara Road, Mumbai 400049">
        </div>
        <div class="field">
          <label for="p-bedrooms">Bedrooms</label>
          <input type="number" id="p-bedrooms" name="bedrooms" min="0" max="30" value="<?= e($form['bedrooms']) ?>">
        </div>
        <div class="field">
          <label for="p-bathrooms">Bathrooms</label>
          <input type="number" id="p-bathrooms" name="bathrooms" min="0" max="30" value="<?= e($form['bathrooms']) ?>">
        </div>
        <div class="field">
          <label for="p-area">Area (sq. ft.)</label>
          <input type="number" id="p-area" name="area_sqft" min="0" step="1" value="<?= e($form['area_sqft']) ?>">
        </div>
        <div class="field">
          <label for="p-status">Status</label>
          <select id="p-status" name="status">
            <?php foreach (['available' => 'Available', 'sold' => 'Sold', 'rented' => 'Rented'] as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= $form['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="p-agent">Advisor</label>
          <select id="p-agent" name="agent_id">
            <option value="">Unassigned</option>
            <?php foreach ($agents as $agent): ?>
              <option value="<?= (int) $agent['id'] ?>" <?= $form['agent_id'] === (string) $agent['id'] ? 'selected' : '' ?>><?= e($agent['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <span class="field-label">Visibility</span>
          <label class="checkbox-row" for="p-featured">
            <input type="checkbox" id="p-featured" name="featured" value="1" <?= (int) $form['featured'] === 1 ? 'checked' : '' ?>>
            Feature on the home page
          </label>
        </div>
        <div class="field field--full">
          <label for="p-description">Description</label>
          <textarea id="p-description" name="description" placeholder="Tell the story of this residence…"><?= e($form['description']) ?></textarea>
        </div>
      </div>

      <hr class="divider" style="margin:16px 0 26px;">
      <h2>Gallery</h2>
      <p>One image URL per line. The first image is used as the cover.</p>
      <div class="field">
        <label for="p-images">Image URLs</label>
        <textarea id="p-images" name="images" placeholder="https://…/photo-1.jpg&#10;https://…/photo-2.jpg"><?= e($imagesText) ?></textarea>
        <span class="field__hint">Unsplash or any absolute https:// image link works.</span>
      </div>

      <hr class="divider" style="margin:16px 0 26px;">
      <h2>Amenities</h2>
      <p>Select everything this residence offers.</p>
      <div class="checkbox-grid">
        <?php foreach ($allAmenities as $amenity): ?>
          <label class="checkbox-row" for="am-<?= (int) $amenity['id'] ?>">
            <input type="checkbox" id="am-<?= (int) $amenity['id'] ?>" name="amenities[]" value="<?= (int) $amenity['id'] ?>"
                   <?= in_array((int) $amenity['id'], $selectedAmenities, true) ? 'checked' : '' ?>>
            <?= e($amenity['name']) ?>
          </label>
        <?php endforeach; ?>
      </div>

      <div class="btn-row" style="margin-top:28px;">
        <button class="btn btn--gold" type="submit"><?= $editing ? 'Save changes' : 'Add property' ?></button>
        <a class="btn btn--outline" href="<?= url('admin/properties.php') ?>">Cancel</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
