<div class="section-head">
  <div>
    <h1>Your bag</h1>
    <p>Quantities and totals update live without reloading.</p>
  </div>
  <a href="catalog.php" class="btn btn--outline btn--sm">&larr; Continue shopping</a>
</div>

<?php if (empty($items)): ?>
  <div class="card" style="text-align:center;padding:2.5rem;">
    <h3>Your Craftawak cart is empty</h3>
    <p style="color:var(--muted);">Explore handwoven Pua Kumbu textiles, Orang Ulu beadwork, woodcarvings, and Penan rattan baskets.</p>
    <a href="catalog.php" class="btn btn--primary">Browse Sarawak Crafts</a>
  </div>
<?php else: ?>
  <div class="split-layout">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Craft Item</th>
            <th>Unit Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody id="cart-items-body">
          <?php foreach ($items as $it): ?>
            <?php $maxQty = min(MAX_QTY_PER_ITEM, max(1, (int)$it['stock'])); ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:0.75rem;">
                  <img src="<?= e($it['image_path']) ?>" alt="<?= e($it['name']) ?>" style="width:62px;height:62px;object-fit:cover;border-radius:3px;border:1px solid var(--rule);background:#e6e4d9;">
                  <div>
                    <a href="product.php?slug=<?= rawurlencode($it['slug']) ?>" style="font-weight:700;color:var(--forest-900);"><?= e($it['name']) ?></a>
                    <div style="font-size:0.78rem;color:var(--muted);"><?= e($it['category_name']) ?> · <?= (int)$it['stock'] ?> in stock</div>
                  </div>
                </div>
              </td>
              <td><?= rm($it['price']) ?></td>
              <td style="width:110px;">
                <input
                  type="number"
                  min="1"
                  step="1"
                  max="<?= $maxQty ?>"
                  value="<?= (int)$it['quantity'] ?>"
                  data-cart-qty="<?= (int)$it['product_id'] ?>"
                  data-prev-qty="<?= (int)$it['quantity'] ?>"
                  aria-label="Quantity for <?= e($it['name']) ?>"
                >
              </td>
              <td style="font-weight:700;" data-line-total="<?= (int)$it['product_id'] ?>"><?= rm($it['line_total']) ?></td>
              <td>
                <button type="button" class="btn btn--ghost btn--sm" data-cart-remove="<?= (int)$it['product_id'] ?>">Remove</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <aside class="card">
      <h3 style="margin-bottom:0.75rem;">Order Summary</h3>
      <div class="summary-row">
        <span>Items Subtotal</span>
        <strong id="cart-subtotal"><?= rm($totals['subtotal']) ?></strong>
      </div>
      <div class="summary-row">
        <span>Automatic Discount</span>
        <strong id="cart-discount" style="color:var(--success);">-<?= rm($totals['discount_amount']) ?></strong>
      </div>
      <div class="summary-row">
        <span>Est. Shipping (<?= e($state) ?>)</span>
        <strong id="cart-shipping"><?= $totals['shipping_fee'] == 0 ? 'FREE' : rm($totals['shipping_fee']) ?></strong>
      </div>
      <div class="summary-row summary-row--total">
        <span>Estimated Total</span>
        <span id="cart-total"><?= rm($totals['total_amount']) ?></span>
      </div>

      <div id="cart-shipping-banner" data-free-threshold="<?= number_format(FREE_SHIPPING_THRESHOLD, 2, '.', '') ?>" class="alert alert--info" style="margin:1rem 0;font-size:0.83rem;">
        <?php if ($totals['subtotal'] < FREE_SHIPPING_THRESHOLD): ?>
          Add <strong><?= rm(FREE_SHIPPING_THRESHOLD - $totals['subtotal']) ?></strong> more to unlock <strong>FREE nationwide shipping</strong>!
        <?php else: ?>
          <strong>FREE nationwide shipping</strong> unlocked! Orders RM 500+ also receive an automatic 5% Craft Patron discount.
        <?php endif; ?>
      </div>

      <?php if ($user): ?>
        <a href="checkout.php" class="btn btn--accent btn--block">Proceed to Checkout &rarr;</a>
      <?php else: ?>
        <a href="checkout.php" class="btn btn--primary btn--block">Sign in to checkout &rarr;</a>
        <p class="hint" style="text-align:center;margin-top:0.5rem;">Your cart items are preserved when you sign in or create an account.</p>
      <?php endif; ?>
    </aside>
  </div>
<?php endif; ?>
