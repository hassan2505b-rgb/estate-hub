<?php
require_once __DIR__ . '/includes/functions.php';

require_login();
$user = current_user();
$db = db();

$form = ['name' => $user['name'], 'phone' => (string) ($user['phone'] ?? '')];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'profile') {
        $form['name'] = trim((string) ($_POST['name'] ?? ''));
        $form['phone'] = trim((string) ($_POST['phone'] ?? ''));

        $errors = [];
        if (mb_strlen($form['name']) < 2) {
            $errors[] = 'Please enter your full name.';
        }
        if ($form['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $form['phone'])) {
            $errors[] = 'Please enter a valid phone number.';
        }

        if (!$errors) {
            $stmt = $db->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
            $stmt->execute([$form['name'], $form['phone'] !== '' ? $form['phone'] : null, $user['id']]);
            flash('success', 'Your details have been updated.');
            redirect('account.php');
        }
        flash('error', implode(' ', $errors));
    } elseif ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $errors = [];
        if (!password_verify($current, $user['password'])) {
            $errors[] = 'Your current password is not correct.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Your new password must be at least 8 characters.';
        }
        if ($password !== $confirm) {
            $errors[] = 'The two new passwords do not match.';
        }

        if (!$errors) {
            $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('success', 'Your password has been changed.');
            redirect('account.php');
        }
        flash('error', implode(' ', $errors));
    }
}

$pageTitle = 'Account Settings';
$bodyClass = 'page-account';
require __DIR__ . '/includes/header.php';
?>

<section class="dash-hero">
  <div class="container">
    <div class="dash-hero__inner">
      <div>
        <p class="eyebrow eyebrow--light">Your account</p>
        <h1>Account settings</h1>
        <p>Keep your details current and your password secure.</p>
      </div>
      <div class="dash-hero__actions">
        <a class="btn btn--light" href="<?= url('dashboard.php') ?>">Back to my account</a>
      </div>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <div class="dash-grid">
      <div>
        <div class="form-card" style="margin-bottom:24px;">
          <h2>Your details</h2>
          <p>These are used by your advisor when they reply to an enquiry.</p>
          <form action="<?= url('account.php') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <div class="form-grid">
              <div class="field">
                <label for="ac-name">Full name *</label>
                <input type="text" id="ac-name" name="name" required minlength="2"
                       value="<?= e($form['name']) ?>" autocomplete="name">
              </div>
              <div class="field">
                <label for="ac-phone">Phone</label>
                <input type="tel" id="ac-phone" name="phone"
                       value="<?= e($form['phone']) ?>" placeholder="+91 98200 11223" autocomplete="tel">
              </div>
              <div class="field field--full">
                <label for="ac-email">Email</label>
                <input type="email" id="ac-email" value="<?= e($user['email']) ?>" disabled>
                <span class="field__hint">To change your email, please contact the advisory desk.</span>
              </div>
            </div>
            <button class="btn btn--gold" type="submit">Save details</button>
          </form>
        </div>

        <div class="form-card">
          <h2>Change password</h2>
          <p>Use at least eight characters. You will stay signed in on this device.</p>
          <form action="<?= url('account.php') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <div class="field">
              <label for="ac-current">Current password</label>
              <input type="password" id="ac-current" name="current_password" required autocomplete="current-password">
            </div>
            <div class="form-grid">
              <div class="field">
                <label for="ac-password">New password</label>
                <input type="password" id="ac-password" name="password" required minlength="8" autocomplete="new-password">
              </div>
              <div class="field">
                <label for="ac-confirm">Confirm new password</label>
                <input type="password" id="ac-confirm" name="password_confirmation" required minlength="8" autocomplete="new-password">
              </div>
            </div>
            <button class="btn btn--dark" type="submit">Update password</button>
          </form>
        </div>
      </div>

      <aside class="dash-aside">
        <h2>At a glance</h2>
        <p>Your account summary.</p>
        <dl class="profile-list">
          <div class="profile-row"><dt>Name</dt><dd><?= e($user['name']) ?></dd></div>
          <div class="profile-row"><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
          <div class="profile-row"><dt>Account</dt><dd><?= e(ucfirst($user['role'])) ?></dd></div>
          <div class="profile-row"><dt>Member since</dt><dd><?= e(nice_date($user['created_at'])) ?></dd></div>
        </dl>
        <a class="btn btn--outline btn--block" href="<?= url('dashboard.php') ?>">My shortlist</a>
        <a class="btn btn--outline btn--block" href="<?= url('contact.php') ?>" style="margin-top:8px;">Contact the desk</a>
        <?php if (is_admin()): ?>
          <a class="btn btn--dark btn--block" href="<?= url('admin/index.php') ?>" style="margin-top:8px;">Open admin panel</a>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
