/* ==========================================================================
   CRAFTAWAK Admin Live Analytics & Inline AJAX Management
   ========================================================================== */

(function () {
  'use strict';

  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const formatRm = (n) => 'RM ' + Number(n || 0).toFixed(2);

  /* ----------------------------------------------------------------------
     1. Admin Dashboard Charts & Live Filters (admin.php)
     ---------------------------------------------------------------------- */
  const initDataEl = document.getElementById('initial-analytics-data');
  const filterForm = document.getElementById('analytics-filter-form');
  let chartTime = null;
  let chartCat = null;
  let chartStatus = null;

  function renderDashboard(data) {
    const k = data.kpis;
    const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    setText('kpi-sales', formatRm(k.total_sales));
    setText('kpi-commission', formatRm(k.total_commission));
    setText('kpi-txns', String(k.transactions));
    setText('kpi-members', String(k.members));
    setText('kpi-products', String(k.products));
    setText('kpi-lowstock', String(k.low_stock_count));

    const lsBody = document.getElementById('low-stock-body');
    if (lsBody && Array.isArray(data.low_stock_products)) {
      lsBody.replaceChildren();

      for (const p of data.low_stock_products) {
        const row = lsBody.insertRow();

        // Product name
        const name = document.createElement('strong');
        name.textContent = p.name;
        row.insertCell().append(name);

        // Category and price
        row.insertCell().textContent = p.category_name;
        row.insertCell().textContent = formatRm(p.price);

        // Stock status
        const badge = document.createElement('span');
        badge.className = p.stock <= 2
          ? 'badge badge--danger'
          : 'badge badge--warn';

        badge.textContent =
          `${p.stock} left (min ${p.low_stock_threshold})`;

        row.insertCell().append(badge);
      }

      // Empty inventory message
      if (data.low_stock_products.length === 0) {
        const cell = lsBody.insertRow().insertCell();
        cell.colSpan = 4;
        cell.style.cssText = 'text-align:center;color:var(--muted);';
        cell.textContent = 'All products are above low-stock thresholds.';
      }
    }

    if (typeof window.Chart === 'undefined') return;

    // 1. Sales Over Time (Line Chart)
    const timeLabels = data.sales_over_time.map((r) => r.period);
    const timeSales = data.sales_over_time.map((r) => r.sales);
    const ctxTime = document.getElementById('chart-sales-time');
    if (ctxTime) {
      if (chartTime) chartTime.destroy();
      chartTime = new window.Chart(ctxTime, {
        type: 'line',
        data: {
          labels: timeLabels.length ? timeLabels : ['No Data'],
          datasets: [{
            label: 'Sales (RM)',
            data: timeSales.length ? timeSales : [0],
            borderColor: '#293c31',
            backgroundColor: 'rgba(41, 60, 49, 0.12)',
            borderWidth: 2,
            fill: true,
            tension: 0.3,
            pointBackgroundColor: '#aa4a2c',
            pointRadius: 4,
          }],
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } },
      });
    }

    // 2. Sales by Category (Bar Chart)
    const catLabels = data.sales_by_category.map((r) => r.category);
    const catSales = data.sales_by_category.map((r) => r.sales);
    const ctxCat = document.getElementById('chart-sales-cat');
    if (ctxCat) {
      if (chartCat) chartCat.destroy();
      chartCat = new window.Chart(ctxCat, {
        type: 'bar',
        data: {
          labels: catLabels.length ? catLabels : ['No Data'],
          datasets: [{
            label: 'Category Sales (RM)',
            data: catSales.length ? catSales : [0],
            backgroundColor: ['#293c31', '#4b735b', '#aa4a2c', '#8a6f47', '#c49a5c'],
            borderRadius: 4,
          }],
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } },
      });
    }

    // 3. Orders by Status (Doughnut Chart)
    const stLabels = data.orders_by_status.map((r) => r.status);
    const stCounts = data.orders_by_status.map((r) => r.count);
    const ctxSt = document.getElementById('chart-order-status');
    if (ctxSt) {
      if (chartStatus) chartStatus.destroy();
      chartStatus = new window.Chart(ctxSt, {
        type: 'doughnut',
        data: {
          labels: stLabels.length ? stLabels : ['No Orders'],
          datasets: [{
            data: stCounts.length ? stCounts : [1],
            backgroundColor: ['#293c31', '#4b735b', '#a97c38', '#8a6f47', '#aa4a2c', '#7d857b'],
          }],
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
      });
    }
  }

  if (initDataEl) {
    try { renderDashboard(JSON.parse(initDataEl.textContent)); } catch (e) {}
  }

  if (filterForm) {
    const loadAnalytics = async () => {
      const params = new URLSearchParams(new FormData(filterForm));

      try {
        const res = await fetch(
          `api/admin_analytics.php?${params.toString()}`
        );

        const json = await res.json();

        if (!res.ok || !json.ok) {
          window.CraftawakToast(
            'Failed to refresh dashboard analytics. Previous data is still displayed.',
            true
          );
          return;
        }

        renderDashboard(json.analytics);
        window.CraftawakToast('Dashboard analytics updated.');

      } catch (e) {
        window.CraftawakToast(
          'Failed to refresh dashboard analytics. Previous data is still displayed.',
          true
        );
      }
    };
    filterForm.addEventListener('submit', (e) => { e.preventDefault(); loadAnalytics(); });
    filterForm.querySelectorAll('select, input[type="date"]').forEach((el) => {
      el.addEventListener('change', loadAnalytics);
    });
    document.getElementById('an-reset')?.addEventListener('click', () => {
      filterForm.reset();
      loadAnalytics();
    });
  }

  /* ----------------------------------------------------------------------
     2. Quick Inline Price & Stock Save via AJAX (admin_products.php)
     ---------------------------------------------------------------------- */
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-quick-save-product]');
    if (!btn) return;
    const tr = btn.closest('tr');
    const pid = parseInt(btn.dataset.quickSaveProduct, 10);
    const price = tr.querySelector('[data-field="price"]').value;
    const stock = tr.querySelector('[data-field="stock"]').value;
    const avail = tr.querySelector('[data-field="is_available"]').checked;

    btn.disabled = true;
    try {
      const res = await fetch('api/admin_quick.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify({ action: 'price_stock', product_id: pid, price, stock, is_available: avail }),
      });
      const json = await res.json();
      if (!res.ok || !json.ok) throw new Error(json.error || 'Update failed.');
      window.CraftawakToast(json.message);
    } catch (err) {
      window.CraftawakToast(err.message, true);
    } finally {
      btn.disabled = false;
    }
  });
})();
