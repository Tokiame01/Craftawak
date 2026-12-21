<?php use App\Core\Security; require __DIR__ . '/_nav.php'; ?>

<form method="get" action="admin_orders.php" class="catalog-toolbar">
  <div class="filter-grid">
    <div class="field" style="margin:0;">
      <label for="o-q">Search Order / Member</label>
      <input type="search" id="o-q" name="q" value="<?= e($filters['q']) ?>" placeholder="CRW-... or member name/email">
    </div>
    <div class="field" style="margin:0;">
      <label for="o-st">Status</label>
      <select id="o-st" name="status">
        <option value="">All Statuses</option>
        <?php foreach (ORDER_STATUSES as $st): ?>
          <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field" style="margin:0;">
      <label for="o-df">From</label>
      <input type="date" id="o-df" name="date_from" value="<?= e($filters['date_from']) ?>">
    </div>
    <div class="field" style="margin:0;">
      <label for="o-dt">To</label>
      <input type="date" id="o-dt" name="date_to" value="<?= e($filters['date_to']) ?>">
    </div>
    <div style="display:flex;gap:0.4rem;">
      <button type="submit" class="btn btn--primary">Filter</button>
      <a href="admin_orders.php" class="btn btn--ghost">Reset</a>
    </div>
  </div>
</form>

<div class="alert alert--info" style="margin-bottom:1.1rem;font-size:0.84rem;">
  <strong>Order Workflow State Machine:</strong>
  <code>Pending Payment</code> &rarr; <code>Confirmed</code> &rarr; <code>Processing</code> &rarr; <code>Completed</code> (plus <code>Cancelled</code> / <code>Failed</code>).
  The server rejects invalid changes. Cancelling an active order or failing a pending payment restores stock.
</div>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Order No.</th>
        <th>Member</th>
        <th>Date</th>
        <th>Total / Comm.</th>
        <th>Order / Payment</th>
        <th>Update Status</th>
        <th>Receipt</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($orders)): ?>
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:1.5rem;">No orders match your filter.</td></tr>
      <?php else: ?>
        <?php foreach ($orders as $o): ?>
          <?php $allowed = ALLOWED_ORDER_TRANSITIONS[$o['status']] ?? []; ?>
          <tr>
            <td><strong><?= e($o['order_number']) ?></strong><div style="font-size:0.75rem;color:var(--muted);"><?= (int)$o['item_count'] ?> item(s)</div></td>
            <td><?= e($o['member_name']) ?><div style="font-size:0.76rem;color:var(--muted);"><?= e($o['member_email']) ?></div></td>
            <td style="white-space:nowrap;font-size:0.84rem;"><?= e($o['created_at']) ?></td>
            <td>
              <strong><?= rm($o['total_amount']) ?></strong>
              <div style="font-size:0.75rem;color:var(--muted);">10% fee: <?= rm($o['platform_commission']) ?></div>
            </td>
            <td>
              <span class="badge <?= status_badge_class($o['status']) ?>"><?= e($o['status']) ?></span>
              <div>Payment: <?= e($o['payment_status'] ?? 'No matching record') ?></div>
              <?php if ($o['status'] === 'Cancelled' && $o['payment_status'] === 'Paid'): ?>
                <small>Check whether a refund is needed.</small>
              <?php elseif (in_array($o['status'], ['Cancelled', 'Failed'], true) && $o['payment_status'] === 'Pending'): ?>
                <small>Order closed. Review the pending payment record.</small>
              <?php endif; ?>
            </td>
            <td>
              <?php if (empty($allowed)): ?>
                <span style="font-size:0.8rem;color:var(--muted);">Terminal state</span>
              <?php else: ?>
                <form method="post" action="admin_orders.php?<?= e(http_build_query($filters)) ?>" style="display:flex;gap:0.4rem;align-items:center;margin:0;">
                  <?= Security::csrfField() ?>
                  <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                  <select name="new_status" style="width:auto;min-width:140px;padding:0.35rem 0.5rem;font-size:0.82rem;" aria-label="Next status for <?= e($o['order_number']) ?>">
                    <?php foreach ($allowed as $nextSt): ?>
                      <option value="<?= e($nextSt) ?>"><?= e($nextSt) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn--primary btn--sm">Apply</button>
                </form>
              <?php endif; ?>
            </td>
            <td><a href="receipt.php?id=<?= (int)$o['id'] ?>" class="btn btn--outline btn--sm">Receipt</a></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
