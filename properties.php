<?php
require __DIR__ . '/includes/bootstrap.php';

// ---- Read & validate filters ----
$q       = query('q');
$listing = query('listing');
$type    = query('type');
$beds    = (int)query('beds');
$min     = query('min') !== '' ? max(0, (float)query('min')) : null;
$max     = query('max') !== '' ? max(0, (float)query('max')) : null;
$sort    = query('sort', 'newest');
$pageNo  = max(1, (int)query('page', '1'));

if (!in_array($listing, LISTING_TYPES, true)) { $listing = ''; }
if (!in_array($type, PROPERTY_TYPES, true))   { $type = ''; }
if ($beds < 0 || $beds > 6)                   { $beds = 0; }

$orders = array(
    'newest'     => 'p.id DESC',
    'price_asc'  => 'p.price ASC, p.id DESC',
    'price_desc' => 'p.price DESC, p.id DESC',
    'area_desc'  => 'p.area_sqft DESC, p.id DESC',
);
if (!isset($orders[$sort])) { $sort = 'newest'; }

// ---- Build the query ----
$where  = array("p.is_verified = 1", "p.status = 'Available'");
$types  = '';
$params = array();

if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = "(p.title LIKE ? OR p.location LIKE ? OR p.city LIKE ? OR p.state LIKE ? OR p.description LIKE ?)";
    for ($i = 0; $i < 5; $i++) { $params[] = $like; }
    $types .= 'sssss';
}
if ($listing !== '') { $where[] = "p.listing_type = ?"; $params[] = $listing; $types .= 's'; }
if ($type !== '')    { $where[] = "p.property_type = ?"; $params[] = $type;    $types .= 's'; }
if ($beds > 0)       { $where[] = "p.bedrooms >= ?";     $params[] = $beds;    $types .= 'i'; }
if ($min !== null && $min > 0) { $where[] = "p.price >= ?"; $params[] = $min; $types .= 'd'; }
if ($max !== null && $max > 0) { $where[] = "p.price <= ?"; $params[] = $max; $types .= 'd'; }
$whereSql = implode(' AND ', $where);

$total = (int)db_value("SELECT COUNT(*) FROM properties p WHERE $whereSql", $types, $params);
list($pageNo, $pages, $offset) = paginate($total, PER_PAGE, $pageNo);

$rows = db_all(
    "SELECT p.*, " . cover_sql() . " FROM properties p WHERE $whereSql ORDER BY {$orders[$sort]} LIMIT ? OFFSET ?",
    $types . 'ii',
    array_merge($params, array(PER_PAGE, $offset))
);

$hasFilters = ($q !== '' || $listing !== '' || $type !== '' || $beds > 0 || ($min !== null && $min > 0) || ($max !== null && $max > 0));
$urlParams = array(
    'q' => $q, 'listing' => $listing, 'type' => $type, 'beds' => $beds ?: '',
    'min' => ($min !== null && $min > 0) ? $min : '', 'max' => ($max !== null && $max > 0) ? $max : '',
    'sort' => $sort === 'newest' ? '' : $sort,
);

// ---- Page chrome ----
$heading = 'Verified properties';
if ($listing === 'Sale') { $heading = 'Properties for sale'; }
if ($listing === 'Rent') { $heading = 'Properties for rent'; }
$page_title = $heading;
$page_desc  = 'Browse admin-verified ' . strtolower($heading) . '. Filter by city, budget, bedrooms and property type.';
$nav = $listing === 'Sale' ? 'buy' : ($listing === 'Rent' ? 'rent' : '');
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="index.php">Home</a><span>/</span><span aria-current="page">Properties</span></nav>
    <h1><?= e($heading) ?></h1>
    <p class="lead-sm">Every listing below has been reviewed by our team.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="container">
    <details class="filter-card" id="filters" open>
      <summary class="filter-toggle"><?= icon('filter', 18) ?> Filters <?php if ($hasFilters): ?><span class="count-pill">active</span><?php endif; ?><?= icon('chevron-down', 18, 'chev') ?></summary>
      <form class="filters" method="get" action="properties.php">
        <label class="field field-wide">
          <span>Location or keyword</span>
          <input type="search" name="q" value="<?= e($q) ?>" placeholder="City, locality, project name">
        </label>
        <label class="field">
          <span>Looking to</span>
          <select name="listing">
            <option value="">Buy or rent</option>
            <option value="Sale"<?= $listing === 'Sale' ? ' selected' : '' ?>>Buy</option>
            <option value="Rent"<?= $listing === 'Rent' ? ' selected' : '' ?>>Rent</option>
          </select>
        </label>
        <label class="field">
          <span>Property type</span>
          <select name="type">
            <option value="">All types</option>
            <?php foreach (PROPERTY_TYPES as $t): ?>
              <option value="<?= e($t) ?>"<?= $type === $t ? ' selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">
          <span>Bedrooms</span>
          <select name="beds">
            <option value="0">Any</option>
            <?php for ($b = 1; $b <= 5; $b++): ?>
              <option value="<?= $b ?>"<?= $beds === $b ? ' selected' : '' ?>><?= $b ?>+ BHK</option>
            <?php endfor; ?>
          </select>
        </label>
        <label class="field">
          <span>Min price (₹)</span>
          <input type="number" inputmode="numeric" min="0" step="any" name="min" value="<?= ($min !== null && $min > 0) ? e($min) : '' ?>" placeholder="No min">
        </label>
        <label class="field">
          <span>Max price (₹)</span>
          <input type="number" inputmode="numeric" min="0" step="any" name="max" value="<?= ($max !== null && $max > 0) ? e($max) : '' ?>" placeholder="No max">
        </label>
        <label class="field">
          <span>Sort by</span>
          <select name="sort" data-autosubmit>
            <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Newest first</option>
            <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>>Price: low to high</option>
            <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>>Price: high to low</option>
            <option value="area_desc"<?= $sort === 'area_desc' ? ' selected' : '' ?>>Largest area</option>
          </select>
        </label>
        <div class="filter-actions">
          <button class="btn btn-primary" type="submit"><?= icon('search', 18) ?> Search</button>
          <?php if ($hasFilters || $sort !== 'newest'): ?><a class="btn btn-ghost" href="properties.php">Reset</a><?php endif; ?>
        </div>
      </form>
    </details>

    <div class="results-head">
      <h2><?= number_format($total) ?> <?= $total === 1 ? 'property' : 'properties' ?> found</h2>
      <?php if ($pages > 1): ?><span class="muted">Page <?= $pageNo ?> of <?= $pages ?></span><?php endif; ?>
    </div>

    <?php if (!$rows): ?>
      <div class="empty">
        <span class="empty-icon"><?= icon('search', 32) ?></span>
        <h3>No properties match your search</h3>
        <p><?= $hasFilters ? 'Try widening your budget, removing a filter, or searching a nearby area.' : 'Nothing has been published yet. Check back soon, or list your own property.' ?></p>
        <div class="btn-row">
          <?php if ($hasFilters): ?><a class="btn btn-secondary" href="properties.php">Clear filters</a><?php endif; ?>
          <a class="btn btn-primary" href="sell-property.php"><?= icon('plus', 18) ?> List a property</a>
        </div>
      </div>
    <?php else: ?>
      <div class="property-grid">
        <?php foreach ($rows as $p): ?>
          <?php include __DIR__ . '/includes/property-card.php'; ?>
        <?php endforeach; ?>
      </div>
      <?= pagination_html($pageNo, $pages, $urlParams) ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
