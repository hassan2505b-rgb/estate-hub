<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Privacy';
$bodyClass = 'page-legal';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero page-hero--compact">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= url('index.php') ?>">Home</a>
      <span class="breadcrumb__sep">/</span>
      <span>Privacy</span>
    </nav>
    <h1>Privacy policy</h1>
    <p>How Estate Hub collects, uses and protects the information you share with us.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="story-body" style="max-width:780px;">
      <p class="eyebrow">Last updated <?= date('F Y') ?></p>

      <h2>What we collect</h2>
      <p>When you create an account, save a residence, submit an enquiry or write to our advisory desk, we collect the details you provide: your name, email address, phone number and the content of your message. We also keep a record of the residences you save and the enquiries you send.</p>

      <h2>How we use it</h2>
      <p>Your details are used only to respond to your enquiry, arrange viewings, keep your shortlist available to you, and share residences that match what you have asked for. We do not send marketing messages without your consent, and you can ask us to stop at any time.</p>

      <h2>Sharing</h2>
      <p>We never sell your information. Your details are shared only with the advisor handling your enquiry, and with service providers who help us operate this website under confidentiality obligations. We may disclose information where required by law.</p>

      <h2>Cookies and sessions</h2>
      <p>This site uses a single session cookie to keep you signed in and to protect forms against cross-site request forgery. We do not use advertising or third-party tracking cookies.</p>

      <h2>Retention and security</h2>
      <p>Enquiries and account records are kept for as long as needed to serve you, or as required by law. Passwords are stored as one-way hashes, and access to client records is limited to authorised staff.</p>

      <h2>Your rights</h2>
      <p>You may request a copy of your information, ask us to correct it, or ask us to delete your account and associated records. Write to <a href="mailto:hello@estatehub.com">hello@estatehub.com</a> and we will respond within a reasonable period.</p>

      <h2>Contact</h2>
      <p>Estate Hub, 14 Altamount Road, Mumbai 400026, India.<br>
      <a href="mailto:hello@estatehub.com">hello@estatehub.com</a> · <a href="tel:+919820011223">+91 98200 11223</a></p>

      <div class="btn-row" style="margin-top:28px;">
        <a class="btn btn--outline" href="<?= url('terms.php') ?>">Read our terms</a>
        <a class="btn btn--gold" href="<?= url('contact.php') ?>">Contact us</a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
