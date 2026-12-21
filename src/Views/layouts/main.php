<?php
declare(strict_types=1);

use App\Core\Security;

$user = current_user();
$cartCount = cart_count();
$flashes = Security::pullFlashes();
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$pageTitle = isset($title) ? ($title . ' | Craftawak') : 'Craftawak | Authentic Sarawak Handicrafts';
$firstName = $user ? explode(' ', trim((string)$user['full_name']))[0] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(Security::csrfToken()) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" href="assets/images/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..600&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/styles.css?v=2">
</head>
<body>
  <a href="#main-content" class="skip-link">Skip to content</a>

  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="brand" aria-label="Craftawak home">
        <svg aria-hidden="true" width="32" height="37" viewBox="0 0 34 39" fill="none">
          <g stroke="currentColor" stroke-width="2.2" stroke-linejoin="miter">
            <path d="m17 2 13.7 17.3L17 36.7 3.3 19.3 17 2Z"/>
            <path d="m17 9 8.3 10.3L17 29.8 8.7 19.3 17 9Zm0 7 2.7 3.3-2.7 3.5-2.7-3.5L17 16Z"/>
            <path d="m3 10 5 6m18 7 5 6M3 29l5-6m18-7 5-6"/>
          </g>
        </svg>
        <span>Craftawak<span class="brand__dot">.</span></span>
      </a>

      <nav id="primary-nav" class="nav-links" aria-label="Main navigation">
        <a href="catalog.php" class="<?= in_array($currentPage, ['catalog.php', 'product.php'], true) ? 'active' : '' ?>">Shop collection</a>
        <button type="button" class="nav-trigger" data-open-dialog="our-story-dialog">Our story</button>
        <?php if ($user): ?>
          <a href="orders.php" class="<?= in_array($currentPage, ['orders.php', 'receipt.php'], true) ? 'active' : '' ?>">My orders</a>
          <?php if ($user['role'] === 'admin'): ?>
            <a href="admin.php" class="<?= str_starts_with($currentPage, 'admin') ? 'active' : '' ?>">Admin</a>
          <?php endif; ?>
        <?php endif; ?>
      </nav>

      <div class="header-actions">
        <?php if ($user): ?>
          <a href="profile.php" class="header-action-link" aria-label="Account profile">
            <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="7.5" r="3.3"/><path d="M5 20v-2a7 7 0 0 1 14 0v2"/></svg>
            <span class="header-action-label"><?= e($firstName) ?></span>
          </a>
          <form method="post" action="logout.php" style="margin:0;">
            <?= Security::csrfField() ?>
            <button type="submit" class="header-action-link header-action-link--muted">Sign out</button>
          </form>
        <?php else: ?>
          <a href="login.php" class="header-action-link" aria-label="Sign in to account">
            <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="7.5" r="3.3"/><path d="M5 20v-2a7 7 0 0 1 14 0v2"/></svg>
            <span class="header-action-label">Account</span>
          </a>
        <?php endif; ?>

        <a href="cart.php" class="cart-btn" aria-label="Shopping bag">
          <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8h14l1 13H4L5 8Z M8.5 9V6a3.5 3.5 0 0 1 7 0v3"/></svg>
          <span class="header-action-label">Bag</span>
          <span class="cart-badge" data-cart-count><?= $cartCount ?></span>
        </a>

        <button type="button" id="mobile-menu-btn" class="mobile-menu-btn" aria-expanded="false" aria-controls="primary-nav" aria-label="Toggle navigation menu">
          <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
      </div>
    </div>
  </header>

  <main id="main-content" class="site-main">
    <div class="container">
      <?php if ($flashes): ?>
        <div class="flash-stack" role="status">
          <?php foreach ($flashes as $f): ?>
            <div class="alert alert--<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?= $content ?>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <a href="index.php" class="footer-brand">Craftawak<span>.</span></a>
          <p>
            Kuching-based Sarawak handicraft marketplace connecting verified indigenous workshops across Kapit, Betong, Belaga, Baram, Bau, Sibu, and Serian directly with buyers nationwide.
          </p>
        </div>
        <div>
          <h3>Collections</h3>
          <ul class="footer-list">
            <li><a href="catalog.php?category_id=1">Pua Kumbu Textiles</a></li>
            <li><a href="catalog.php?category_id=2">Beadwork</a></li>
            <li><a href="catalog.php?category_id=3">Woodcarvings</a></li>
            <li><a href="catalog.php?category_id=4">Rattan Baskets</a></li>
          </ul>
        </div>
        <div>
          <h3>Customer Care</h3>
          <ul class="footer-list">
            <li><a href="cart.php">Shopping Bag</a></li>
            <li><a href="orders.php">Order History &amp; Receipts</a></li>
            <li><a href="register.php">Create Member Account</a></li>
            <li><a href="admin.php">Administrator Console</a></li>
          </ul>
        </div>
        <div>
          <h3>Shipping &amp; Vouchers</h3>
          <p>
            Sarawak RM 8 · Sabah &amp; Labuan RM 14 · Peninsular RM 18 · Free shipping on orders RM 250+.<br>
            First-order voucher: <strong>WELCOME10</strong> (RM 10 off RM 80+).
          </p>
        </div>
      </div>
      <div class="footer-bottom">
        <span>&copy; <?= date('Y') ?> Craftawak · Kuching, Sarawak · <?= DB_MODE === 'mysql' ? 'MariaDB Connected' : 'Demo Store Mode' ?></span>
        <span>90% direct artisan payout · PDO SQL, CSRF, Bcrypt &amp; RBAC secured</span>
      </div>
    </div>
  </footer>

  <!-- Native modal dialog with light-dismiss (closedby="any" + JS fallback) -->
  <dialog id="our-story-dialog" closedby="any" aria-labelledby="story-dialog-title">
    <div class="dialog__header">
      <h2 id="story-dialog-title">Our story</h2>
      <form method="dialog" style="margin:0;">
        <button type="submit" class="dialog__close" aria-label="Close dialog">
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
      </form>
    </div>
    <div class="dialog__body">
      <p style="margin-top:0;">
        <strong>Craftawak</strong> brings heirloom Sarawakian handicrafts directly from verified longhouse looms, timber studios, bead ateliers, and rattan weaving collectives across Sarawak to collectors throughout Malaysia.
      </p>
      <p>
        Every completed order returns <strong>90% directly to the maker</strong>, preserving traditional Iban Pua Kumbu ikat weaving, Orang Ulu and Bidayuh seed-bead artistry, Kenyah woodcarving, and Penan rattan craft.
      </p>
      <p style="margin-bottom:0;color:var(--muted);font-size:0.9rem;">
        Orders of RM 250 or more enjoy complimentary nationwide delivery. First-time members can also apply code <strong>WELCOME10</strong> at checkout for RM 10 off orders RM 80+.
      </p>
    </div>
    <div class="dialog__footer">
      <a href="catalog.php" class="btn btn--primary btn--sm">Explore the collection</a>
      <form method="dialog" style="margin:0;">
        <button type="submit" class="btn btn--ghost btn--sm">Close</button>
      </form>
    </div>
  </dialog>

  <div id="app-toast" class="toast" role="status" aria-live="polite"></div>
  <script src="assets/js/app.js?v=2"></script>
  <?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
