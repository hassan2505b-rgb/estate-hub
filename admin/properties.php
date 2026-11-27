<?php
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$db = db();
$adminActive = 'properties';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($id > 0 && $action === 'delete') {
        $stmt = $db->prepare('DELETE FROM properties WHERE id = ?');
        $stmt->execute([$id]);
        flash('success', 'Property deleted.');
    } elseif ($id > 0 && $action === 'feature') {
        $stmt = $db->prepare('UPDATE properties SET featured = 1 - featured WHERE id = ?');
        $stmt->execute([$id]);
        flash('success', 'Featured flag updated.');
    }
    redirect('admin/properties.php');
}

$q        = trim((string) ($_GET['q'] ?? ''));
$status   = in_array($_GET['status'] ?? '', ['available', 'sold', 'rented'], true) ? $_GET['status'] : '';
$category = isset(categories()[$_GET['category'] ?? '']) ? $_GET['category'] : '';
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 20;

$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(p.title LIKE ? OR p.city LIKE ? OR p.location LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($status !== '') {
    $where[] = 'p.status = ?';
    $params[] = $status;
}
if ($category !== '') {
    $where[] = 'p.category = ?';
    $params[] = $category;
}
$whereSql = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM properties p WHERE $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $db->prepare(
    "SELECT p.*, a.name AS agent_name,
            (SELECT COUNT(*) FROM property_images pi WHERE pi.property_id = p.id) AS image_count
     FROM properties p
     LEFT JOIN agents a ON a.id = p.agent_id
     WHERE $whereSql
     ORDER BY p.created_at DESC, p.id DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$properties = $stmt->fetchAll();

function admin_properties_url(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    foreach ($params as $key => $value) {
        if ($value === '' || $value === null) {
            unset($params[$key]);
        }
    }
    $query = http_build_query($params);
    return url('admin/properties.php') . ($query ? '?' . $query : '');
}

$pageTitle = 'Manage Properties';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<section class="section section--tight">
  <div class="container">
    <div class="admin-head">
      <div>
        <p class="eyebrow eyebrow--plain">Collection</p>
        <h1>Properties</h1>
        <p><?= $total ?> residence<?= $total === 1 ? '' : 's' ?> in the catalogue.</p>
      </div>
      <div class="admin-head__actions">
        <a class="btn btn--gold btn--sm" href="<?= url('admin/property-edit.php') ?>"><?= icon('plus') ?> Add property</a>
      </div>
    </div>

    <form class="admin-toolbar" action="<?= url('admin/properties.php') ?>" method="get">
      <div class="admin-search">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search title, city, locality…" aria-label="Search properties">
        <select name="status" aria-label="Status">
          <option value="">All statuses</option>
          <?php foreach (['available' => 'Available', 'sold' => 'Sold', 'rented' => 'Rented'] as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="category" aria-label="Category">
          <option value="">All types</option>
          <?php foreach (categories() as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn--dark btn--sm" type="submit">Filter</button>
        <?php if ($q !== '' || $status !== '' || $category !== ''): ?>
          <a class="admin-note" href="<?= url('admin/properties.php') ?>">Clear</a>
        <?php endif; ?>
      </div>
      <span class="admin-note">Page <?= $page ?> of <?= $pages ?></span>
    </form>

    <?php if (!$properties): ?>
      <div class="empty-state">
        <?= icon('home') ?>
        <h3>No properties match</h3>
        <p>Adjust the filters, or add a new residence to the collection.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Property</th>
              <th>Type</th>
              <th>Price</th>
              <th>Status</th>
              <th>Advisor</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($properties as $property): ?>
              <tr>
                <td>
                  <div style="display:flex;gap:12px;align-items:center;min-width:240px;">
                    <img class="thumb" src="<?= e(img(property_cover((int) $property['id']))) ?>" alt=""
                         onerror="this.src='<?= e(url('assets/img/placeholder.svg')) ?>'">
                    <div>
                      <a href="<?= property_url($property) ?>"><?= e($property['title']) ?></a>
                      <small><?= e($property['location']) ?>, <?= e($property['city']) ?></small>
                      <small><?= (int) $property['image_count'] ?> photo<?= (int) $property['image_count'] === 1 ? '' : 's' ?><?= (int) $property['featured'] === 1 ? ' · featured' : '' ?></small>
                    </div>
                  </div>
                </td>
                <td>
                  <?= e(category_label($property['category'])) ?>
                  <small><?= purpose_label($property['purpose']) ?></small>
                </td>
                <td><?= money($property['price']) ?><?= $property['purpose'] === 'rent' ? '<small>per month</small>' : '' ?></td>
                <td><span class="status-pill status-pill--<?= e($property['status']) ?>"><?= status_label($property['status']) ?></span></td>
                <td><?= e($property['agent_name'] ?: '—') ?></td>
                <td>
                  <div class="table-actions">
                    <a class="btn btn--outline" href="<?= url('admin/property-edit.php?id=' . (int) $property['id']) ?>">Edit</a>
                    <form action="<?= url('admin/properties.php') ?>" method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int) $property['id'] ?>">
                      <input type="hidden" name="action" value="feature">
                      <button class="btn btn--outline" type="submit"><?= (int) $property['featured'] === 1 ? 'Unfeature' : 'Feature' ?></button>
                    </form>
                    <form action="<?= url('admin/properties.php') ?>" method="post"
                          onsubmit="return confirm('Delete this property permanently?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int) $property['id'] ?>">
                      <input type="hidden" name="action" value="delete">
                      <button class="btn btn--outline" type="submit">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Pagination" style="margin-top:24px;">
          <a class="<?= $page <= 1 ? 'is-disabled' : '' ?>" href="<?= e(admin_properties_url(['page' => $page - 1])) ?>">←</a>
          <?php for ($i = 1; $i <= $pages; $i++): ?>
            <?php if ($i === $page): ?>
              <span class="is-current"><?= $i ?></span>
            <?php else: ?>
              <a href="<?= e(admin_properties_url(['page' => $i])) ?>"><?= $i ?></a>
            <?php endif; ?>
          <?php endfor; ?>
          <a class="<?= $page >= $pages ? 'is-disabled' : '' ?>" href="<?= e(admin_properties_url(['page' => $page + 1])) ?>">→</a>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
