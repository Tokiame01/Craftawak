<?php require __DIR__ . '/_nav.php'; ?>

<form method="get" action="admin_audit.php" class="catalog-toolbar">
  <div class="filter-grid" style="grid-template-columns:1.5fr auto;">
    <div class="field" style="margin:0;">
      <label for="al-type">Filter by Admin Action Type</label>
      <select id="al-type" name="action_type" onchange="this.form.submit()">
        <option value="">All Recorded Actions</option>
        <option value="price_change" <?= $actionType === 'price_change' ? 'selected' : '' ?>>Price Changes</option>
        <option value="stock_change" <?= $actionType === 'stock_change' ? 'selected' : '' ?>>Stock Changes</option>
        <option value="order_status_change" <?= $actionType === 'order_status_change' ? 'selected' : '' ?>>Order Status Changes</option>
        <option value="product_create" <?= $actionType === 'product_create' ? 'selected' : '' ?>>Product Created</option>
        <option value="product_update" <?= $actionType === 'product_update' ? 'selected' : '' ?>>Product Updated</option>
        <option value="category_update" <?= $actionType === 'category_update' ? 'selected' : '' ?>>Category Changes</option>
        <option value="member_update" <?= $actionType === 'member_update' ? 'selected' : '' ?>>Member Status Changes</option>
      </select>
    </div>
    <a href="admin_audit.php" class="btn btn--ghost">Reset</a>
  </div>
</form>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Timestamp</th>
        <th>Admin</th>
        <th>Action</th>
        <th>Summary</th>
        <th>Old Value</th>
        <th>New Value</th>
        <th>IP</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($logs)): ?>
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:1.5rem;">No audit entries recorded yet for this filter.</td></tr>
      <?php else: ?>
        <?php foreach ($logs as $l): ?>
          <tr>
            <td style="white-space:nowrap;font-size:0.83rem;"><?= e($l['created_at']) ?></td>
            <td><?= e($l['admin_name']) ?></td>
            <td><span class="badge badge--gold"><?= e($l['action_type']) ?></span></td>
            <td><?= e($l['summary']) ?> <span style="font-size:0.76rem;color:var(--muted);">(<?= e($l['target_table']) ?> #<?= (int)$l['target_id'] ?>)</span></td>
            <td><code><?= e($l['old_value'] ?? '—') ?></code></td>
            <td><code><?= e($l['new_value'] ?? '—') ?></code></td>
            <td style="font-size:0.8rem;color:var(--muted);"><?= e($l['ip_address']) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
