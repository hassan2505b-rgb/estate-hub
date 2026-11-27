<?php
/**
 * Shared site header
 * Expects: $pageTitle (optional), $bodyClass (optional), $activeNav (optional)
 */
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Luxury Homes & Residences';
$bodyClass = $bodyClass ?? '';
$script = basename($_SERVER['SCRIPT_NAME'] ?? '');
$activeNav = $activeNav ?? '';
$user = current_user();
$flashItems = get_flashes();
$savedCount = 0;
if ($user) {
    $stmt = db()->prepare('SELECT COUNT(*) FROM saved_properties WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $savedCount = (int) $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
<meta name="description" content="Estate Hub curates exceptional villas, penthouses and residences across India. Private viewings, discreet advisory, lasting value.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400;1,500&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<link rel="stylesheet" href="<?= asset('css/pages.css') ?>">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main">Skip to content</a>

<div class="topbar">
  <div class="container topbar__inner">
    <p class="topbar__note">Private advisory · By appointment</p>
    <div class="topbar__contact">
      <a href="tel:+919820011223"><?= icon('phone', 'icon icon--xs') ?> +91 98200 11223</a>
      <span class="topbar__dot"></span>
      <a href="mailto:hello@estatehub.com"><?= icon('mail', 'icon icon--xs') ?> hello@estatehub.com</a>
    </div>
  </div>
</div>

<header class="site-header" id="siteHeader">
  <div class="container site-header__inner">
    <a class="brand" href="<?= url('index.php') ?>" aria-label="Estate Hub home">
      <span class="brand__mark">EH</span>
      <span class="brand__text">
        <span class="brand__name">Estate Hub</span>
        <span class="brand__tag">Luxury Real Estate</span>
      </span>
    </a>

    <nav class="nav" id="primaryNav" aria-label="Primary">
      <a class="nav__link <?= $activeNav === 'home' ? 'is-active' : '' ?>" href="<?= url('index.php') ?>">Home</a>
      <a class="nav__link <?= $activeNav === 'properties' ? 'is-active' : '' ?>" href="<?= url('properties.php') ?>">Properties</a>
      <a class="nav__link <?= $activeNav === 'about' ? 'is-active' : '' ?>" href="<?= url('about.php') ?>">About</a>
      <a class="nav__link <?= $activeNav === 'contact' ? 'is-active' : '' ?>" href="<?= url('contact.php') ?>">Contact</a>

      <div class="nav__mobile-actions">
        <?php if ($user): ?>
          <a class="btn btn--outline btn--block" href="<?= url('dashboard.php') ?>">My Account<?= $savedCount ? ' (' . $savedCount . ')' : '' ?></a>
          <?php if (is_admin()): ?>
            <a class="btn btn--gold btn--block" href="<?= url('admin/index.php') ?>">Admin Panel</a>
          <?php endif; ?>
          <a class="nav__link" href="<?= url('logout.php') ?>">Sign out</a>
        <?php else: ?>
          <a class="btn btn--outline btn--block" href="<?= url('login.php') ?>">Sign in</a>
          <a class="btn btn--gold btn--block" href="<?= url('register.php') ?>">Create account</a>
        <?php endif; ?>
      </div>
    </nav>

    <div class="site-header__actions">
      <?php if ($user): ?>
        <a class="header-icon" href="<?= url('dashboard.php') ?>" title="Saved properties">
          <?= icon('heart') ?>
          <?php if ($savedCount): ?><span class="header-icon__badge"><?= $savedCount ?></span><?php endif; ?>
        </a>
        <div class="account-menu">
          <button class="account-menu__toggle" type="button" aria-expanded="false" aria-haspopup="true">
            <span class="avatar avatar--sm"><?= e(mb_substr($user['name'], 0, 1)) ?></span>
            <span class="account-menu__name"><?= e(explode(' ', $user['name'])[0]) ?></span>
          </button>
          <div class="account-menu__panel">
            <a href="<?= url('dashboard.php') ?>"><?= icon('user', 'icon icon--xs') ?> My account</a>
            <a href="<?= url('account.php') ?>"><?= icon('user', 'icon icon--xs') ?> Account settings</a>
            <?php if (is_admin()): ?>
              <a href="<?= url('admin/index.php') ?>"><?= icon('grid', 'icon icon--xs') ?> Admin panel</a>
            <?php endif; ?>
            <a href="<?= url('logout.php') ?>"><?= icon('logout', 'icon icon--xs') ?> Sign out</a>
          </div>
        </div>
      <?php else: ?>
        <a class="header-link" href="<?= url('login.php') ?>">Sign in</a>
        <a class="btn btn--gold btn--sm" href="<?= url('contact.php') ?>">Book a viewing</a>
      <?php endif; ?>
      <button class="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="primaryNav">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</header>

<?php if ($flashItems): ?>
  <div class="flash-stack" role="status" aria-live="polite">
    <?php foreach ($flashItems as $item): ?>
      <div class="flash flash--<?= e($item['type']) ?>">
        <span><?= e($item['message']) ?></span>
        <button type="button" class="flash__close" aria-label="Dismiss">&times;</button>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<main id="main">
