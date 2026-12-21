<?php use App\Core\Security; ?>
<div class="section-head">
  <div>
    <h2>Secure Checkout &amp; Dummy Payment</h2>
    <p>Stock is re-verified and deducted atomically in a single server transaction to prevent overselling.</p>
  </div>
  <a href="cart.php" class="btn btn--outline btn--sm">&larr; Edit Cart</a>
</div>

<?php if (!empty($errors['checkout'])): ?>
  <div class="alert alert--error" style="margin-bottom:1.25rem;">
    <strong>Checkout notice</strong> <?= e($errors['checkout']) ?>
  </div>
<?php endif; ?>

<form method="post" action="checkout.php" class="split-layout">
  <?= Security::csrfField() ?>

  <div class="card">
    <h3>1. Delivery Address</h3>
    <div class="form-grid">
      <div class="field field--full">
        <label for="shipping_name">Recipient Full Name</label>
        <input type="text" id="shipping_name" name="shipping_name" value="<?= e($form['shipping_name']) ?>" required minlength="3" maxlength="100" pattern="[\p{L}\s'\-.@\/]{3,100}" autocomplete="name" data-error="sh-name-err" <?= isset($errors['shipping_name']) ? 'aria-invalid="true"' : '' ?>>
        <div id="sh-name-err" class="error-msg <?= isset($errors['shipping_name']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['shipping_name'] ?? 'Enter recipient full name (3–100 characters).') ?></div>
      </div>

      <div class="field field--full">
        <label for="shipping_phone">Contact Number (Malaysian Mobile)</label>
        <span id="sh-phone-hint" class="hint">01 followed by 8–9 digits or +601...</span>
        <input type="tel" id="shipping_phone" name="shipping_phone" value="<?= e($form['shipping_phone']) ?>" required pattern="(?:\+60|0)1[0-9]{8,9}" autocomplete="tel" aria-describedby="sh-phone-hint" data-error="sh-phone-err" <?= isset($errors['shipping_phone']) ? 'aria-invalid="true"' : '' ?>>
        <div id="sh-phone-err" class="error-msg <?= isset($errors['shipping_phone']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['shipping_phone'] ?? 'Enter a valid Malaysian mobile number.') ?></div>
      </div>

      <div class="field field--full">
        <label for="shipping_address">Street Address</label>
        <span id="sh-addr-hint" class="hint">10–200 characters</span>
        <textarea id="shipping_address" name="shipping_address" rows="2" required minlength="10" maxlength="200" autocomplete="street-address" aria-describedby="sh-addr-hint" data-error="sh-addr-err" <?= isset($errors['shipping_address']) ? 'aria-invalid="true"' : '' ?>><?= e($form['shipping_address']) ?></textarea>
        <div id="sh-addr-err" class="error-msg <?= isset($errors['shipping_address']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['shipping_address'] ?? 'Address must be 10–200 characters.') ?></div>
      </div>

      <div class="field">
        <label for="shipping_postcode">Postcode</label>
        <input type="text" id="shipping_postcode" name="shipping_postcode" value="<?= e($form['shipping_postcode']) ?>" required pattern="\d{5}" maxlength="5" inputmode="numeric" autocomplete="postal-code" data-error="sh-pc-err" <?= isset($errors['shipping_postcode']) ? 'aria-invalid="true"' : '' ?>>
        <div id="sh-pc-err" class="error-msg <?= isset($errors['shipping_postcode']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['shipping_postcode'] ?? 'Must be 5 digits.') ?></div>
      </div>

      <div class="field">
        <label for="shipping_city">City</label>
        <input type="text" id="shipping_city" name="shipping_city" value="<?= e($form['shipping_city']) ?>" required minlength="2" maxlength="80" autocomplete="address-level2" data-error="sh-city-err" <?= isset($errors['shipping_city']) ? 'aria-invalid="true"' : '' ?>>
        <div id="sh-city-err" class="error-msg <?= isset($errors['shipping_city']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['shipping_city'] ?? 'Enter city name.') ?></div>
      </div>

      <div class="field field--full">
        <label for="shipping_state">State / Federal Territory</label>
        <span class="hint">Shipping tier: Sarawak RM 8 · Sabah/Labuan RM 14 · Peninsular RM 18 · Free on orders RM 250+</span>
        <select id="shipping_state" name="shipping_state" required autocomplete="address-level1">
          <?php foreach (MALAYSIAN_STATES as $st): ?>
            <option value="<?= e($st) ?>" <?= $form['shipping_state'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0;">

    <h3>2. Dummy Payment Gateway &amp; Voucher</h3>
    <div class="field">
      <label for="payment_method">Payment Channel (Simulated Malaysian Gateway)</label>
      <select id="payment_method" name="payment_method" required>
        <?php foreach (PAYMENT_METHODS as $key => $desc): ?>
          <option value="<?= e($key) ?>" <?= $form['payment_method'] === $key ? 'selected' : '' ?>><?= e($desc) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-grid">
      <div class="field">
        <label for="coupon_code">Promo Voucher (Optional)</label>
        <span class="hint"><?= $priorOrders === 0 ? 'Eligible! Enter WELCOME10 for RM 10 off orders RM 80+.' : 'First-order voucher WELCOME10 already used.' ?></span>
        <input type="text" id="coupon_code" name="coupon_code" value="<?= e($form['coupon_code']) ?>" placeholder="e.g. WELCOME10" maxlength="30">
      </div>

      <div class="field">
        <label for="payment_outcome">Dummy Gateway Simulation</label>
        <span class="hint">For assessment testing of Confirmed, Pending, or Rollback</span>
        <select id="payment_outcome" name="payment_outcome">
          <option value="success" <?= $form['payment_outcome'] === 'success' ? 'selected' : '' ?>>Instant Payment Success (Confirmed)</option>
          <option value="pending" <?= $form['payment_outcome'] === 'pending' ? 'selected' : '' ?>>Hold as Pending Payment</option>
          <option value="fail" <?= $form['payment_outcome'] === 'fail' ? 'selected' : '' ?>>Simulate Payment Decline (Test Rollback)</option>
        </select>
      </div>
    </div>

    <div class="field">
      <label for="notes">Gift Note / Delivery Instructions (Optional)</label>
      <input type="text" id="notes" name="notes" value="<?= e($form['notes']) ?>" maxlength="300" placeholder="e.g. Fragile woodcarving — please ring doorbell">
    </div>
  </div>

  <aside class="card">
    <h3>Order Summary</h3>
    <ul style="list-style:none;padding:0;margin:0 0 1rem;display:flex;flex-direction:column;gap:0.65rem;">
      <?php foreach ($items as $it): ?>
        <li style="display:flex;justify-content:space-between;gap:0.75rem;border-bottom:1px solid var(--cream-2);padding-bottom:0.55rem;font-size:0.88rem;">
          <div>
            <strong><?= e($it['name']) ?></strong><br>
            <span style="color:var(--muted);">Qty <?= (int)$it['quantity'] ?> &times; <?= rm($it['price']) ?></span>
          </div>
          <strong><?= rm($it['line_total']) ?></strong>
        </li>
      <?php endforeach; ?>
    </ul>

    <div class="summary-row"><span>Items Subtotal</span><strong><?= rm($totals['subtotal']) ?></strong></div>
    <div class="summary-row"><span>Discount</span><strong style="color:var(--success);">-<?= rm($totals['discount_amount']) ?></strong></div>
    <div class="summary-row"><span>Shipping (<?= e($form['shipping_state']) ?>)</span><strong><?= $totals['shipping_fee'] == 0 ? 'FREE' : rm($totals['shipping_fee']) ?></strong></div>
    <div class="summary-row summary-row--total"><span>Total Payable</span><span><?= rm($totals['total_amount']) ?></span></div>

    <p class="hint" style="margin:0.85rem 0;">
      Server recalculates live prices, shipping, vouchers, and 90% artisan payout (<?= rm($totals['artisan_payout']) ?>) inside an atomic database transaction.
    </p>

    <button type="submit" class="btn btn--accent btn--block">Complete Dummy Payment &amp; Place Order</button>
  </aside>
</form>
