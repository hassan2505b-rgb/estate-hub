<?php
/**
 * Admin navigation bar.
 * Expects: $adminActive (dashboard|properties|inquiries|messages|users|agents)
 */
$adminActive = $adminActive ?? '';
$adminLinks = [
    'dashboard'  => ['label' => 'Dashboard', 'href' => 'admin/index.php'],
    'properties' => ['label' => 'Properties', 'href' => 'admin/properties.php'],
    'inquiries'  => ['label' => 'Inquiries', 'href' => 'admin/inquiries.php'],
    'messages'   => ['label' => 'Messages', 'href' => 'admin/messages.php'],
    'users'      => ['label' => 'Users', 'href' => 'admin/users.php'],
    'agents'     => ['label' => 'Advisors', 'href' => 'admin/agents.php'],
];
?>
<div class="admin-bar">
  <div class="container admin-bar__inner">
    <span class="admin-bar__title"><?= icon('shield') ?> Admin panel</span>
    <nav class="admin-nav" aria-label="Admin">
      <?php foreach ($adminLinks as $key => $link): ?>
        <a class="<?= $adminActive === $key ? 'is-active' : '' ?>" href="<?= url($link['href']) ?>"><?= e($link['label']) ?></a>
      <?php endforeach; ?>
      <a href="<?= url('index.php') ?>">View site</a>
    </nav>
  </div>
</div>
