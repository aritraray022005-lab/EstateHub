<?php
require __DIR__ . '/includes/bootstrap.php';

$live = "p.is_verified = 1 AND p.status = 'Available'";

$featured = db_all(
    "SELECT p.*, " . cover_sql() . " FROM properties p WHERE $live ORDER BY p.id DESC LIMIT 6"
);

$typeCounts = array();
foreach (db_all("SELECT p.property_type AS t, COUNT(*) AS c FROM properties p WHERE $live GROUP BY p.property_type") as $r) {
    $typeCounts[$r['t']] = (int)$r['c'];
}

$cities = db_all(
    "SELECT p.city AS city, COUNT(*) AS c FROM properties p WHERE $live GROUP BY p.city ORDER BY c DESC, p.city LIMIT 6"
);

$typeCards = array(
    'Apartment'  => array('building', 'Apartments', 'City living, made easy'),
    'House'      => array('home', 'Independent houses', 'Space to make it yours'),
    'Villa'      => array('sparkle', 'Villas', 'Premium and private'),
    'Plot'       => array('trees', 'Plots & land', 'Build from the ground up'),
    'Commercial' => array('briefcase', 'Commercial', 'Offices, shops, showrooms'),
);

$page_title = 'Find a place that feels like home';
$nav = 'home';
$body_class = 'page-home';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <svg class="hero-skyline" viewBox="0 0 1440 220" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
    <g fill="currentColor">
      <rect x="40" y="120" width="70" height="100"/><rect x="120" y="80" width="56" height="140"/><rect x="190" y="130" width="90" height="90"/>
      <rect x="300" y="60" width="64" height="160"/><rect x="380" y="110" width="80" height="110"/><rect x="480" y="90" width="50" height="130"/>
      <rect x="560" y="140" width="100" height="80"/><rect x="680" y="50" width="70" height="170"/><rect x="770" y="100" width="60" height="120"/>
      <rect x="850" y="130" width="96" height="90"/><rect x="965" y="70" width="58" height="150"/><rect x="1040" y="115" width="84" height="105"/>
      <rect x="1140" y="85" width="66" height="135"/><rect x="1225" y="135" width="90" height="85"/><rect x="1330" y="95" width="60" height="125"/>
    </g>
  </svg>

  <div class="container hero-inner">
    <div class="hero-copy">
      <span class="eyebrow eyebrow-light"><?= icon('shield', 16) ?> Every listing is reviewed before it goes live</span>
      <h1>Find a place that <span class="text-accent">feels like home.</span></h1>
      <p class="lead">Browse verified homes, apartments, plots and commercial spaces &mdash; or list your own and hear directly from interested people.</p>
    </div>

    <form class="search-card" action="properties.php" method="get" role="search">
      <div class="segmented" role="radiogroup" aria-label="I want to">
        <label><input type="radio" name="listing" value="Sale" checked><span>Buy</span></label>
        <label><input type="radio" name="listing" value="Rent"><span>Rent</span></label>
      </div>
      <div class="search-row">
        <label class="search-field grow">
          <?= icon('pin', 20) ?>
          <span class="sr-only">City, locality or keyword</span>
          <input type="search" name="q" placeholder="City, locality or keyword" autocomplete="off">
        </label>
        <label class="search-field">
          <?= icon('building', 20) ?>
          <span class="sr-only">Property type</span>
          <select name="type">
            <option value="">All types</option>
            <?php foreach (PROPERTY_TYPES as $t): ?>
              <option value="<?= e($t) ?>"><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button class="btn btn-primary btn-lg" type="submit"><?= icon('search', 20) ?> Search</button>
      </div>
      <?php if ($cities): ?>
        <div class="quick-cities">
          <span>Popular:</span>
          <?php foreach ($cities as $c): ?>
            <a href="properties.php?q=<?= urlencode($c['city']) ?>"><?= e($c['city']) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </form>

    <ul class="trust-row">
      <li><?= icon('shield', 20) ?> Admin-verified listings</li>
      <li><?= icon('chat', 20) ?> Direct inquiries, no middlemen</li>
      <li><?= icon('tag', 20) ?> Free to list your property</li>
    </ul>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow">Browse by type</span>
        <h2>Find the right kind of space</h2>
      </div>
    </div>
    <div class="type-grid">
      <?php foreach ($typeCards as $key => $card): ?>
        <a class="type-card" href="properties.php?type=<?= urlencode($key) ?>">
          <span class="type-icon"><?= icon($card[0], 26) ?></span>
          <h3><?= e($card[1]) ?></h3>
          <p><?= e($card[2]) ?></p>
          <span class="type-count"><?= (int)($typeCounts[$key] ?? 0) ?> listing<?= (int)($typeCounts[$key] ?? 0) === 1 ? '' : 's' ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow">Featured listings</span>
        <h2>Newly verified properties</h2>
      </div>
      <a class="text-link" href="properties.php">View all properties <?= icon('arrow-right', 18) ?></a>
    </div>

    <?php if (!$featured): ?>
      <div class="empty">
        <span class="empty-icon"><?= icon('building', 32) ?></span>
        <h3>No verified listings yet</h3>
        <p>Be the first to list a property. Submit your details and photos &mdash; we&rsquo;ll review and publish it.</p>
        <a class="btn btn-primary" href="sell-property.php"><?= icon('plus', 18) ?> List a property</a>
      </div>
    <?php else: ?>
      <div class="property-grid">
        <?php foreach ($featured as $p): ?>
          <?php include __DIR__ . '/includes/property-card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head center">
      <div>
        <span class="eyebrow">How it works</span>
        <h2>From search to site visit in three steps</h2>
      </div>
    </div>
    <div class="steps">
      <div class="step">
        <span class="step-num">1</span>
        <h3>Search verified listings</h3>
        <p>Filter by city, budget, type and bedrooms. Every property you see has been checked by our team.</p>
      </div>
      <div class="step">
        <span class="step-num">2</span>
        <h3>Send an inquiry</h3>
        <p>Message the owner with your preferred contact details. No spam &mdash; only the owner sees your number.</p>
      </div>
      <div class="step">
        <span class="step-num">3</span>
        <h3>Connect &amp; visit</h3>
        <p>Owners reply by call, email or WhatsApp. Track every conversation from your inquiries page.</p>
      </div>
    </div>
  </div>
</section>

<section class="container">
  <div class="cta-band">
    <div>
      <span class="eyebrow eyebrow-light">Have a property?</span>
      <h2>Put it in front of the right people.</h2>
      <p>Create a free listing in minutes. We verify it, publish it, and you receive inquiries right in your dashboard.</p>
    </div>
    <a class="btn btn-accent btn-lg" href="sell-property.php">Start listing <?= icon('arrow-right', 20) ?></a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
