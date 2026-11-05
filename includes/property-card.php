<?php
/** Listing card. Expects $p (a properties row, with cover_image). */
$cover = image_src($p['cover_image'] ?? '');
$link  = 'property-details.php?id=' . (int)$p['id'];
$beds  = (int)$p['bedrooms'];
$baths = (int)$p['bathrooms'];
$area  = (float)$p['area_sqft'];
?>
<article class="property-card">
  <a class="card-media" href="<?= e($link) ?>" tabindex="-1" aria-hidden="true">
    <?php if ($cover): ?>
      <img src="<?= e($cover) ?>" alt="" loading="lazy">
    <?php else: ?>
      <span class="media-placeholder"><?= icon('building', 44) ?></span>
    <?php endif; ?>
    <span class="chip chip-listing">For <?= e($p['listing_type']) ?></span>
    <span class="chip chip-verified"><?= icon('check', 14) ?> Verified</span>
  </a>
  <div class="card-body">
    <div class="card-price"><?= price_html($p) ?></div>
    <h3 class="card-title"><a href="<?= e($link) ?>"><?= e($p['title']) ?></a></h3>
    <p class="card-loc"><?= icon('pin', 16) ?> <span><?= e($p['location'] . ', ' . $p['city']) ?></span></p>
    <ul class="card-meta">
      <?php if ($beds > 0): ?><li><?= icon('bed', 16) ?> <?= $beds ?> <span class="sr-only">bedrooms</span><span aria-hidden="true">bd</span></li><?php endif; ?>
      <?php if ($baths > 0): ?><li><?= icon('bath', 16) ?> <?= $baths ?> <span class="sr-only">bathrooms</span><span aria-hidden="true">ba</span></li><?php endif; ?>
      <?php if ($area > 0): ?><li><?= icon('area', 16) ?> <?= number_format($area) ?> sq ft</li><?php endif; ?>
      <li class="meta-type"><?= e($p['property_type']) ?></li>
    </ul>
  </div>
</article>
