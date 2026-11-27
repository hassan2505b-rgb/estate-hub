<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Terms';
$bodyClass = 'page-legal';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero page-hero--compact">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= url('index.php') ?>">Home</a>
      <span class="breadcrumb__sep">/</span>
      <span>Terms</span>
    </nav>
    <h1>Terms of use</h1>
    <p>The basis on which we publish this collection and speak with you about it.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="story-body" style="max-width:780px;">
      <p class="eyebrow">Last updated <?= date('F Y') ?></p>

      <h2>Using this site</h2>
      <p>This website presents a curated collection of residences and allows you to save them, enquire about them and contact our advisory desk. You agree to use it lawfully and not to interfere with its operation, security or availability.</p>

      <h2>Listings and pricing</h2>
      <p>We take care to describe every residence accurately, but details such as dimensions, amenities, availability and price can change and are confirmed only in writing by an advisor. Images are indicative. Nothing on this site constitutes a legal offer or a contract.</p>

      <h2>Enquiries</h2>
      <p>When you submit an enquiry you confirm that the details you provide are accurate and that you are authorised to share them. We aim to reply within one working day, but response times are not guaranteed.</p>

      <h2>Accounts</h2>
      <p>You are responsible for keeping your password confidential and for activity under your account. Tell us promptly if you believe your account has been misused. We may suspend accounts that breach these terms.</p>

      <h2>Intellectual property</h2>
      <p>The text, photography, layout and mark of Estate Hub belong to us or our licensors and may not be reproduced commercially without written permission.</p>

      <h2>Liability</h2>
      <p>To the extent permitted by law, Estate Hub is not liable for indirect or consequential loss arising from use of this site. Nothing here limits liability that cannot lawfully be limited.</p>

      <h2>Governing law</h2>
      <p>These terms are governed by the laws of India, and the courts of Mumbai have exclusive jurisdiction over any dispute arising from them.</p>

      <h2>Contact</h2>
      <p>Questions about these terms? Write to <a href="mailto:hello@estatehub.com">hello@estatehub.com</a>.</p>

      <div class="btn-row" style="margin-top:28px;">
        <a class="btn btn--outline" href="<?= url('privacy.php') ?>">Read our privacy policy</a>
        <a class="btn btn--gold" href="<?= url('contact.php') ?>">Contact us</a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
