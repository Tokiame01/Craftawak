<?php require __DIR__ . '/_nav.php'; ?>

<form id="analytics-filter-form" class="catalog-toolbar" style="margin-bottom:1.25rem;">
  <div class="filter-grid">
    <div class="field" style="margin:0;">
      <label for="an-from">Date From</label>
      <input type="date" id="an-from" name="date_from">
    </div>
    <div class="field" style="margin:0;">
      <label for="an-to">Date To</label>
      <input type="date" id="an-to" name="date_to">
    </div>
    <div class="field" style="margin:0;">
      <label for="an-cat">Craft Category</label>
      <select id="an-cat" name="category_id">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field" style="margin:0;">
      <label for="an-status">Order Status</label>
      <select id="an-status" name="status">
        <option value="">All Statuses</option>
        <?php foreach (ORDER_STATUSES as $st): ?>
          <option value="<?= e($st) ?>"><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="display:flex;gap:0.4rem;">
      <button type="submit" class="btn btn--primary">Apply Filters</button>
      <button type="button" id="an-reset" class="btn btn--ghost">Reset</button>
    </div>
  </div>
</form>

<section class="kpi-grid" aria-label="Key Performance Indicators">
  <div class="kpi-card">
    <div class="kpi-card__label">Total Live Sales</div>
    <div class="kpi-card__value" id="kpi-sales"><?= rm($analytics['kpis']['total_sales']) ?></div>
    <div class="kpi-card__sub">10% Commission: <strong id="kpi-commission"><?= rm($analytics['kpis']['total_commission']) ?></strong></div>
  </div>
  <div class="kpi-card kpi-card--gold">
    <div class="kpi-card__label">Transactions</div>
    <div class="kpi-card__value" id="kpi-txns"><?= (int)$analytics['kpis']['transactions'] ?></div>
    <div class="kpi-card__sub">Filtered orders count</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Registered Members</div>
    <div class="kpi-card__value" id="kpi-members"><?= (int)$analytics['kpis']['members'] ?></div>
    <div class="kpi-card__sub">Active Sarawak &amp; MY buyers</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Catalog Products</div>
    <div class="kpi-card__value" id="kpi-products"><?= (int)$analytics['kpis']['products'] ?></div>
    <div class="kpi-card__sub">Across <?= count($categories) ?> categories</div>
  </div>
  <div class="kpi-card kpi-card--accent">
    <div class="kpi-card__label">Low-Stock Alerts</div>
    <div class="kpi-card__value" id="kpi-lowstock"><?= (int)$analytics['kpis']['low_stock_count'] ?></div>
    <div class="kpi-card__sub">At or below threshold</div>
  </div>
</section>

<section class="charts-grid" aria-label="Live Sales Charts">
  <div class="card">
    <h3 style="font-size:1.05rem;margin-bottom:0.75rem;">Sales Over Time (RM)</h3>
    <div class="chart-box"><canvas id="chart-sales-time"></canvas></div>
  </div>
  <div class="card">
    <h3 style="font-size:1.05rem;margin-bottom:0.75rem;">Sales by Craft Category (RM)</h3>
    <div class="chart-box"><canvas id="chart-sales-cat"></canvas></div>
  </div>
  <div class="card">
    <h3 style="font-size:1.05rem;margin-bottom:0.75rem;">Orders by Status</h3>
    <div class="chart-box"><canvas id="chart-order-status"></canvas></div>
  </div>
</section>

<div class="split-layout">
  <section class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
      <h3 style="margin:0;">Low-Stock Craft Inventory</h3>
      <a href="admin_products.php" class="btn btn--outline btn--sm">Manage Stock &rarr;</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Craft Product</th>
            <th>Category</th>
            <th>Price</th>
            <th>Stock</th>
          </tr>
        </thead>
        <tbody id="low-stock-body">
          <?php foreach ($analytics['low_stock_products'] as $ls): ?>
            <tr>
              <td><strong><?= e($ls['name']) ?></strong></td>
              <td><?= e($ls['category_name']) ?></td>
              <td><?= rm($ls['price']) ?></td>
              <td><span class="badge <?= (int)$ls['stock'] <= 2 ? 'badge--danger' : 'badge--warn' ?>"><?= (int)$ls['stock'] ?> left (min <?= (int)$ls['low_stock_threshold'] ?>)</span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <h3>Active Server-Side Business Rules</h3>
    <ul style="padding-left:1.2rem;margin:0;display:flex;flex-direction:column;gap:0.55rem;font-size:0.88rem;">
      <?php foreach ($businessRules as $rule): ?>
        <li><?= e($rule) ?></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<script id="initial-analytics-data" type="application/json"><?= json_encode($analytics, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>