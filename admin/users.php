<?php
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$db = db();
$adminActive = 'users';
$me = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';

        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors[] = 'Enter a name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if (!$errors) {
            $exists = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $exists->execute([$email]);
            if ($exists->fetchColumn()) {
                $errors[] = 'That email is already registered.';
            }
        }
        if (!$errors) {
            $stmt = $db->prepare('INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$name, $email, $phone !== '' ? $phone : null, password_hash($password, PASSWORD_DEFAULT), $role]);
            flash('success', 'Account created for ' . $name . '.');
        } else {
            flash('error', implode(' ', $errors));
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0 && $id !== (int) $me['id']) {
            if ($action === 'toggle-role') {
                $db->prepare("UPDATE users SET role = IF(role = 'admin', 'user', 'admin') WHERE id = ?")->execute([$id]);
                flash('success', 'User role updated.');
            } elseif ($action === 'delete') {
                $db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
                flash('success', 'User account deleted.');
            }
        } else {
            flash('error', 'You cannot change your own account here.');
        }
    }
    redirect('admin/users.php');
}

$users = $db->query(
    'SELECT u.*,
        (SELECT COUNT(*) FROM saved_properties s WHERE s.user_id = u.id) AS saved_count,
        (SELECT COUNT(*) FROM inquiries i WHERE i.email = u.email) AS inquiry_count
     FROM users u ORDER BY u.created_at DESC, u.id DESC'
)->fetchAll();

$pageTitle = 'Users';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<section class="section section--tight">
  <div class="container">
    <div class="admin-head">
      <div>
        <p class="eyebrow eyebrow--plain">Accounts</p>
        <h1>Users</h1>
        <p><?= count($users) ?> registered account<?= count($users) === 1 ? '' : 's' ?>.</p>
      </div>
    </div>

    <div class="dash-grid">
      <div>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>User</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Activity</th>
                <th>Joined</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $user): ?>
                <tr>
                  <td>
                    <strong style="font-weight:500;color:var(--green);"><?= e($user['name']) ?></strong>
                    <small><?= e($user['email']) ?></small>
                  </td>
                  <td><?= e($user['phone'] ?: '—') ?></td>
                  <td><span class="status-pill <?= $user['role'] === 'admin' ? 'status-pill--new' : '' ?>"><?= e(ucfirst($user['role'])) ?></span></td>
                  <td><?= (int) $user['saved_count'] ?> saved<small><?= (int) $user['inquiry_count'] ?> inquiries</small></td>
                  <td><?= e(nice_date($user['created_at'])) ?></td>
                  <td>
                    <?php if ((int) $user['id'] === (int) $me['id']): ?>
                      <span class="admin-note">You</span>
                    <?php else: ?>
                      <div class="table-actions">
                        <form action="<?= url('admin/users.php') ?>" method="post">
                          <?= csrf_field() ?>
                          <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                          <input type="hidden" name="action" value="toggle-role">
                          <button class="btn btn--outline" type="submit"><?= $user['role'] === 'admin' ? 'Make user' : 'Make admin' ?></button>
                        </form>
                        <form action="<?= url('admin/users.php') ?>" method="post" onsubmit="return confirm('Delete this user account?');">
                          <?= csrf_field() ?>
                          <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                          <input type="hidden" name="action" value="delete">
                          <button class="btn btn--outline" type="submit">Delete</button>
                        </form>
                      </div>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <aside class="form-card">
        <h2>Add an account</h2>
        <p>Create a client or admin login manually.</p>
        <form action="<?= url('admin/users.php') ?>" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create">
          <div class="field">
            <label for="u-name">Full name</label>
            <input type="text" id="u-name" name="name" required minlength="2" placeholder="Full name">
          </div>
          <div class="field">
            <label for="u-email">Email</label>
            <input type="email" id="u-email" name="email" required placeholder="name@example.com">
          </div>
          <div class="field">
            <label for="u-phone">Phone</label>
            <input type="tel" id="u-phone" name="phone" placeholder="+91 98200 11223">
          </div>
          <div class="field">
            <label for="u-password">Password</label>
            <input type="password" id="u-password" name="password" required minlength="8" placeholder="At least 8 characters">
          </div>
          <div class="field">
            <label for="u-role">Role</label>
            <select id="u-role" name="role">
              <option value="user">User</option>
              <option value="admin">Administrator</option>
            </select>
          </div>
          <button class="btn btn--gold btn--block" type="submit"><?= icon('plus') ?> Create account</button>
        </form>
      </aside>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
