<?php use App\Core\Security; require __DIR__ . '/_nav.php'; ?>

<div class="split-layout" style="margin-bottom:1.75rem;">
  <section class="card">
    <h3><?= $editProduct ? 'Edit Craft Product: ' . e($editProduct['name']) : 'Add New Sarawak Craft Product' ?></h3>
    <form method="post" action="admin_products.php<?= $editProduct ? '?edit=' . (int)$editProduct['id'] : '' ?>" enctype="multipart/form-data">
      <?= Security::csrfField() ?>
      <input type="hidden" name="form_type" value="product">
      <?php if ($editProduct): ?>
        <input type="hidden" name="product_id" value="<?= (int)$editProduct['id'] ?>">
      <?php endif; ?>

      <div class="form-grid">
        <div class="field field--full">
          <label for="p-name">Product Name</label>
          <span id="p-name-hint" class="hint">3–100 characters, unique within its category</span>
          <input type="text" id="p-name" name="name" value="<?= e($_POST['name'] ?? $editProduct['name'] ?? '') ?>" required minlength="3" maxlength="100" aria-describedby="p-name-hint" data-error="p-name-err">
          <div id="p-name-err" class="error-msg <?= isset($errors['name']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['name'] ?? 'Product name must be 3–100 characters.') ?></div>
        </div>

        <div class="field">
          <label for="p-cat">Category</label>
          <select id="p-cat" name="category_id" required>
            <?php $selCat = (int)($_POST['category_id'] ?? $editProduct['category_id'] ?? 1); ?>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= $selCat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="p-art">Verified Sarawak Artisan</label>
          <select id="p-art" name="artisan_id" required>
            <?php $selArt = (int)($_POST['artisan_id'] ?? $editProduct['artisan_id'] ?? 1); ?>
            <?php foreach ($artisans as $a): ?>
              <option value="<?= (int)$a['id'] ?>" <?= $selArt === (int)$a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?> (<?= e($a['district']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="p-price">Price (RM)</label>
          <span id="p-price-hint" class="hint">Above 0 up to 99,999.99 (max 2 decimals)</span>
          <input type="number" id="p-price" name="price" step="0.01" min="0.01" max="99999.99" value="<?= e((string)($_POST['price'] ?? $editProduct['price'] ?? '')) ?>" required aria-describedby="p-price-hint" data-error="p-price-err">
          <div id="p-price-err" class="error-msg <?= isset($errors['price']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['price'] ?? 'Enter RM 0.01 – 99,999.99.') ?></div>
        </div>

        <div class="field">
          <label for="p-stock">Stock Quantity</label>
          <span id="p-stock-hint" class="hint">Whole number 0–9,999</span>
          <input type="number" id="p-stock" name="stock" step="1" min="0" max="9999" value="<?= e((string)($_POST['stock'] ?? $editProduct['stock'] ?? '5')) ?>" required aria-describedby="p-stock-hint" data-error="p-stock-err">
          <div id="p-stock-err" class="error-msg <?= isset($errors['stock']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['stock'] ?? 'Whole number between 0 and 9,999.') ?></div>
        </div>

        <div class="field field--full">
          <label for="p-desc">Description</label>
          <span id="p-desc-hint" class="hint">20–1000 characters describing craft materials, motif, and dimensions</span>
          <textarea id="p-desc" name="description" rows="3" required minlength="20" maxlength="1000" aria-describedby="p-desc-hint" data-error="p-desc-err"><?= e($_POST['description'] ?? $editProduct['description'] ?? '') ?></textarea>
          <div id="p-desc-err" class="error-msg <?= isset($errors['description']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['description'] ?? 'Description must be 20–1000 characters.') ?></div>
        </div>

        <div class="field field--full">
          <label for="p-image">Product Image (Optional Upload)</label>
          <span id="p-img-hint" class="hint">JPG, PNG, or WebP · Max 2 MB · Automatically renamed by server on upload</span>
          <input type="file" id="p-image" name="product_image" accept="image/jpeg,image/png,image/webp" aria-describedby="p-img-hint">
          <?php if (isset($errors['product_image'])): ?>
            <div class="error-msg error-msg--server"><span role="img" aria-label="Error">❌</span> <?= e($errors['product_image']) ?></div>
          <?php endif; ?>
        </div>

        <div class="field field--full">
          <label>Craft Heritage Tags (Many-to-Many)</label>
          <div style="display:flex;flex-wrap:wrap;gap:0.65rem;margin-top:0.25rem;">
            <?php $selTags = array_map('intval', $_POST['tag_ids'] ?? $editProduct['tag_ids'] ?? [1]); ?>
            <?php foreach ($tags as $t): ?>
              <label style="display:inline-flex;align-items:center;gap:0.3rem;font-weight:500;font-size:0.86rem;">
                <input type="checkbox" name="tag_ids[]" value="<?= (int)$t['id'] ?>" <?= in_array((int)$t['id'], $selTags, true) ? 'checked' : '' ?> style="width:auto;">
                <?= e($t['name']) ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="field field--full" style="display:flex;flex-direction:row;gap:1.5rem;align-items:center;">
          <label style="display:inline-flex;align-items:center;gap:0.4rem;">
            <input type="checkbox" name="is_available" value="1" <?= !isset($editProduct) || !empty($editProduct['is_available']) ? 'checked' : '' ?> style="width:auto;">
            Available for Sale
          </label>
          <label style="display:inline-flex;align-items:center;gap:0.4rem;">
            <input type="checkbox" name="is_featured" value="1" <?= !empty($editProduct['is_featured']) ? 'checked' : '' ?> style="width:auto;">
            Feature on Home Page
          </label>
        </div>
      </div>

      <div style="display:flex;gap:0.6rem;margin-top:0.5rem;">
        <button type="submit" class="btn btn--primary"><?= $editProduct ? 'Save Product Changes' : 'Add Craft Product' ?></button>
        <?php if ($editProduct): ?>
          <a href="admin_products.php" class="btn btn--ghost">Cancel Edit</a>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <section class="card">
    <h3>Craft Categories (<?= count($categories) ?>)</h3>
    <form method="post" action="admin_products.php" style="margin-bottom:1.1rem;padding-bottom:1rem;border-bottom:1px solid var(--border);">
      <?= Security::csrfField() ?>
      <input type="hidden" name="form_type" value="category">
      <div class="field">
        <label for="cat-name">New Category Name</label>
        <input type="text" id="cat-name" name="cat_name" required minlength="3" maxlength="80" placeholder="e.g. Sarawak Pottery & Ceramics">
      </div>
      <div class="field">
        <label for="cat-desc">Category Description</label>
        <textarea id="cat-desc" name="cat_description" rows="2" required minlength="10" maxlength="500" placeholder="Describe the traditional craft category..."></textarea>
      </div>
      <label style="display:inline-flex;align-items:center;gap:0.4rem;font-size:0.86rem;margin-bottom:0.75rem;">
        <input type="checkbox" name="is_active" value="1" checked style="width:auto;"> Active in storefront
      </label>
      <button type="submit" class="btn btn--outline btn--block btn--sm">Add Category</button>
    </form>

    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:0.55rem;font-size:0.88rem;">
      <?php foreach ($categories as $c): ?>
        <li style="display:flex;justify-content:space-between;align-items:center;padding:0.55rem 0.7rem;background:var(--cream);border-radius:6px;border:1px solid var(--border);">
          <div>
            <strong><?= e($c['name']) ?></strong>
            <div style="font-size:0.76rem;color:var(--muted);"><?= (int)$c['product_count'] ?> available items</div>
          </div>
          <span class="badge <?= !empty($c['is_active']) ? 'badge--success' : 'badge--neutral' ?>"><?= !empty($c['is_active']) ? 'Active' : 'Hidden' ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<section>
  <div class="section-head">
    <div>
      <h2>Inventory Quick Manager (<?= count($products) ?> Products)</h2>
      <p>Edit price, stock, or availability inline via AJAX — changes immediately reflect to members and log in the Audit Trail.</p>
    </div>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Craft Product</th>
          <th>Category</th>
          <th>Price (RM)</th>
          <th>Stock</th>
          <th>Available</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:0.65rem;">
                <img src="<?= e($p['image_path']) ?>" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:3px;border:1px solid var(--rule);background:#e6e4d9;">
                <div>
                  <strong><?= e($p['name']) ?></strong>
                  <div style="font-size:0.76rem;color:var(--muted);"><?= e($p['artisan_name']) ?></div>
                </div>
              </div>
            </td>
            <td><?= e($p['category_name']) ?></td>
            <td style="width:130px;">
              <input type="number" step="0.01" min="0.01" max="99999.99" value="<?= number_format((float)$p['price'], 2, '.', '') ?>" data-field="price" aria-label="Price for <?= e($p['name']) ?>">
            </td>
            <td style="width:105px;">
              <input type="number" step="1" min="0" max="9999" value="<?= (int)$p['stock'] ?>" data-field="stock" aria-label="Stock for <?= e($p['name']) ?>">
            </td>
            <td style="text-align:center;">
              <input type="checkbox" data-field="is_available" <?= !empty($p['is_available']) ? 'checked' : '' ?> style="width:auto;" aria-label="Available for <?= e($p['name']) ?>">
            </td>
            <td style="white-space:nowrap;">
              <button type="button" class="btn btn--primary btn--sm" data-quick-save-product="<?= (int)$p['id'] ?>">Save</button>
              <a href="admin_products.php?edit=<?= (int)$p['id'] ?>" class="btn btn--ghost btn--sm">Edit</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
