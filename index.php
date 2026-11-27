<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Exceptional Homes, Quietly Found';
$activeNav = 'home';
$bodyClass = 'page-home';

$db = db();

$featured = $db->query(
    "SELECT * FROM properties
     WHERE status = 'available' AND featured = 1
     ORDER BY created_at DESC, id DESC LIMIT 6"
)->fetchAll();
if (count($featured) < 3) {
    $featured = $db->query(
        "SELECT * FROM properties WHERE status = 'available' ORDER BY featured DESC, id DESC LIMIT 6"
    )->fetchAll();
}

$agents = $db->query('SELECT * FROM agents ORDER BY experience DESC LIMIT 4')->fetchAll();
$testimonials = $db->query('SELECT * FROM testimonials ORDER BY id ASC LIMIT 3')->fetchAll();
$cities = $db->query('SELECT DISTINCT city FROM properties ORDER BY city ASC')->fetchAll(PDO::FETCH_COLUMN);

$categoryCounts = [];
foreach ($db->query('SELECT category, COUNT(*) AS total FROM properties GROUP BY category') as $row) {
    $categoryCounts[$row['category']] = (int) $row['total'];
}
$totalProperties = (int) $db->query('SELECT COUNT(*) FROM properties')->fetchColumn();
$totalCities = (int) $db->query('SELECT COUNT(DISTINCT city) FROM properties')->fetchColumn();
$totalAgents = (int) $db->query('SELECT COUNT(*) FROM agents')->fetchColumn();

$categoryImages = [
    'villa'      => 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1000&q=80',
    'penthouse'  => 'https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=1000&q=80',
    'apartment'  => 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1000&q=80',
    'townhouse'  => 'https://images.unsplash.com/photo-1568605114967-8130f3a36994?auto=format&fit=crop&w=1000&q=80',
    'plot'       => 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=1000&q=80',
    'commercial' => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1000&q=80',
];

require __DIR__ . '/includes/header.php';
?>

<!-- ============ HERO ============ -->
<section class="hero">
  <div class="hero__media">
    <img src="https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=2000&q=85"
         alt="A contemporary luxury villa at dusk">
  </div>
  <div class="hero__overlay"></div>

  <div class="hero__side" aria-hidden="true">
    <div class="hero__stat"><strong><?= $totalProperties ?>+</strong><span>Curated homes</span></div>
    <div class="hero__stat"><strong><?= $totalCities ?></strong><span>Cities</span></div>
    <div class="hero__stat"><strong>12</strong><span>Years of trust</span></div>
  </div>

  <div class="hero__inner">
    <div class="container">
      <div class="hero__content">
        <p class="eyebrow">Private Real Estate Advisory · Since 2012</p>
        <h1 class="hero__title">Homes with a<br>sense of <em>quiet</em>.</h1>
        <p class="hero__sub">A considered collection of villas, penthouses and residences across India — chosen for architecture, light and the life they make possible.</p>
        <div class="hero__actions">
          <a class="btn btn--gold btn--lg" href="<?= url('properties.php') ?>">Explore the collection <?= icon('arrow') ?></a>
          <a class="hero__scroll" href="#featured"><?= icon('arrow') ?> Scroll to discover</a>
        </div>
      </div>
    </div>
  </div>

  <div class="container" style="position: relative; z-index: 4;">
    <div class="search-card">
      <div class="search-card__head">
        <h2 class="search-card__title">Find your residence</h2>
        <span class="search-card__hint"><?= $totalProperties ?> homes · <?= $totalCities ?> cities</span>
      </div>
      <form class="search-form" action="<?= url('properties.php') ?>" method="get">
        <div class="field">
          <label for="s-purpose">I want to</label>
          <select id="s-purpose" name="purpose">
            <option value="">Buy or rent</option>
            <option value="sale">Buy a home</option>
            <option value="rent">Rent a home</option>
          </select>
        </div>
        <div class="field">
          <label for="s-city">Location</label>
          <select id="s-city" name="city">
            <option value="">Any city</option>
            <?php foreach ($cities as $city): ?>
              <option value="<?= e($city) ?>"><?= e($city) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="s-category">Property type</label>
          <select id="s-category" name="category">
            <option value="">All types</option>
            <?php foreach (categories() as $key => $label): ?>
              <option value="<?= e($key) ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="s-beds">Bedrooms</label>
          <select id="s-beds" name="beds">
            <option value="">Any</option>
            <option value="2">2+</option>
            <option value="3">3+</option>
            <option value="4">4+</option>
            <option value="5">5+</option>
          </select>
        </div>
        <button class="btn btn--gold" type="submit"><?= icon('search') ?> Search</button>
      </form>
    </div>
  </div>
</section>

<!-- ============ FEATURED ============ -->
<section class="section" id="featured" style="padding-top: clamp(96px, 11vw, 150px);">
  <div class="container">
    <div class="section-head">
      <div class="section-head__text">
        <p class="eyebrow">The Collection</p>
        <h2>Residences of distinction</h2>
        <p>Each home in our collection is personally visited, photographed and vetted — so what you see is exactly what you will find.</p>
      </div>
      <a class="link-arrow" href="<?= url('properties.php') ?>">View all properties <?= icon('arrow') ?></a>
    </div>

    <div class="property-grid">
      <?php foreach ($featured as $property): ?>
        <?php include __DIR__ . '/includes/property-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ CATEGORIES ============ -->
<section class="section section--soft">
  <div class="container">
    <div class="section-head">
      <div class="section-head__text">
        <p class="eyebrow">By type</p>
        <h2>Browse a certain way of living</h2>
      </div>
      <a class="link-arrow" href="<?= url('properties.php') ?>">All categories <?= icon('arrow') ?></a>
    </div>

    <div class="category-grid" data-reveal>
      <?php foreach ($categoryImages as $key => $image): ?>
        <a class="category-tile" href="<?= url('properties.php?category=' . rawurlencode($key)) ?>">
          <img src="<?= e($image) ?>" alt="<?= e(category_label($key)) ?>" loading="lazy">
          <div class="category-tile__content">
            <span class="category-tile__count"><?= $categoryCounts[$key] ?? 0 ?> properties</span>
            <h3 class="category-tile__name"><?= e(category_label($key)) ?></h3>
            <span class="category-tile__link">Discover <?= icon('arrow') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ STATS ============ -->
<section class="section section--green section--tight">
  <div class="container">
    <div class="stat-band">
      <div class="stat">
        <span class="stat__num"><?= $totalProperties * 22 ?>+</span>
        <span class="stat__label">Homes placed</span>
      </div>
      <div class="stat">
        <span class="stat__num">₹4,200 Cr</span>
        <span class="stat__label">Value transacted</span>
      </div>
      <div class="stat">
        <span class="stat__num"><?= $totalCities ?></span>
        <span class="stat__label">Cities covered</span>
      </div>
      <div class="stat">
        <span class="stat__num">96%</span>
        <span class="stat__label">Clients who return</span>
      </div>
    </div>
  </div>
</section>

<!-- ============ VALUES / STORY ============ -->
<section class="section">
  <div class="container">
    <div class="story-split">
      <div class="story-media" data-reveal>
        <img src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1200&q=80"
             alt="Warm, minimal luxury living room" loading="lazy">
        <div class="story-media__tag">
          <strong>Since 2012</strong>
          <span>Quietly advising discerning families</span>
        </div>
      </div>
      <div class="story-body" data-reveal>
        <p class="eyebrow">The Estate Hub philosophy</p>
        <h2>A quieter way to move home.</h2>
        <p>We are not a portal. We are a small team of advisors who believe the right home is found slowly — through conversation, patience and an eye for the details that make a place feel like yours.</p>
        <p>From the first viewing to the final signature, one advisor stays with you. No hand-offs, no pressure, no noise. Just honest counsel and a collection worth trusting.</p>
        <div class="story-sign">
          Anaya Kapoor
          <span>Founder &amp; Principal Advisor</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ AGENTS ============ -->
<section class="section section--soft">
  <div class="container">
    <div class="section-head">
      <div class="section-head__text">
        <p class="eyebrow">The people</p>
        <h2>Advisors, not agents</h2>
        <p>Each advisor knows their city street by street — and will tell you honestly when a home is not right.</p>
      </div>
      <a class="link-arrow" href="<?= url('about.php#agents') ?>">Meet the team <?= icon('arrow') ?></a>
    </div>

    <div class="agent-grid">
      <?php foreach ($agents as $agent): ?>
        <div class="agent-card" data-reveal>
          <div class="agent-card__photo">
            <img src="<?= img($agent['photo']) ?>" alt="<?= e($agent['name']) ?>" loading="lazy"
                 onerror="this.src='<?= e(url('assets/img/placeholder.svg')) ?>'">
            <div class="agent-card__social">
              <a href="tel:<?= e(preg_replace('/\s+/', '', (string) $agent['phone'])) ?>" aria-label="Call <?= e($agent['name']) ?>">CALL</a>
              <a href="mailto:<?= e($agent['email']) ?>" aria-label="Email <?= e($agent['name']) ?>">MAIL</a>
            </div>
          </div>
          <h3><?= e($agent['name']) ?></h3>
          <p class="agent-card__role"><?= e($agent['designation']) ?></p>
          <p class="agent-card__meta"><?= (int) $agent['experience'] ?> years · <?= (int) $agent['deals'] ?> residences placed</p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ TESTIMONIALS ============ -->
<section class="section">
  <div class="container">
    <div class="section-head section-head--center">
      <div class="section-head__text">
        <p class="eyebrow eyebrow--plain">In their words</p>
        <h2>Trusted with what matters</h2>
      </div>
    </div>
    <div class="testimonial-grid">
      <?php foreach ($testimonials as $testimonial): ?>
        <figure class="testimonial" data-reveal>
          <div class="testimonial__mark"><?= icon('quote') ?></div>
          <?= star_rating((int) $testimonial['rating']) ?>
          <blockquote class="testimonial__quote" style="margin:0;">“<?= e($testimonial['quote']) ?>”</blockquote>
          <figcaption class="testimonial__foot">
            <img src="<?= img($testimonial['photo']) ?>" alt="" loading="lazy"
                 onerror="this.src='<?= e(url('assets/img/placeholder.svg')) ?>'">
            <div>
              <p class="testimonial__name"><?= e($testimonial['name']) ?></p>
              <p class="testimonial__role"><?= e($testimonial['role']) ?></p>
            </div>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ CTA ============ -->
<section style="padding-bottom: clamp(64px, 9vw, 110px);">
  <div class="container">
    <div class="cta-split" data-reveal>
      <div class="cta-split__media">
        <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1400&q=80"
             alt="Elegant modern home exterior" loading="lazy">
      </div>
      <div class="cta-split__body">
        <p class="eyebrow">Private viewings</p>
        <h2>Let us find the one that feels inevitable.</h2>
        <p>Share what you are looking for. We will reply within one working day with a short, considered list — never a flood of listings.</p>
        <div class="btn-row">
          <a class="btn btn--gold" href="<?= url('contact.php') ?>">Arrange a consultation</a>
          <a class="btn btn--light" href="<?= url('properties.php') ?>">Browse residences</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
