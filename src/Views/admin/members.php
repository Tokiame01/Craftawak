<?php use App\Core\Security; require __DIR__ . '/_nav.php'; ?>

<form method="get" action="admin_members.php" class="catalog-toolbar">
  <div class="filter-grid">
    <div class="field" style="margin:0;">
      <label for="m-q">Search Member</label>
      <input type="search" id="m-q" name="q" value="<?= e($filters['q']) ?>" placeholder="Name, email, or city">
    </div>
    <div class="field" style="margin:0;">
      <label for="m-st">State</label>
      <select id="m-st" name="state">
        <option value="">All Malaysian States</option>
        <?php foreach (MALAYSIAN_STATES as $st): ?>
          <option value="<?= e($st) ?>" <?= $filters['state'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field" style="margin:0;">
      <label for="m-status">Account Status</label>
      <select id="m-status" name="status">
        <option value="">All</option>
        <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="suspended" <?= $filters['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
      </select>
    </div>
    <div style="display:flex;gap:0.4rem;">
      <button type="submit" class="btn btn--primary">Filter</button>
      <a href="admin_members.php" class="btn btn--ghost">Reset</a>
    </div>
  </div>
</form>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Full Name</th>
        <th>Email &amp; Mobile</th>
        <th>Location</th>
        <th>Orders</th>
        <th>Total Spent</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($members)): ?>
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:1.5rem;">No members matched your filter.</td></tr>
      <?php else: ?>
        <?php foreach ($members as $m): ?>
          <tr>
            <td><strong><?= e($m['full_name']) ?></strong><div style="font-size:0.75rem;color:var(--muted);">Joined <?= e(substr((string)$m['created_at'], 0, 10)) ?></div></td>
            <td><?= e($m['email']) ?><div style="font-size:0.78rem;color:var(--muted);"><?= e($m['contact_number']) ?></div></td>
            <td><?= e($m['city']) ?>, <?= e($m['state']) ?></td>
            <td><?= (int)$m['order_count'] ?></td>
            <td><strong><?= rm($m['total_spent']) ?></strong></td>
            <td><span class="badge <?= status_badge_class($m['status']) ?>"><?= e(ucfirst($m['status'])) ?></span></td>
            <td>
              <form method="post" action="admin_members.php?<?= e(http_build_query($filters)) ?>" style="margin:0;">
                <?= Security::csrfField() ?>
                <input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>">
                <?php if ($m['status'] === 'active'): ?>
                  <input type="hidden" name="status" value="suspended">
                  <button type="submit" class="btn btn--ghost btn--sm">Suspend</button>
                <?php else: ?>
                  <input type="hidden" name="status" value="active">
                  <button type="submit" class="btn btn--primary btn--sm">Reactivate</button>
                <?php endif; ?>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
