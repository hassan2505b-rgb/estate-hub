<?php
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$pageTitle = 'Create Account';
$bodyClass = 'page-auth';
$form = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['name']  = trim((string) ($_POST['name'] ?? ''));
    $form['email'] = trim((string) ($_POST['email'] ?? ''));
    $form['phone'] = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirmation'] ?? '');

    $errors = [];
    if (mb_strlen($form['name']) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($form['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $form['phone'])) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Your password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        $exists = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $exists->execute([$form['email']]);
        if ($exists->fetchColumn()) {
            $errors[] = 'An account with that email already exists. Try signing in instead.';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, \'user\')'
        );
        $stmt->execute([
            $form['name'],
            $form['email'],
            $form['phone'] !== '' ? $form['phone'] : null,
            password_hash($password, PASSWORD_DEFAULT),
        ]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) db()->lastInsertId();
        flash('success', 'Your account is ready. Start saving the residences that speak to you.');
        redirect('dashboard.php');
    }

    flash('error', implode(' ', $errors));
}

require __DIR__ . '/includes/header.php';
?>

<div class="auth-layout">
  <div class="auth-media">
    <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=80"
         alt="An elegant modern home" loading="lazy">
    <div class="auth-media__content">
      <h2>A shortlist worth keeping.</h2>
      <p>Save the homes you love, compare them quietly, and let your advisor know when you are ready to view.</p>
    </div>
  </div>

  <div class="auth-panel">
    <div class="auth-form">
      <p class="eyebrow">Join Estate Hub</p>
      <h1>Create your account</h1>
      <p class="auth-form__sub">It takes a minute. We will never send you listings you did not ask for.</p>

      <form action="<?= url('register.php') ?>" method="post">
        <?= csrf_field() ?>

        <div class="field">
          <label for="r-name">Full name</label>
          <input type="text" id="r-name" name="name" required minlength="2" autocomplete="name"
                 value="<?= e($form['name']) ?>" placeholder="Your full name">
        </div>
        <div class="field">
          <label for="r-email">Email</label>
          <input type="email" id="r-email" name="email" required autocomplete="email"
                 value="<?= e($form['email']) ?>" placeholder="you@example.com">
        </div>
        <div class="field">
          <label for="r-phone">Phone <span class="field__hint">(optional)</span></label>
          <input type="tel" id="r-phone" name="phone" autocomplete="tel"
                 value="<?= e($form['phone']) ?>" placeholder="+91 98200 11223">
        </div>
        <div class="field">
          <label for="r-password">Password</label>
          <input type="password" id="r-password" name="password" required minlength="8"
                 autocomplete="new-password" placeholder="At least 8 characters">
        </div>
        <div class="field">
          <label for="r-confirm">Confirm password</label>
          <input type="password" id="r-confirm" name="password_confirmation" required minlength="8"
                 autocomplete="new-password" placeholder="Repeat your password">
        </div>

        <button class="btn btn--gold btn--block" type="submit">Create account <?= icon('arrow') ?></button>
      </form>

      <p class="auth-alt">Already have an account? <a href="<?= url('login.php') ?>">Sign in</a></p>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
