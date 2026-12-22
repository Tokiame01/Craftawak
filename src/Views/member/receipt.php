<div class="section-head no-print">
  <div>
    <h2>Official Order Receipt</h2>
    <p>Order <?= e($order['order_number']) ?> · Placed <?= e($order['created_at']) ?></p>
  </div>
  <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
    <button type="button" class="btn btn--primary btn--sm" onclick="window.print()">Print Receipt</button>
    <?php if ($emailRecord): ?>
      <?php $emailIsSent = (($emailRecord['status'] ?? 'Logged') === 'Sent'); ?>
      <button type="button" class="btn btn--gold btn--sm" onclick="document.getElementById('email-preview-dialog').showModal()"><?= $emailIsSent ? 'View Sent Email Notification' : 'View Logged Email Notification' ?></button>
    <?php endif; ?>
    <a href="orders.php" class="btn btn--outline btn--sm">&larr; My Orders</a>
  </div>
</div>

<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;border-bottom:1px solid var(--rule);padding-bottom:1rem;margin-bottom:1.25rem;">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <svg aria-hidden="true" width="32" height="37" viewBox="0 0 34 39" fill="none" style="color:var(--rust);flex:none;">
        <g stroke="currentColor" stroke-width="2.2" stroke-linejoin="miter">
          <path d="m17 2 13.7 17.3L17 36.7 3.3 19.3 17 2Z"/>
          <path d="m17 9 8.3 10.3L17 29.8 8.7 19.3 17 9Zm0 7 2.7 3.3-2.7 3.5-2.7-3.5L17 16Z"/>
          <path d="m3 10 5 6m18 7 5 6M3 29l5-6m18-7 5-6"/>
        </g>
      </svg>
      <div>
        <h1 style="margin:0;font-size:1.75rem;letter-spacing:-0.03em;">Craftawak<span style="color:var(--rust);">.</span></h1>
        <span style="font-size:0.84rem;color:var(--muted);">Sarawak Heritage Craft Store · Kuching, Sarawak</span>
      </div>
    </div>
    <div style="text-align:right;">
      <div style="font-size:1.1rem;font-weight:700;"><?= e($order['order_number']) ?></div>
      <span class="badge <?= status_badge_class($order['status']) ?>"><?= e($order['status']) ?></span>
      <div style="font-size:0.8rem;color:var(--muted);margin-top:0.25rem;">Ref: <?= e($order['payment_reference']) ?></div>
    </div>
  </div>

  <div class="form-grid" style="margin-bottom:1.25rem;">
    <div>
      <strong style="color:var(--forest-900);">Delivered To:</strong><br>
      <?= e($order['shipping_name']) ?><br>
      <?= e($order['shipping_address']) ?><br>
      <?= e($order['shipping_postcode']) ?> <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?><br>
      Phone: <?= e($order['shipping_phone']) ?>
    </div>
    <div>
      <strong style="color:var(--forest-900);">Payment &amp; Notification:</strong><br>
      Channel: <?= e($order['payment_method']) ?><br>
      Member Email: <?= e($order['member_email']) ?><br>
      <?php if (!empty($order['coupon_code'])): ?>
        Voucher Applied: <strong><?= e($order['coupon_code']) ?></strong><br>
      <?php endif; ?>
      <?php if ($emailRecord): ?>
        Email Notification: <span class="badge badge--success"><?= e($emailRecord['status']) ?> (<?= e($emailRecord['sent_at']) ?>)</span>
      <?php endif; ?>
    </div>
  </div>

  <div class="table-wrap" style="margin-bottom:1.25rem;">
    <table>
      <thead>
        <tr>
          <th>Craft Item</th>
          <th>Unit Price</th>
          <th>Qty</th>
          <th style="text-align:right;">Line Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($order['items'] as $it): ?>
          <tr>
            <td><strong><?= e($it['product_name_snapshot']) ?></strong></td>
            <td><?= rm($it['unit_price']) ?></td>
            <td><?= (int)$it['quantity'] ?></td>
            <td style="text-align:right;font-weight:700;"><?= rm($it['line_total']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div style="max-width:340px;margin-left:auto;">
    <div class="summary-row"><span>Subtotal</span><strong><?= rm($order['subtotal']) ?></strong></div>
    <div class="summary-row"><span>Discount</span><strong style="color:var(--success);">-<?= rm($order['discount_amount']) ?></strong></div>
    <div class="summary-row"><span>Shipping Fee</span><strong><?= (float)$order['shipping_fee'] == 0 ? 'FREE' : rm($order['shipping_fee']) ?></strong></div>
    <div class="summary-row summary-row--total"><span>Grand Total</span><span><?= rm($order['total_amount']) ?></span></div>
    <div style="font-size:0.78rem;color:var(--muted);text-align:right;margin-top:0.4rem;">
      Includes 10% Craftawak platform fee (<?= rm($order['platform_commission']) ?>) · 90% goes to the Sarawak artisan.
    </div>
  </div>
</div>

<?php if ($emailRecord): ?>
  <!-- Native modal dialog with light-dismiss (dialog & light-dismiss-a-dialog guides) -->
  <dialog id="email-preview-dialog" closedby="any" aria-labelledby="email-dialog-title">
    <div class="dialog__header">
      <h2 id="email-dialog-title">Confirmation Email Notification</h2>
      <form method="dialog" style="margin:0;">
        <button type="submit" class="dialog__close" aria-label="Close email preview">
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
      </form>
    </div>
    <div class="dialog__body">
      <p style="font-size:0.84rem;color:var(--muted);margin-top:0;">
        <strong>To:</strong> <?= e($emailRecord['recipient_email']) ?><br>
        <strong>Subject:</strong> <?= e($emailRecord['subject']) ?><br>
        <strong>Status:</strong> <?= e((string)($emailRecord['status'] ?? 'Logged')) ?> &middot; <strong>Recorded At:</strong> <?= e($emailRecord['sent_at']) ?> (Saved in <code>storage/emails/</code>)
      </p>
      <div style="border:1px solid var(--border);border-radius:8px;overflow:hidden;">
        <?= $emailRecord['body_preview'] ?>
      </div>
    </div>
    <div class="dialog__footer">
      <form method="dialog" style="margin:0;">
        <button type="submit" class="btn btn--primary" autofocus>Done</button>
      </form>
    </div>
  </dialog>
<?php endif; ?>
