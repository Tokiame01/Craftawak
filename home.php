<section class="cw-hero" aria-labelledby="cw-hero-title">
  <div class="cw-hero__copy">
    <div class="cw-location">
      <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 0 1 14 0Z"/><circle cx="12" cy="10" r="2"/></svg>
      <span>Kuching, Sarawak</span>
    </div>
    <h1 id="cw-hero-title">Sarawak,<br><em>by hand.</em></h1>
    <p>
      Discover the textures of Sarawak through woven rattan, intricate beadwork, carved wood, and Pua Kumbu textiles — with 90% direct payout to verified local artisans.
    </p>
    <div class="cw-hero__actions">
      <a class="btn btn--primary" href="#collection">Shop the collection</a>
    </div>
  </div>
  <div class="cw-hero__image">
    <img src="assets/images/crafts/hero.webp" alt="Sarawak craft collection featuring handwoven rattan basket, carved hornbill, seed beadwork and Pua Kumbu textiles" fetchpriority="high">
  </div>
</section>

<?php
$collectionHeadingTag = 'h2';
$collectionAction = 'index.php';
require __DIR__ . '/_collection.php';
?>

<section class="cw-provenance" aria-label="Artisan marketplace highlights">
  <div class="cw-provenance__intro">
    <h3>Direct from verified Sarawak workshops</h3>
    <p>Free nationwide shipping on orders RM 250+ · First-order voucher <strong>WELCOME10</strong> (RM 10 off RM 80+).</p>
  </div>
  <div class="cw-provenance__stat">
    <strong><?= count($categories) ?></strong>
    <span>Heritage disciplines</span>
  </div>
  <div class="cw-provenance__stat">
    <strong><?= (int)$catalog['total'] ?></strong>
    <span>Curated craft pieces</span>
  </div>
  <div class="cw-provenance__stat">
    <strong><?= count($artisans) ?></strong>
    <span>Verified workshops</span>
  </div>
  <div class="cw-provenance__stat">
    <strong>90%</strong>
    <span>Direct maker payout</span>
  </div>
</section>
