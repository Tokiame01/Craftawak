/* ==========================================================================
   CRAFTAWAK Client-Side JavaScript
   - Accessible Form Validation & ARIA Error Sync (:user-invalid + live region)
   - Native <dialog closedby="any"> Open Triggers & Light-Dismiss Fallback
   - Live Fetch/AJAX Catalog Search, Category Pills, Filters, Sort & Pagination
   - Live Fetch/AJAX Bag/Cart Actions & Totals Update
   ========================================================================== */

(function () {
  'use strict';

  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const PLUS_SVG = '<svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>';
  const CHECK_SVG = '<svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4 10-10"/></svg>';

  /* ----------------------------------------------------------------------
     1. Toast Feedback
     ---------------------------------------------------------------------- */
  const toastEl = document.getElementById('app-toast');
  let toastTimer;
  window.CraftawakToast = function (msg, isError = false) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.toggle('toast--error', Boolean(isError));
    toastEl.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove('show'), 3200);
  };

  /* ----------------------------------------------------------------------
     2. Mobile Navigation Toggle
     ---------------------------------------------------------------------- */
  const menuBtn = document.getElementById('mobile-menu-btn');
  const navLinks = document.getElementById('primary-nav');
  if (menuBtn && navLinks) {
    menuBtn.addEventListener('click', () => {
      const expanded = navLinks.classList.toggle('open');
      menuBtn.setAttribute('aria-expanded', String(expanded));
    });
  }

  /* ----------------------------------------------------------------------
     3. Native <dialog closedby="any"> Open Triggers & Light-Dismiss Fallback
     ---------------------------------------------------------------------- */
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-open-dialog]');
    if (!trigger) return;
    const dialog = document.getElementById(trigger.dataset.openDialog);
    if (dialog && typeof dialog.showModal === 'function') {
      dialog.showModal();
    }
  });

  if (!('closedBy' in HTMLDialogElement.prototype)) {
    const outside = (e, dialog) => {
      const r = dialog.getBoundingClientRect();
      return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
      let pressedOutside = false;
      dialog.addEventListener('pointerdown', (e) => { pressedOutside = outside(e, dialog); });
      dialog.addEventListener('pointerup', (e) => {
        if (pressedOutside && outside(e, dialog)) dialog.close();
      });
    });
  }

  /* ----------------------------------------------------------------------
     4. Accessible Error Announcement & :user-invalid Sync + Fallback
     ---------------------------------------------------------------------- */
  const linkError = (el, shown) => {
    const errorId = el.dataset.error;
    if (!errorId) return;
    const ids = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== errorId);
    if (shown) ids.push(errorId);
    if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
    else el.removeAttribute('aria-describedby');
  };

  const announcer = document.createElement('div');
  announcer.setAttribute('aria-live', 'polite');
  announcer.classList.add('visually-hidden');
  document.body.append(announcer);
  let announceTimer;
  let announcedField;

  const spokenText = (node) => {
    const copy = node.cloneNode(true);
    copy.querySelectorAll('[aria-hidden="true"]').forEach((n) => n.remove());
    copy.querySelectorAll('[role="img"][aria-label]').forEach((n) => n.replaceWith(`${n.getAttribute('aria-label')}: `));
    return copy.textContent.replace(/\s+/g, ' ').trim();
  };

  const announceError = (el) => {
    const error = document.getElementById(el.dataset.error);
    if (!error) return;
    const label = el.labels?.[0] ? `${spokenText(el.labels[0])}: ` : '';
    clearTimeout(announceTimer);
    announcer.textContent = '';
    announcedField = el;
    announceTimer = setTimeout(() => { announcer.textContent = label + spokenText(error); }, 500);
  };

  const supportsUserInvalid = typeof CSS !== 'undefined' && CSS.supports && CSS.supports('selector(:user-invalid)');

  if (supportsUserInvalid) {
    const flagged = new WeakSet();
    const announced = new WeakSet();
    const syncAria = (el, announce = false) => {
      if (!el?.matches?.('input, select, textarea')) return;
      const invalid = el.matches(':user-invalid');
      if (invalid) {
        if (announce && !announced.has(el)) {
          announceError(el);
          announced.add(el);
        }
        el.setAttribute('aria-invalid', 'true');
        linkError(el, true);
        flagged.add(el);
      } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
        el.setAttribute('aria-invalid', 'false');
        linkError(el, false);
        flagged.delete(el);
        announced.delete(el);
        if (announcedField === el) {
          clearTimeout(announceTimer);
          announcer.textContent = '';
        }
      }
    };

    document.querySelectorAll('input, select, textarea').forEach((el) => syncAria(el));
    document.addEventListener('blur', (e) => syncAria(e.target, true), true);
    document.addEventListener('input', (e) => { if (e.target.hasAttribute?.('aria-invalid')) syncAria(e.target); });
    document.addEventListener('change', (e) => syncAria(e.target, true), true);
    document.addEventListener('invalid', (e) => { announced.add(e.target); syncAria(e.target); }, true);
    document.addEventListener('reset', (e) => {
      setTimeout(() => [...(e.target.elements || [])].forEach((el) => syncAria(el)));
    }, true);
  } else {
    const dirtyState = new WeakMap();
    const updateFallback = (input) => {
      const isValid = input.validity.valid;
      input.classList.toggle('user-invalid-fallback', !isValid);
      input.classList.toggle('user-valid-fallback', isValid);
      input.setAttribute('aria-invalid', isValid ? 'false' : 'true');
      linkError(input, !isValid);
    };
    document.querySelectorAll('input, select, textarea').forEach((el) => {
      if (!el.hasAttribute('aria-invalid')) el.setAttribute('aria-invalid', 'false');
    });
    const handleFallback = (e) => {
      const el = e.target;
      if (!el?.checkValidity) return;
      if (e.type === 'invalid') { dirtyState.set(el, { d: true, b: true }); updateFallback(el); return; }
      const st = dirtyState.get(el) || { d: false, b: false };
      if (e.type === 'input' || e.type === 'change') { st.d = true; dirtyState.set(el, st); if (st.b) updateFallback(el); }
      else if (e.type === 'blur') { st.b = true; dirtyState.set(el, st); if (st.d) updateFallback(el); }
    };
    document.addEventListener('blur', handleFallback, true);
    document.addEventListener('input', handleFallback);
    document.addEventListener('change', handleFallback);
    document.addEventListener('invalid', handleFallback, true);
  }

  /* Show/Hide Password Toggles & Password Confirmation Sync */
  document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.togglePw);
      if (!target) return;
      const show = target.type === 'password';
      target.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-pressed', String(show));
    });
  });

  const pwInput = document.getElementById('password');
  const pwConfirm = document.getElementById('password_confirm');
  if (pwInput && pwConfirm) {
    const checkMatch = () => {
      if (pwConfirm.value && pwInput.value !== pwConfirm.value) {
        pwConfirm.setCustomValidity('Passwords must match.');
      } else {
        pwConfirm.setCustomValidity('');
      }
    };
    pwInput.addEventListener('input', checkMatch);
    pwConfirm.addEventListener('input', checkMatch);
  }

  /* ----------------------------------------------------------------------
     5. Live Fetch/AJAX Bag & Cart Operations
     ---------------------------------------------------------------------- */
  function updateCartBadge(count) {
    document.querySelectorAll('[data-cart-count]').forEach((el) => {
      el.textContent = String(count);
    });
  }

  async function callCartApi(payload) {
    const res = await fetch('api/cart.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': CSRF,
      },
      body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      throw new Error(data.error || 'Could not update bag.');
    }
    updateCartBadge(data.cart.count);
    return data;
  }

  // Delegated Add-to-Bag handler (supports both icon quick-add and full buttons)
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-add-to-cart]');
    if (!btn || btn.disabled) return;
    e.preventDefault();
    const productId = parseInt(btn.dataset.addToCart, 10);
    const qtyInputId = btn.dataset.qtyInput;
    const rawQty = qtyInputId ? String(document.getElementById(qtyInputId)?.value ?? '').trim() : '1';
    const qty = /^[1-9]\d*$/.test(rawQty) ? parseInt(rawQty, 10) : rawQty;
    const isIconBtn = btn.classList.contains('cw-quick');

    btn.disabled = true;
    const origHtml = btn.innerHTML;
    if (!isIconBtn) btn.textContent = 'Adding...';
    try {
      const data = await callCartApi({ action: 'add', product_id: productId, quantity: qty });
      window.CraftawakToast(data.message || 'Added to bag.');
      if (isIconBtn) {
        btn.innerHTML = CHECK_SVG;
        setTimeout(() => { btn.innerHTML = PLUS_SVG; }, 900);
      }
    } catch (err) {
      window.CraftawakToast(err.message, true);
      if (isIconBtn) btn.innerHTML = origHtml;
    } finally {
      btn.disabled = false;
      if (!isIconBtn) btn.innerHTML = origHtml;
    }
  });

  // Cart page live AJAX quantity update / removal
  const cartTableBody = document.getElementById('cart-items-body');
  if (cartTableBody) {
    const formatRm = (n) => 'RM ' + Number(n).toFixed(2);
    const renderCartTotals = (cart) => {
      const subEl = document.getElementById('cart-subtotal');
      const discEl = document.getElementById('cart-discount');
      const shipEl = document.getElementById('cart-shipping');
      const totEl = document.getElementById('cart-total');
      if (subEl) subEl.textContent = formatRm(cart.totals.subtotal);
      if (discEl) discEl.textContent = '-' + formatRm(cart.totals.discount_amount);
      if (shipEl) shipEl.textContent = cart.totals.shipping_fee === 0 ? 'FREE' : formatRm(cart.totals.shipping_fee);
      if (totEl) totEl.textContent = formatRm(cart.totals.total_amount);

      const bannerEl = document.getElementById('cart-shipping-banner');
      if (bannerEl) {
        const threshold = Number(bannerEl.dataset.freeThreshold || 250);
        const subtotal = Number(cart.totals.subtotal || 0);
        if (subtotal < threshold) {
          bannerEl.innerHTML = `Add <strong>${formatRm(threshold - subtotal)}</strong> more to unlock <strong>FREE nationwide shipping</strong>!`;
        } else {
          bannerEl.innerHTML = '<strong>FREE nationwide shipping</strong> unlocked! Orders RM 500+ also receive an automatic 5% Craft Patron discount.';
        }
      }

      if (!cart.items.length) {
        location.reload();
        return;
      }
      cart.items.forEach((it) => {
        const lineEl = document.querySelector(`[data-line-total="${it.product_id}"]`);
        if (lineEl) lineEl.textContent = formatRm(it.line_total);
      });
    };

    cartTableBody.addEventListener('change', async (e) => {
      const input = e.target.closest('[data-cart-qty]');
      if (!input) return;
      const pid = parseInt(input.dataset.cartQty, 10);
      const rawQty = String(input.value ?? '').trim();
      const qty = /^[1-9]\d*$/.test(rawQty) ? parseInt(rawQty, 10) : rawQty;
      try {
        const data = await callCartApi({ action: 'update', product_id: pid, quantity: qty });
        renderCartTotals(data.cart);
        window.CraftawakToast(data.message);
      } catch (err) {
        window.CraftawakToast(err.message, true);
        input.value = input.dataset.prevQty || '1';
      }
      input.dataset.prevQty = input.value;
    });

    cartTableBody.addEventListener('click', async (e) => {
      const rmBtn = e.target.closest('[data-cart-remove]');
      if (!rmBtn) return;
      const pid = parseInt(rmBtn.dataset.cartRemove, 10);
      try {
        const data = await callCartApi({ action: 'remove', product_id: pid });
        rmBtn.closest('tr')?.remove();
        renderCartTotals(data.cart);
        window.CraftawakToast(data.message);
      } catch (err) {
        window.CraftawakToast(err.message, true);
      }
    });
  }

  /* ----------------------------------------------------------------------
     6. Live Fetch/AJAX Collection Search, Category Pills, Filters & Pagination
        (Works identically on both index.php and catalog.php)
     ---------------------------------------------------------------------- */
  const catalogForm = document.getElementById('catalog-filter-form');
  const catalogGrid = document.getElementById('catalog-grid');
  const catalogMeta = document.getElementById('catalog-meta');
  const catalogPagination = document.getElementById('catalog-pagination');
  const filterToggle = document.getElementById('catalog-filter-toggle');
  const filterDrawer = document.getElementById('catalog-filter-drawer');
  const catInput = document.getElementById('filter-cat');

  if (catalogForm && catalogGrid) {
    let currentPage = parseInt(catalogForm.dataset.initialPage || '1', 10);
    let debounceTimer;
    let catalogController;

    if (filterToggle && filterDrawer) {
      filterToggle.addEventListener('click', () => {
        const willOpen = filterDrawer.hidden;
        filterDrawer.hidden = !willOpen;
        filterToggle.setAttribute('aria-expanded', String(willOpen));
      });
    }

    const escapeHtml = (str) => String(str ?? '')
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    const syncCategoryPills = (catVal) => {
      catalogForm.querySelectorAll('[data-category-pill]').forEach((pill) => {
        pill.setAttribute('aria-pressed', pill.dataset.categoryPill === String(catVal) ? 'true' : 'false');
      });
    };

    const renderCatalog = (data) => {
      if (catalogMeta) {
        catalogMeta.textContent = `${data.total} ${data.total === 1 ? 'craft' : 'crafts'}`;
      }

      if (!data.items.length) {
        catalogGrid.innerHTML = `<div class="cw-empty-state">
          <h3>No crafts match these filters</h3>
          <p>Try clearing your price range or searching another Sarawak craft keyword.</p>
          <button type="button" class="btn btn--outline btn--sm" data-reset-catalog>Clear filters</button>
        </div>`;
      } else {
        catalogGrid.innerHTML = data.items.map((p) => {
          const outOfStock = p.stock <= 0;
          const lowStock = !outOfStock && p.stock <= (p.low_stock_threshold || 5);
          const stockPill = outOfStock
            ? '<span class="product-card__stock-pill product-card__stock-pill--danger">Sold out</span>'
            : (lowStock ? `<span class="product-card__stock-pill">Only ${p.stock} left</span>` : '');
          return `<article class="product-card">
            <div class="product-card__visual">
              <a class="product-card__media" href="product.php?slug=${encodeURIComponent(p.slug)}" aria-label="View ${escapeHtml(p.name)}">
                <img src="${escapeHtml(p.image_path)}" alt="${escapeHtml(p.name)}" loading="lazy">
              </a>
              ${stockPill}
              <button type="button" class="cw-quick" data-add-to-cart="${p.id}" aria-label="Add ${escapeHtml(p.name)} to bag" ${outOfStock ? 'disabled' : ''}>
                ${PLUS_SVG}
              </button>
            </div>
            <div class="product-card__meta">${escapeHtml(p.category_name)} · ${escapeHtml(p.artisan_district)}</div>
            <h3 class="product-card__title"><a href="product.php?slug=${encodeURIComponent(p.slug)}">${escapeHtml(p.name)}</a></h3>
            <div class="product-card__price">RM ${Number(p.price).toFixed(2)}</div>
          </article>`;
        }).join('');
      }

      if (catalogPagination) {
        if (data.total_pages <= 1) {
          catalogPagination.innerHTML = '';
        } else {
          let html = '';
          for (let i = 1; i <= data.total_pages; i++) {
            const active = i === data.page;
            html += `<button type="button" data-page="${i}" aria-label="Page ${i}" ${active ? 'aria-current="page" class="active"' : ''}>${i}</button>`;
          }
          catalogPagination.innerHTML = html;
        }
      }
    };

    const fetchCatalog = async (page = 1) => {
      currentPage = page;
      catalogController?.abort();
      catalogController = new AbortController();

      const fd = new FormData(catalogForm);
      const params = new URLSearchParams();
      for (const [k, v] of fd.entries()) {
        if (String(v).trim() !== '') params.set(k, String(v).trim());
      }
      params.set('page', String(currentPage));
      params.set('per_page', '8');

      // Keep URL clean on homepage when unfiltered, shareable when filtered
      const isDefaultState = currentPage === 1 && !params.get('q') && !params.get('category_id')
        && !params.get('tag_id') && !params.get('min_price') && !params.get('max_price')
        && !params.get('in_stock_only') && (params.get('sort') || 'featured') === 'featured';
      const newUrl = isDefaultState ? window.location.pathname : `${window.location.pathname}?${params.toString()}`;
      window.history.replaceState({}, '', newUrl);

      catalogGrid.style.opacity = '0.55';
      try {
        const res = await fetch(`api/products.php?${params.toString()}`, {
          headers: { Accept: 'application/json' },
          signal: catalogController.signal,
        });
        let json = null;
        try { json = await res.json(); } catch (_) {}
        if (!res.ok || !json || !json.ok) {
          throw new Error(json?.error || 'Unable to filter collection right now.');
        }
        renderCatalog(json.data);
      } catch (err) {
        if (err.name !== 'AbortError') {
          window.CraftawakToast(err.message || 'Unable to filter collection right now.', true);
        }
      } finally {
        catalogGrid.style.opacity = '1';
      }
    };

    const resetCatalog = () => {
      catalogForm.reset();
      if (catInput) catInput.value = '';
      syncCategoryPills('');
      catalogForm.querySelectorAll('input[type="search"], input[type="number"]').forEach((i) => { i.value = ''; });
      catalogForm.querySelectorAll('select').forEach((s) => { s.selectedIndex = 0; });
      catalogForm.querySelectorAll('input[type="checkbox"]').forEach((c) => { c.checked = false; });
      fetchCatalog(1);
    };

    catalogForm.addEventListener('submit', (e) => { e.preventDefault(); fetchCatalog(1); });
    catalogForm.addEventListener('click', (e) => {
      const pill = e.target.closest('[data-category-pill]');
      if (!pill) return;
      const val = pill.dataset.categoryPill || '';
      if (catInput) catInput.value = val;
      syncCategoryPills(val);
      fetchCatalog(1);
    });
    catalogForm.querySelectorAll('select, input[type="checkbox"]').forEach((el) => {
      el.addEventListener('change', () => fetchCatalog(1));
    });
    catalogForm.querySelectorAll('input[type="search"], input[type="number"]').forEach((el) => {
      el.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => fetchCatalog(1), 240);
      });
    });

    document.getElementById('catalog-reset-btn')?.addEventListener('click', resetCatalog);
    catalogGrid.addEventListener('click', (e) => {
      if (e.target.closest('[data-reset-catalog]')) resetCatalog();
    });

    catalogPagination?.addEventListener('click', (e) => {
      const btn = e.target.closest('button[data-page]');
      if (!btn || btn.disabled) return;
      fetchCatalog(parseInt(btn.dataset.page, 10));
      document.getElementById('collection')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }
})();
