<nav class="breadcrumb" aria-label="Breadcrumb">
  <a href="index.php">Home</a>
  <span aria-hidden="true">/</span>
  <a href="catalog.php?category_id=<?= (int)$product['category_id'] ?>"><?= e($product['category_name']) ?></a>
  <span aria-hidden="true">/</span>
  <span><?= e($product['name']) ?></span>
</nav>

<div class="detail-grid">
  <div class="detail-media">
    <img src="<?= e($product['image_path']) ?>" alt="<?= e($product['name']) ?>" fetchpriority="high">
  </div>

  <div class="card">
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
      <span class="badge badge--gold"><?= e($product['category_name']) ?></span>
      <?php if (empty($product['is_available'])): ?>
        <span class="badge badge--danger">Currently unavailable</span>
      <?php elseif ((int)$product['stock'] <= 0): ?>
        <span class="badge badge--danger">Out of stock</span>
      <?php elseif ((int)$product['stock'] <= (int)($product['low_stock_threshold'] ?? 5)): ?>
        <span class="badge badge--warn">Only <?= (int)$product['stock'] ?> left</span>
      <?php else: ?>
        <span class="badge badge--success"><?= (int)$product['stock'] ?> in stock</span>
      <?php endif; ?>
    </div>

    <h1 style="margin:0 0 6px;"><?= e($product['name']) ?></h1>
    <div class="detail-price"><?= rm($product['price']) ?></div>

    <p style="margin-top:0;line-height:1.68;"><?= e($product['description']) ?></p>

    <?php if (!empty($product['tags'])): ?>
      <div class="tag-list">
        <?php foreach ($product['tags'] as $tag): ?>
          <span class="badge badge--neutral">#<?= e($tag) ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php $canBuy = !empty($product['is_available']) && (int)$product['stock'] > 0; ?>
    <?php $maxQty = min(MAX_QTY_PER_ITEM, max(1, (int)$product['stock'])); ?>
    <div style="display:flex;gap:12px;align-items:flex-end;margin-top:18px;flex-wrap:wrap;">
      <div class="field" style="width:96px;margin:0;">
        <label for="detail-qty">Quantity</label>
        <input type="number" id="detail-qty" min="1" step="1" max="<?= $maxQty ?>" value="1" <?= $canBuy ? '' : 'disabled' ?>>
      </div>
      <button type="button" class="btn btn--primary" data-add-to-cart="<?= (int)$product['id'] ?>" data-qty-input="detail-qty" <?= $canBuy ? '' : 'disabled' ?>>
        <?= $canBuy ? 'Add to bag' : 'Unavailable' ?>
      </button>
      <a href="cart.php" class="btn btn--outline">View bag</a>
    </div>
    <p class="hint" style="margin-top:10px;">
      Small-batch handmade limit: up to <?= MAX_QTY_PER_ITEM ?> units per item · Free nationwide shipping on orders RM <?= number_format(FREE_SHIPPING_THRESHOLD, 0) ?>+.
    </p>

    <div class="artisan-box">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
        <strong style="color:var(--ink);">Workshop: <?= e($product['artisan_name']) ?></strong>
        <span class="badge badge--success">Verified Sarawak Maker</span>
      </div>
      <p style="font-size:0.86rem;color:var(--muted);margin:6px 0 4px;">
        Heritage Group: <strong><?= e($product['ethnic_group']) ?></strong> · District: <strong><?= e($product['artisan_district']) ?>, Sarawak</strong>
      </p>
      <p style="font-size:0.9rem;margin:4px 0 0;"><?= e($product['artisan_bio']) ?></p>
    </div>
  </div>
</div>

<?php if ($related): ?>
  <section style="margin-top:52px;">
    <div class="section-head">
      <h2>More in <?= e($product['category_name']) ?></h2>
      <a href="catalog.php?category_id=<?= (int)$product['category_id'] ?>" class="text-link">View all &rarr;</a>
    </div>
    <div class="product-grid">
      <?php foreach ($related as $rp): ?>
        <?php $rOut = (int)$rp['stock'] <= 0; ?>
        <article class="product-card">
          <div class="product-card__visual">
            <a class="product-card__media" href="product.php?slug=<?= rawurlencode($rp['slug']) ?>" aria-label="View <?= e($rp['name']) ?>">
              <img src="<?= e($rp['image_path']) ?>" alt="<?= e($rp['name']) ?>" loading="lazy">
            </a>
            <button
              type="button"
              class="cw-quick"
              data-add-to-cart="<?= (int)$rp['id'] ?>"
              aria-label="Add <?= e($rp['name']) ?> to bag"
              <?= $rOut ? 'disabled' : '' ?>
            >
              <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            </button>
          </div>
          <div class="product-card__meta"><?= e($rp['artisan_name']) ?></div>
          <h3 class="product-card__title"><a href="product.php?slug=<?= rawurlencode($rp['slug']) ?>"><?= e($rp['name']) ?></a></h3>
          <div class="product-card__price"><?= rm($rp['price']) ?></div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>
