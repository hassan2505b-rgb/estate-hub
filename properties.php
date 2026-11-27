<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Properties';
$activeNav = 'properties';

$db = db();

/* ---------------- filter input ---------------- */
$purpose  = ($_GET['purpose'] ?? '') === 'rent' ? 'rent' : (($_GET['purpose'] ?? '') === 'sale' ? 'sale' : '');
$category = isset(categories()[$_GET['category'] ?? '']) ? $_GET['category'] : '';
$city     = trim((string) ($_GET['city'] ?? ''));
$beds     = max(0, (int) ($_GET['beds'] ?? 0));
$minPrice = max(0, (float) ($_GET['min_price'] ?? 0));
$maxPrice = max(0, (float) ($_GET['max_price'] ?? 0));
$keyword  = trim((string) ($_GET['q'] ?? ''));
$sort     = in_array($_GET['sort'] ?? '', ['newest', 'price-asc', 'price-desc'], true) ? $_GET['sort'] : 'newest';
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 9;

$cities = $db->query('SELECT DISTINCT city FROM properties ORDER BY city')->fetchAll(PDO::FETCH_COLUMN);
if ($city !== '' && !in_array($city, $cities, true)) {
    $city = '';
}

/* ---------------- query build ---------------- */
$where  = ['1 = 1'];
$params = [];

if ($purpose !== '') {
    $where[] = 'p.purpose = ?';
    $params[] = $purpose;
}
if ($category !== '') {
    $where[] = 'p.category = ?';
    $params[] = $category;
}
if ($city !== '') {
    $where[] = 'p.city = ?';
    $params[] = $city;
}
if ($beds > 0) {
    $where[] = 'p.bedrooms >= ?';
    $params[] = $beds;
}
if ($minPrice > 0) {
    $where[] = 'p.price >= ?';
    $params[] = (int) $minPrice;
}
if ($maxPrice > 0) {
    $where[] = 'p.price <= ?';
    $params[] = (int) $maxPrice;
}
if ($keyword !== '') {
    $where[] = '(p.title LIKE ? OR p.location LIKE ? OR p.city LIKE ? OR p.description LIKE ?)';
    $like = '%' . $keyword . '%';
    array_push($params, $like, $like, $like, $like);
}

$whereSql = implode(' AND ', $where);
$orderSql = match ($sort) {
    'price-asc'  => 'p.price ASC',
    'price-desc' => 'p.price DESC',
    default      => 'p.featured DESC, p.created_at DESC, p.id DESC',
};

$countStmt = $db->prepare("SELECT COUNT(*) FROM properties p WHERE $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT p.* FROM properties p WHERE $whereSql ORDER BY $orderSql LIMIT $perPage OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$properties = $stmt->fetchAll();

/* ---------------- helpers ---------------- */
function listings_url(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    foreach ($params as $key => $value) {
        if ($value === '' || $value === null || $value === 0 || ($key === 'page' && (int) $value === 1)) {
            unset($params[$key]);
        }
    }
    $query = http_build_query($params);
    return url('properties.php') . ($query ? '?' . $query : '');
}

$activeFilters = [];
if ($purpose !== '') {
    $activeFilters[] = ['label' => purpose_label($purpose), 'remove' => listings_url(['purpose' => '', 'page' => 1])];
}
if ($category !== '') {
    $activeFilters[] = ['label' => category_label($category), 'remove' => listings_url(['category' => '', 'page' => 1])];
}
if ($city !== '') {
    $activeFilters[] = ['label' => $city, 'remove' => listings_url(['city' => '', 'page' => 1])];
}
if ($beds > 0) {
    $activeFilters[] = ['label' => $beds . '+ bedrooms', 'remove' => listings_url(['beds' => '', 'page' => 1])];
}
if ($minPrice > 0 || $maxPrice > 0) {
    $label = ($minPrice > 0 ? money($minPrice) : 'Any') . ' – ' . ($maxPrice > 0 ? money($maxPrice) : 'Any');
    $activeFilters[] = ['label' => $label, 'remove' => listings_url(['min_price' => '', 'max_price' => '', 'page' => 1])];
}
if ($keyword !== '') {
    $activeFilters[] = ['label' => '“' . $keyword . '”', 'remove' => listings_url(['q' => '', 'page' => 1])];
}

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero page-hero--compact">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= url('index.php') ?>">Home</a>
      <span class="breadcrumb__sep">/</span>
      <span>Properties</span>
    </nav>
    <h1>The collection</h1>
    <p>Every residence below has been visited, photographed and considered by our advisors before it reached this page.</p>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <div class="listings-layout">

      <!-- ---------- filters ---------- -->
      <aside>
        <form class="filters" action="<?= url('properties.php') ?>" method="get" id="filterForm">
          <div class="filters__head">
            <h2>Refine</h2>
            <a class="filters__reset" href="<?= url('properties.php') ?>">Reset</a>
          </div>

          <div class="field">
            <label for="f-q">Search</label>
            <input type="search" id="f-q" name="q" value="<?= e($keyword) ?>" placeholder="Title, area, city…">
          </div>

          <div class="field">
            <label for="f-purpose">Purpose</label>
            <select id="f-purpose" name="purpose">
              <option value="">Buy or rent</option>
              <option value="sale" <?= $purpose === 'sale' ? 'selected' : '' ?>>Buy</option>
              <option value="rent" <?= $purpose === 'rent' ? 'selected' : '' ?>>Rent</option>
            </select>
          </div>

          <div class="field">
            <label for="f-category">Property type</label>
            <select id="f-category" name="category">
              <option value="">All types</option>
              <?php foreach (categories() as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="f-city">City</label>
            <select id="f-city" name="city">
              <option value="">Any city</option>
              <?php foreach ($cities as $option): ?>
                <option value="<?= e($option) ?>" <?= $city === $option ? 'selected' : '' ?>><?= e($option) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <span class="field-label">Bedrooms</span>
            <div class="chip-group">
              <?php foreach ([0 => 'Any', 2 => '2+', 3 => '3+', 4 => '4+', 5 => '5+'] as $value => $label): ?>
                <a class="chip <?= $beds === $value ? 'is-active' : '' ?>"
                   href="<?= e(listings_url(['beds' => $value === 0 ? '' : $value, 'page' => 1])) ?>"><?= $label ?></a>
              <?php endforeach; ?>
            </div>
          </div>

          <p class="filters__group-title">Price (₹)</p>
          <div class="price-range">
            <div class="field">
              <label for="f-min">Minimum</label>
              <input type="number" id="f-min" name="min_price" min="0" step="100000" placeholder="0"
                     value="<?= $minPrice > 0 ? (int) $minPrice : '' ?>">
            </div>
            <div class="field">
              <label for="f-max">Maximum</label>
              <input type="number" id="f-max" name="max_price" min="0" step="100000" placeholder="Any"
                     value="<?= $maxPrice > 0 ? (int) $maxPrice : '' ?>">
            </div>
          </div>

          <button class="btn btn--dark btn--block" type="submit" style="margin-top:8px;">Apply filters</button>
        </form>
      </aside>

      <!-- ---------- results ---------- -->
      <div class="listings-main">
        <div class="listings-toolbar">
          <p class="listings-count"><strong><?= $total ?></strong> <?= $total === 1 ? 'residence' : 'residences' ?> found<?= $city !== '' ? ' in ' . e($city) : '' ?></p>
          <form method="get" action="<?= url('properties.php') ?>" data-auto-submit>
            <?php foreach ($_GET as $key => $value): ?>
              <?php if ($key !== 'sort' && $key !== 'page' && is_scalar($value)): ?>
                <input type="hidden" name="<?= e((string) $key) ?>" value="<?= e((string) $value) ?>">
              <?php endif; ?>
            <?php endforeach; ?>
            <label class="listings-sort">
              Sort
              <select name="sort" aria-label="Sort properties">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
                <option value="price-asc" <?= $sort === 'price-asc' ? 'selected' : '' ?>>Price: low to high</option>
                <option value="price-desc" <?= $sort === 'price-desc' ? 'selected' : '' ?>>Price: high to low</option>
              </select>
            </label>
          </form>
        </div>

        <?php if ($activeFilters): ?>
          <div class="active-filters">
            <?php foreach ($activeFilters as $filter): ?>
              <a class="chip" href="<?= e($filter['remove']) ?>"><?= e($filter['label']) ?><span>&times;</span></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!$properties): ?>
          <div class="empty-state">
            <?= icon('search') ?>
            <h3>No residences match those filters</h3>
            <p>Try widening your search — or tell us what you are looking for and we will keep an eye out privately.</p>
            <div class="btn-row" style="justify-content:center;">
              <a class="btn btn--outline" href="<?= url('properties.php') ?>">Clear filters</a>
              <a class="btn btn--gold" href="<?= url('contact.php') ?>">Speak to an advisor</a>
            </div>
          </div>
        <?php else: ?>
          <div class="property-grid property-grid--2">
            <?php foreach ($properties as $property): ?>
              <?php include __DIR__ . '/includes/property-card.php'; ?>
            <?php endforeach; ?>
          </div>

          <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Pagination">
              <a class="<?= $page <= 1 ? 'is-disabled' : '' ?>" href="<?= e(listings_url(['page' => $page - 1])) ?>" aria-label="Previous page">←</a>
              <?php
                $start = max(1, $page - 2);
                $end = min($pages, $page + 2);
                if ($start > 1) {
                    echo '<a href="' . e(listings_url(['page' => 1])) . '">1</a>';
                    if ($start > 2) echo '<span class="is-disabled">…</span>';
                }
                for ($i = $start; $i <= $end; $i++):
              ?>
                <?php if ($i === $page): ?>
                  <span class="is-current" aria-current="page"><?= $i ?></span>
                <?php else: ?>
                  <a href="<?= e(listings_url(['page' => $i])) ?>"><?= $i ?></a>
                <?php endif; ?>
              <?php endfor; ?>
              <?php if ($end < $pages): ?>
                <?php if ($end < $pages - 1) echo '<span class="is-disabled">…</span>'; ?>
                <a href="<?= e(listings_url(['page' => $pages])) ?>"><?= $pages ?></a>
              <?php endif; ?>
              <a class="<?= $page >= $pages ? 'is-disabled' : '' ?>" href="<?= e(listings_url(['page' => $page + 1])) ?>" aria-label="Next page">→</a>
            </nav>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
