<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Contact';
$activeNav = 'contact';
$bodyClass = 'page-contact';

$errors = [];
$form = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['name']    = trim((string) ($_POST['name'] ?? ''));
    $form['email']   = trim((string) ($_POST['email'] ?? ''));
    $form['phone']   = trim((string) ($_POST['phone'] ?? ''));
    $form['subject'] = trim((string) ($_POST['subject'] ?? ''));
    $form['message'] = trim((string) ($_POST['message'] ?? ''));

    if (mb_strlen($form['name']) < 2) {
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($form['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $form['phone'])) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if (mb_strlen($form['message']) < 10) {
        $errors[] = 'Please tell us a little more about what you are looking for.';
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $form['name'],
            $form['email'],
            $form['phone'] !== '' ? $form['phone'] : null,
            $form['subject'] !== '' ? $form['subject'] : null,
            $form['message'],
        ]);
        flash('success', 'Thank you — your note has reached our advisory desk. We will reply within one working day.');
        redirect('contact.php');
    }

    flash('error', implode(' ', $errors));
}

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero page-hero--compact">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= url('index.php') ?>">Home</a>
      <span class="breadcrumb__sep">/</span>
      <span>Contact</span>
    </nav>
    <h1>Begin a conversation</h1>
    <p>Tell us a little about what you are looking for. One of our advisors will write back within a working day — never with a flood of listings.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="contact-layout">
      <div class="contact-info">
        <p class="eyebrow">The advisory desk</p>
        <h2>Always a person, never a portal.</h2>
        <p>Whether you are buying, selling, or simply exploring the market, we are glad to help. Private viewings are arranged by appointment, Monday to Saturday.</p>

        <div class="contact-list">
          <div class="contact-item">
            <span class="contact-item__icon"><?= icon('pin') ?></span>
            <div>
              <h3>Visit</h3>
              <p>14 Altamount Road<br>Mumbai 400026, India</p>
            </div>
          </div>
          <div class="contact-item">
            <span class="contact-item__icon"><?= icon('phone') ?></span>
            <div>
              <h3>Call</h3>
              <p><a href="tel:+919820011223">+91 98200 11223</a></p>
            </div>
          </div>
          <div class="contact-item">
            <span class="contact-item__icon"><?= icon('mail') ?></span>
            <div>
              <h3>Write</h3>
              <p><a href="mailto:hello@estatehub.com">hello@estatehub.com</a></p>
            </div>
          </div>
          <div class="contact-item">
            <span class="contact-item__icon"><?= icon('calendar') ?></span>
            <div>
              <h3>Hours</h3>
              <p>Monday – Saturday<br>10:00 – 19:00 IST</p>
            </div>
          </div>
        </div>
      </div>

      <div class="form-card">
        <h2>Send a note</h2>
        <p>Fields marked with an asterisk are required.</p>
        <form action="<?= url('contact.php') ?>" method="post" novalidate>
          <?= csrf_field() ?>
          <div class="form-grid">
            <div class="field">
              <label for="c-name">Name *</label>
              <input type="text" id="c-name" name="name" required minlength="2"
                     value="<?= e($form['name']) ?>" placeholder="Your full name">
            </div>
            <div class="field">
              <label for="c-email">Email *</label>
              <input type="email" id="c-email" name="email" required
                     value="<?= e($form['email']) ?>" placeholder="you@example.com">
            </div>
            <div class="field">
              <label for="c-phone">Phone</label>
              <input type="tel" id="c-phone" name="phone"
                     value="<?= e($form['phone']) ?>" placeholder="+91 98200 11223">
            </div>
            <div class="field">
              <label for="c-subject">Subject</label>
              <input type="text" id="c-subject" name="subject"
                     value="<?= e($form['subject']) ?>" placeholder="Buying in Mumbai…">
            </div>
            <div class="field field--full">
              <label for="c-message">Message *</label>
              <textarea id="c-message" name="message" required minlength="10"
                        placeholder="Tell us what you are looking for, your timeline and any preferences…"><?= e($form['message']) ?></textarea>
            </div>
          </div>
          <button class="btn btn--gold" type="submit"><?= icon('mail') ?> Send message</button>
          <p class="form-note">We use your details only to reply to this enquiry. They are never sold or shared.</p>
        </form>
      </div>
    </div>
  </div>
</section>

<div class="map-band">
  <iframe title="Estate Hub office location"
          src="https://www.openstreetmap.org/export/embed.html?bbox=72.8000%2C18.9600%2C72.8250%2C18.9770&amp;layer=mapnik&amp;marker=18.9685%2C72.8090"
          loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
  <div class="map-band__card">
    <h3>Estate Hub</h3>
    <p>14 Altamount Road, Mumbai 400026<br>By appointment only</p>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
