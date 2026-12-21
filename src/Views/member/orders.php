<div class="section-head">
  <div>
    <h2>My Order History</h2>
    <p>Track live order statuses updated by Craftawak operations and view printable receipts.</p>
  </div>
  <a href="catalog.php" class="btn btn--primary btn--sm">Shop More Crafts</a>
</div>

<?php if (empty($orders)): ?>
  <div class="card" style="text-align:center;padding:2.5rem;">
    <h3>You have not placed any orders yet</h3>
    <p style="color:var(--muted);">Remember to apply <strong>WELCOME10</strong> at checkout for RM 10 off your first craft order RM 80+.</p>
    <a href="catalog.php" class="btn btn--accent">Explore Sarawak Crafts</a>
  </div>
<?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Order No.</th>
          <th>Date</th>
          <th>Items</th>
          <th>Payment</th>
          <th>Total</th>
          <th>Status</th>
          <th>Receipt</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><strong><?= e($o['order_number']) ?></strong></td>
            <td><?= e($o['created_at']) ?></td>
            <td><?= (int)$o['item_count'] ?> item(s)</td>
            <td><?= e($o['payment_method']) ?></td>
            <td><strong><?= rm($o['total_amount']) ?></strong></td>
            <td><span class="badge <?= status_badge_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
            <td><a href="receipt.php?id=<?= (int)$o['id'] ?>" class="btn btn--outline btn--sm">View Receipt</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
