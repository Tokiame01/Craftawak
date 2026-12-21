<?php
$activeCategory = $filters['category_id'] ?? null;
$hasAdvancedFilters = !empty($filters['tag_id'])
    || (isset($filters['min_price']) && $filters['min_price'] !== '')
    || (isset($filters['max_price']) && $filters['max_price'] !== '')
    || !empty($filters['in_stock_only']);
$collectionHeadingTag = $collectionHeadingTag ?? 'h2';
$collectionAction = $collectionAction ?? 'catalog.php';
?>
<section id="collection" class="cw-collection" aria-labelledby="cw-collection-title">
  <div class="section-head" style="margin-bottom:18px;">
    <<?= $collectionHeadingTag ?> id="cw-collection-title">The collection</<?= $collectionHeadingTag ?>>
    <div id="catalog-meta" class="cw-collection-count" aria-live="polite">
      <?= (int)$catalog['total'] ?> <?= (int)$catalog['total'] === 1 ? 'craft' : 'crafts' ?>
    </div>
  </div>

  <form id="catalog-filter-form" method="get" action="<?= e($collectionAction) ?>" data-initial-page="<?= (int)$catalog['page'] ?>">
    <input type="hidden" id="filter-cat" name="category_id" value="<?= $activeCategory ? (int)$activeCategory : '' ?>">

    <div class="cw-categories" role="group" aria-label="Craft categories">
      <button type="button" class="cw-cat-pill" data-category-pill="" aria-pressed="<?= $activeCategory === null ? 'true' : 'false' ?>">
        All crafts
      </button>
      <?php foreach ($categories as $c): ?>
        <button type="button" class="cw-cat-pill" data-category-pill="<?= (int)$c['id'] ?>" aria-pressed="<?= (int)$activeCategory === (int)$c['id'] ? 'true' : 'false' ?>">
          <?= e($c['name']) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <div class="cw-toolbar">
      <label class="cw-search">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
        <input type="search" id="filter-q" name="q" value="<?= e($filters['q']) ?>" placeholder="Search the collection" aria-label="Search the collection" enterkeyhint="search">
      </label>

      <button type="button" id="catalog-filter-toggle" class="cw-filter-toggle" aria-expanded="<?= $hasAdvancedFilters ? 'true' : 'false' ?>" aria-controls="catalog-filter-drawer">
        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h10m4 0h4M3 17h4m4 0h10"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/></svg>
        <span>Filters</span>
      </button>

      <select id="filter-sort" name="sort" aria-label="Sort products">
        <option value="featured" <?= $filters['sort'] === 'featured' ? 'selected' : '' ?>>Featured</option>
        <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
        <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
        <option value="name_asc" <?= $filters['sort'] === 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
        <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest arrivals</option>
      </select>
    </div>

    <div id="catalog-filter-drawer" class="cw-filter-drawer" <?= $hasAdvancedFilters ? '' : 'hidden' ?>>
      <div class="field">
        <label for="filter-tag">Heritage motif</label>
        <select id="filter-tag" name="tag_id">
          <option value="">All motifs</option>
          <?php foreach ($tags as $t): ?>
            <option value="<?= (int)$t['id'] ?>" <?= (int)$filters['tag_id'] === (int)$t['id'] ? 'selected' : '' ?>>
              <?= e($t['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="filter-min">Minimum RM</label>
        <input type="number" id="filter-min" name="min_price" min="0" step="1" value="<?= e((string)$filters['min_price']) ?>" placeholder="0">
      </div>
      <div class="field">
        <label for="filter-max">Maximum RM</label>
        <input type="number" id="filter-max" name="max_price" min="0" step="1" value="<?= e((string)$filters['max_price']) ?>" placeholder="Any">
      </div>
      <label class="cw-check-inline">
        <input type="checkbox" name="in_stock_only" value="1" <?= !empty($filters['in_stock_only']) ? 'checked' : '' ?>>
        <span>In stock only</span>
      </label>
      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn--outline btn--sm">Apply</button>
        <button type="button" id="catalog-reset-btn" class="text-link" style="padding:0 6px;font-size:0.88rem;">Clear</button>
      </div>
    </div>
  </form>

  <div id="catalog-grid" class="product-grid">
    <?php if (empty($catalog['items'])): ?>
      <div class="cw-empty-state">
        <h3>No crafts match these filters</h3>
        <p>Try clearing your price range or searching another Sarawak craft keyword.</p>
        <button type="button" class="btn btn--outline btn--sm" data-reset-catalog>Clear filters</button>
      </div>
    <?php else: ?>
      <?php foreach ($catalog['items'] as $p): ?>
        <?php
        $out = (int)$p['stock'] <= 0;
        $low = !$out && (int)$p['stock'] <= (int)($p['low_stock_threshold'] ?? 5);
        ?>
        <article class="product-card">
          <div class="product-card__visual">
            <a class="product-card__media" href="product.php?slug=<?= rawurlencode($p['slug']) ?>" aria-label="View <?= e($p['name']) ?>">
              <img src="<?= e($p['image_path']) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
            </a>
            <?php if ($out): ?>
              <span class="product-card__stock-pill product-card__stock-pill--danger">Sold out</span>
            <?php elseif ($low): ?>
              <span class="product-card__stock-pill">Only <?= (int)$p['stock'] ?> left</span>
            <?php endif; ?>
            <button
              type="button"
              class="cw-quick"
              data-add-to-cart="<?= (int)$p['id'] ?>"
              aria-label="Add <?= e($p['name']) ?> to bag"
              <?= $out ? 'disabled' : '' ?>
            >
              <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            </button>
          </div>
          <div class="product-card__meta"><?= e($p['category_name']) ?> · <?= e($p['artisan_district']) ?></div>
          <h3 class="product-card__title">
            <a href="product.php?slug=<?= rawurlencode($p['slug']) ?>"><?= e($p['name']) ?></a>
          </h3>
          <div class="product-card__price"><?= rm($p['price']) ?></div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <nav id="catalog-pagination" class="pagination" aria-label="Catalogue pages">
    <?php if ((int)$catalog['total_pages'] > 1): ?>
      <?php for ($i = 1; $i <= (int)$catalog['total_pages']; $i++): ?>
        <button
          type="button"
          data-page="<?= $i ?>"
          aria-label="Page <?= $i ?>"
          <?= $i === (int)$catalog['page'] ? 'aria-current="page" class="active"' : '' ?>
        ><?= $i ?></button>
      <?php endfor; ?>
    <?php endif; ?>
  </nav>
</section>
