<?php
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$db = db();
$adminActive = 'agents';

$editId = (int) ($_GET['edit'] ?? $_POST['id'] ?? 0);
$agent = null;
if ($editId > 0) {
    $stmt = $db->prepare('SELECT * FROM agents WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $agent = $stmt->fetch();
    if (!$agent) {
        flash('error', 'That advisor could not be found.');
        redirect('admin/agents.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $db->prepare('DELETE FROM agents WHERE id = ?')->execute([$id]);
            flash('success', 'Advisor removed.');
        }
        redirect('admin/agents.php');
    }

    $form = [
        'name'        => trim((string) ($_POST['name'] ?? '')),
        'designation' => trim((string) ($_POST['designation'] ?? 'Property Advisor')),
        'photo'       => trim((string) ($_POST['photo'] ?? '')),
        'phone'       => trim((string) ($_POST['phone'] ?? '')),
        'email'       => trim((string) ($_POST['email'] ?? '')),
        'experience'  => max(0, min(60, (int) ($_POST['experience'] ?? 0))),
        'deals'       => max(0, (int) ($_POST['deals'] ?? 0)),
        'bio'         => trim((string) ($_POST['bio'] ?? '')),
    ];

    $errors = [];
    if (mb_strlen($form['name']) < 2) {
        $errors[] = 'Enter the advisor’s name.';
    }
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($form['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $form['phone'])) {
        $errors[] = 'Enter a valid phone number.';
    }

    if (!$errors) {
        $values = [
            $form['name'], $form['designation'], $form['photo'] !== '' ? $form['photo'] : null,
            $form['phone'] !== '' ? $form['phone'] : null, $form['email'] !== '' ? $form['email'] : null,
            $form['bio'] !== '' ? $form['bio'] : null, $form['experience'], $form['deals'],
        ];
        if ($agent) {
            $values[] = (int) $agent['id'];
            $stmt = $db->prepare(
                'UPDATE agents SET name = ?, designation = ?, photo = ?, phone = ?, email = ?, bio = ?, experience = ?, deals = ? WHERE id = ?'
            );
            $stmt->execute($values);
            flash('success', 'Advisor updated.');
        } else {
            $stmt = $db->prepare(
                'INSERT INTO agents (name, designation, photo, phone, email, bio, experience, deals) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute($values);
            flash('success', 'Advisor added.');
        }
        redirect('admin/agents.php');
    }

    flash('error', implode(' ', $errors));
    $agent = array_merge($agent ?? ['id' => 0], $form);
}

$agents = $db->query(
    'SELECT a.*, (SELECT COUNT(*) FROM properties p WHERE p.agent_id = a.id) AS property_count
     FROM agents a ORDER BY a.experience DESC, a.id ASC'
)->fetchAll();

$pageTitle = 'Advisors';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<section class="section section--tight">
  <div class="container">
    <div class="admin-head">
      <div>
        <p class="eyebrow eyebrow--plain">The team</p>
        <h1>Advisors</h1>
        <p><?= count($agents) ?> advisor<?= count($agents) === 1 ? '' : 's' ?> shown on the home and about pages.</p>
      </div>
    </div>

    <div class="dash-grid">
      <div>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Advisor</th>
                <th>Contact</th>
                <th>Experience</th>
                <th>Listings</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($agents as $row): ?>
                <tr>
                  <td>
                    <div style="display:flex;gap:12px;align-items:center;">
                      <img class="thumb" style="width:46px;height:46px;border-radius:50%;" src="<?= e(img($row['photo'])) ?>" alt=""
                           onerror="this.src='<?= e(url('assets/img/placeholder.svg')) ?>'">
                      <div>
                        <strong style="font-weight:500;color:var(--green);"><?= e($row['name']) ?></strong>
                        <small><?= e($row['designation']) ?></small>
                      </div>
                    </div>
                  </td>
                  <td><?= e($row['phone'] ?: '—') ?><small><?= e($row['email'] ?: '') ?></small></td>
                  <td><?= (int) $row['experience'] ?> yrs<small><?= (int) $row['deals'] ?> placed</small></td>
                  <td><?= (int) $row['property_count'] ?></td>
                  <td>
                    <div class="table-actions">
                      <a class="btn btn--outline" href="<?= url('admin/agents.php?edit=' . (int) $row['id']) ?>">Edit</a>
                      <form action="<?= url('admin/agents.php') ?>" method="post" onsubmit="return confirm('Remove this advisor? Their listings will become unassigned.');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <button class="btn btn--outline" type="submit">Delete</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <?php $isEditingAgent = (int) ($agent['id'] ?? 0) > 0; ?>
      <aside class="form-card">
        <h2><?= $isEditingAgent ? 'Edit advisor' : 'Add an advisor' ?></h2>
        <p><?= $isEditingAgent ? 'Update the profile shown across the site.' : 'New advisors appear on the home and about pages.' ?></p>
        <form action="<?= url('admin/agents.php' . ($isEditingAgent ? '?edit=' . (int) $agent['id'] : '')) ?>" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) ($agent['id'] ?? 0) ?>">
          <div class="field">
            <label for="a-name">Name *</label>
            <input type="text" id="a-name" name="name" required minlength="2" value="<?= e($agent['name'] ?? '') ?>" placeholder="Anaya Kapoor">
          </div>
          <div class="field">
            <label for="a-designation">Designation</label>
            <input type="text" id="a-designation" name="designation" value="<?= e($agent['designation'] ?? 'Property Advisor') ?>" placeholder="Principal Advisor — Mumbai">
          </div>
          <div class="field">
            <label for="a-photo">Photo URL</label>
            <input type="url" id="a-photo" name="photo" value="<?= e($agent['photo'] ?? '') ?>" placeholder="https://…">
          </div>
          <div class="field">
            <label for="a-phone">Phone</label>
            <input type="tel" id="a-phone" name="phone" value="<?= e($agent['phone'] ?? '') ?>" placeholder="+91 98200 33445">
          </div>
          <div class="field">
            <label for="a-email">Email</label>
            <input type="email" id="a-email" name="email" value="<?= e($agent['email'] ?? '') ?>" placeholder="name@estatehub.com">
          </div>
          <div class="form-grid">
            <div class="field">
              <label for="a-experience">Years</label>
              <input type="number" id="a-experience" name="experience" min="0" max="60" value="<?= e((string) ($agent['experience'] ?? 5)) ?>">
            </div>
            <div class="field">
              <label for="a-deals">Deals</label>
              <input type="number" id="a-deals" name="deals" min="0" value="<?= e((string) ($agent['deals'] ?? 40)) ?>">
            </div>
          </div>
          <div class="field">
            <label for="a-bio">Bio</label>
            <textarea id="a-bio" name="bio" placeholder="Specialising in…"><?= e($agent['bio'] ?? '') ?></textarea>
          </div>
          <button class="btn btn--gold btn--block" type="submit"><?= $isEditingAgent ? 'Save advisor' : 'Add advisor' ?></button>
          <?php if ($isEditingAgent): ?>
            <a class="btn btn--outline btn--block" href="<?= url('admin/agents.php') ?>" style="margin-top:8px;">Cancel edit</a>
          <?php endif; ?>
        </form>
      </aside>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
