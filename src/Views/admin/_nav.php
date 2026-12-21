<?php
$cur = basename($_SERVER['PHP_SELF'] ?? 'admin.php');
$headings = [
    'admin.php'          => 'Sales overview',
    'admin_products.php' => 'Product catalogue',
    'admin_orders.php'   => 'Orders & transactions',
    'admin_members.php'  => 'Member directory',
    'admin_audit.php'    => 'Activity log',
];
$adminHeading = $headings[$cur] ?? 'Store administration';
?>
<div class="section-head" style="margin-bottom:6px;">
  <div>
    <p class="admin-kicker">Store administration</p>
    <h1><?= e($adminHeading) ?></h1>
    <p>Signed in as Administrator · All price, stock, order-status, and catalog edits are logged in the Audit Trail.</p>
  </div>
  <span class="badge badge--gold">DB Mode: <?= e(strtoupper(DB_MODE)) ?></span>
</div>

<nav class="admin-tabs" aria-label="Admin sections">
  <a href="admin.php" class="<?= $cur === 'admin.php' ? 'active' : '' ?>" <?= $cur === 'admin.php' ? 'aria-current="page"' : '' ?>>Overview</a>
  <a href="admin_products.php" class="<?= $cur === 'admin_products.php' ? 'active' : '' ?>" <?= $cur === 'admin_products.php' ? 'aria-current="page"' : '' ?>>Catalogue</a>
  <a href="admin_orders.php" class="<?= $cur === 'admin_orders.php' ? 'active' : '' ?>" <?= $cur === 'admin_orders.php' ? 'aria-current="page"' : '' ?>>Orders &amp; transactions</a>
  <a href="admin_members.php" class="<?= $cur === 'admin_members.php' ? 'active' : '' ?>" <?= $cur === 'admin_members.php' ? 'aria-current="page"' : '' ?>>Members</a>
  <a href="admin_audit.php" class="<?= $cur === 'admin_audit.php' ? 'active' : '' ?>" <?= $cur === 'admin_audit.php' ? 'aria-current="page"' : '' ?>>Audit log</a>
</nav>
