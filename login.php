<?php
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$pageTitle = 'Sign In';
$bodyClass = 'page-auth';
$redirect = safe_path($_POST['redirect'] ?? $_GET['redirect'] ?? '');
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        flash('error', 'Please enter your email and password.');
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $account = $stmt->fetch();

        if ($account && password_verify($password, $account['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $account['id'];
            flash('success', 'Welcome back, ' . explode(' ', $account['name'])[0] . '.');
            redirect($redirect !== '' ? $redirect : 'dashboard.php');
        }

        flash('error', 'Those details do not match our records. Please try again.');
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="auth-layout">
  <div class="auth-media">
    <img src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1200&q=80"
         alt="A quiet, considered interior" loading="lazy">
    <div class="auth-media__content">
      <h2>Your shortlist, kept quietly.</h2>
      <p>Sign in to save residences, revisit your enquiries and pick up the conversation with your advisor.</p>
    </div>
  </div>

  <div class="auth-panel">
    <div class="auth-form">
      <p class="eyebrow">Client access</p>
      <h1>Welcome back</h1>
      <p class="auth-form__sub">Sign in to view your saved residences and enquiry history.</p>

      <form action="<?= url('login.php') ?>" method="post">
        <?= csrf_field() ?>
        <?php if ($redirect !== ''): ?>
          <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
        <?php endif; ?>

        <div class="field">
          <label for="l-email">Email</label>
          <input type="email" id="l-email" name="email" required autocomplete="email"
                 value="<?= e($email) ?>" placeholder="you@example.com">
        </div>
        <div class="field">
          <label for="l-password">Password</label>
          <input type="password" id="l-password" name="password" required autocomplete="current-password"
                 placeholder="Your password">
        </div>

        <button class="btn btn--gold btn--block" type="submit">Sign in <?= icon('arrow') ?></button>
      </form>

      <p class="auth-alt">New to Estate Hub? <a href="<?= url('register.php') ?>">Create an account</a></p>
      <div class="demo-note">
        <strong>Demo accounts</strong><br>
        Client: demo@estatehub.com / demo1234<br>
        Admin: admin@estatehub.com / admin123
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
