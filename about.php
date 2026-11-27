<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Our Story';
$activeNav = 'about';
$bodyClass = 'page-about';

$db = db();
$agents = $db->query('SELECT * FROM agents ORDER BY experience DESC, id ASC')->fetchAll();
$testimonials = $db->query('SELECT * FROM testimonials ORDER BY id ASC')->fetchAll();
$totalProperties = (int) $db->query('SELECT COUNT(*) FROM properties')->fetchColumn();
$totalCities = (int) $db->query('SELECT COUNT(DISTINCT city) FROM properties')->fetchColumn();

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <div class="page-hero__inner">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= url('index.php') ?>">Home</a>
        <span class="breadcrumb__sep">/</span>
        <span>About</span>
      </nav>
      <p class="eyebrow">Since 2012</p>
      <h1>A small practice, built on trust.</h1>
      <p>Estate Hub is a private real-estate advisory — not a portal. We represent a deliberately small number of exceptional homes, and the families who choose them.</p>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="story-split">
      <div class="story-media" data-reveal>
        <img src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1200&q=80"
             alt="Warm, minimal luxury living room" loading="lazy">
        <div class="story-media__tag">
          <strong>12</strong>
          <span>Years of quiet counsel</span>
        </div>
      </div>
      <div class="story-body" data-reveal>
        <p class="eyebrow">The Estate Hub philosophy</p>
        <h2>Homes are found slowly.</h2>
        <p>We began in 2012 with a simple conviction: the right home cannot be rushed. It is found through conversation, patience and an eye for the details that make a place feel like yours.</p>
        <p>That is why we visit every residence personally, photograph it honestly and refuse to list anything we would not recommend to a friend. Our advisors stay with a client from the first viewing to the final signature — no hand-offs, no pressure, no noise.</p>
        <div class="story-sign">
          Anaya Kapoor
          <span>Founder &amp; Principal Advisor</span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section section--green section--tight">
  <div class="container">
    <div class="stat-band">
      <div class="stat">
        <span class="stat__num"><?= $totalProperties ?>+</span>
        <span class="stat__label">Curated residences</span>
      </div>
      <div class="stat">
        <span class="stat__num"><?= $totalCities ?></span>
        <span class="stat__label">Cities covered</span>
      </div>
      <div class="stat">
        <span class="stat__num"><?= count($agents) ?></span>
        <span class="stat__label">Senior advisors</span>
      </div>
      <div class="stat">
        <span class="stat__num">96%</span>
        <span class="stat__label">Clients who return</span>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div class="section-head__text">
        <p class="eyebrow">How we work</p>
        <h2>Three quiet promises</h2>
      </div>
    </div>
    <div class="category-grid">
      <article class="story-body" data-reveal>
        <h3>One advisor, start to finish</h3>
        <p>You will never repeat your story to a new face. The advisor who shows you the first home signs off on the last document.</p>
      </article>
      <article class="story-body" data-reveal>
        <h3>Only what we would choose</h3>
        <p>Every listing is visited, photographed and vetted. If a home is not right for you, we will say so — even if it costs us the sale.</p>
      </article>
      <article class="story-body" data-reveal>
        <h3>Discretion by default</h3>
        <p>Many of our residences never reach a public page. Off-market opportunities are shared privately, with your permission and only with you.</p>
      </article>
    </div>
  </div>
</section>

<section class="section section--soft" id="agents">
  <div class="container">
    <div class="section-head">
      <div class="section-head__text">
        <p class="eyebrow">The people</p>
        <h2>Advisors, not agents</h2>
        <p>Each advisor knows their city street by street. Reach them directly — there is no call centre in between.</p>
      </div>
    </div>
    <div class="agent-grid">
      <?php foreach ($agents as $agent): ?>
        <div class="agent-card" data-reveal>
          <div class="agent-card__photo">
            <img src="<?= e(img($agent['photo'])) ?>" alt="<?= e($agent['name']) ?>" loading="lazy"
                 onerror="this.src='<?= e(url('assets/img/placeholder.svg')) ?>'">
            <div class="agent-card__social">
              <a href="tel:<?= e(preg_replace('/\s+/', '', (string) $agent['phone'])) ?>" aria-label="Call <?= e($agent['name']) ?>">CALL</a>
              <a href="mailto:<?= e($agent['email']) ?>" aria-label="Email <?= e($agent['name']) ?>">MAIL</a>
            </div>
          </div>
          <h3><?= e($agent['name']) ?></h3>
          <p class="agent-card__role"><?= e($agent['designation']) ?></p>
          <p class="agent-card__meta"><?= (int) $agent['experience'] ?> years · <?= (int) $agent['deals'] ?> residences placed</p>
          <p class="agent-card__meta"><?= e(excerpt($agent['bio'], 110)) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($testimonials): ?>
  <section class="section">
    <div class="container">
      <div class="section-head section-head--center">
        <div class="section-head__text">
          <p class="eyebrow eyebrow--plain">In their words</p>
          <h2>Trusted with what matters</h2>
        </div>
      </div>
      <div class="testimonial-grid">
        <?php foreach (array_slice($testimonials, 0, 3) as $testimonial): ?>
          <figure class="testimonial" data-reveal>
            <div class="testimonial__mark"><?= icon('quote') ?></div>
            <?= star_rating((int) $testimonial['rating']) ?>
            <blockquote class="testimonial__quote" style="margin:0;">“<?= e($testimonial['quote']) ?>”</blockquote>
            <figcaption class="testimonial__foot">
              <img src="<?= e(img($testimonial['photo'])) ?>" alt="" loading="lazy"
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
<?php endif; ?>

<section style="padding-bottom: clamp(64px, 9vw, 110px);">
  <div class="container">
    <div class="cta-split" data-reveal>
      <div class="cta-split__media">
        <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1400&q=80"
             alt="Elegant modern home exterior" loading="lazy">
      </div>
      <div class="cta-split__body">
        <p class="eyebrow">Start a conversation</p>
        <h2>Tell us what home means to you.</h2>
        <p>Whether you are buying, selling or simply watching the market, a short conversation is the best place to begin.</p>
        <div class="btn-row">
          <a class="btn btn--gold" href="<?= url('contact.php') ?>">Arrange a consultation</a>
          <a class="btn btn--light" href="<?= url('properties.php') ?>">Browse residences</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
