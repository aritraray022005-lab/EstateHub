<?php
require __DIR__ . '/includes/bootstrap.php';
require_admin();

// ---- Quick approve from the list ----
if (is_post()) {
    csrf_check();
    $pid = (int)post('property_id');
    if (post('action') === 'approve' && $pid > 0) {
        $hasNote = db_has_column('properties', 'admin_note');
        $sql = $hasNote
            ? "UPDATE properties SET is_verified = 1, status = 'Available', admin_note = NULL, verified_by = ?, verified_at = CURRENT_TIMESTAMP WHERE id = ?"
            : "UPDATE properties SET is_verified = 1, status = 'Available', verified_by = ?, verified_at = CURRENT_TIMESTAMP WHERE id = ?";
        $n = db_run($sql, 'ii', array(admin_id(), $pid));
        flash($n !== false ? 'Listing #' . $pid . ' approved and now live.' : 'Could not approve that listing.', $n !== false ? 'success' : 'error');
    }
    redirect(current_path());
}

// ---- Stats ----
$s = db_one(
    "SELECT COUNT(*) AS total,
            SUM(is_verified = 0 AND status <> 'Rejected') AS pending,
            SUM(is_verified = 1) AS live,
            SUM(status = 'Rejected') AS rejected
     FROM properties"
);
$stats = array(
    'total'    => (int)($s['total'] ?? 0),
    'pending'  => (int)($s['pending'] ?? 0),
    'live'     => (int)($s['live'] ?? 0),
    'rejected' => (int)($s['rejected'] ?? 0),
);
$userCount = (int)db_value("SELECT COUNT(*) FROM users");
$inqTotal  = (int)db_value("SELECT COUNT(*) FROM inquiries");
$inqNew    = (int)db_value("SELECT COUNT(*) FROM inquiries WHERE status = 'New'");

// ---- Filtered list ----
$filter = query('filter', 'all');
if (!in_array($filter, array('all', 'pending', 'live', 'rejected'), true)) { $filter = 'all'; }
$q = query('q');
$pageNo = max(1, (int)query('page', '1'));

$where = array('1 = 1');
$types = '';
$params = array();
if ($filter === 'pending')  { $where[] = "p.is_verified = 0 AND p.status <> 'Rejected'"; }
if ($filter === 'live')     { $where[] = "p.is_verified = 1"; }
if ($filter === 'rejected') { $where[] = "p.status = 'Rejected'"; }
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = "(p.title LIKE ? OR p.city LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
    for ($i = 0; $i < 4; $i++) { $params[] = $like; }
    $types .= 'ssss';
}
$whereSql = implode(' AND ', $where);

$total = (int)db_value("SELECT COUNT(*) FROM properties p LEFT JOIN users u ON u.id = p.user_id WHERE $whereSql", $types, $params);
list($pageNo, $pages, $offset) = paginate($total, 10, $pageNo);

$rows = db_all(
    "SELECT p.*, u.name AS seller_name, u.email AS seller_email, " . cover_sql() . "
     FROM properties p LEFT JOIN users u ON u.id = p.user_id
     WHERE $whereSql
     ORDER BY (p.is_verified = 0 AND p.status <> 'Rejected') DESC, p.id DESC
     LIMIT ? OFFSET ?",
    $types . 'ii',
    array_merge($params, array(10, $offset))
);

$page_title = 'Dashboard';
$admin_nav = ($filter === 'pending') ? 'pending' : 'dashboard';
require __DIR__ . '/includes/admin-header.php';

$tabs = array(
    'all'      => array('All', $stats['total']),
    'pending'  => array('Pending', $stats['pending']),
    'live'     => array('Approved', $stats['live']),
    'rejected' => array('Rejected', $stats['rejected']),
);
?>

<div class="admin-head">
  <div>
    <h1>Dashboard</h1>
    <p class="muted">Review submissions before they go public. Pending listings are shown first.</p>
  </div>
  <?php if ($stats['pending'] > 0): ?>
    <a class="btn btn-primary" href="admin-dashboard.php?filter=pending"><?= icon('clock', 18) ?> Review <?= $stats['pending'] ?> pending</a>
  <?php endif; ?>
</div>

<div class="stat-row stat-row-6">
  <div class="stat"><span>Total listings</span><strong><?= $stats['total'] ?></strong></div>
  <div class="stat stat-warning"><span>Pending review</span><strong><?= $stats['pending'] ?></strong></div>
  <div class="stat stat-success"><span>Approved</span><strong><?= $stats['live'] ?></strong></div>
  <div class="stat stat-danger"><span>Rejected</span><strong><?= $stats['rejected'] ?></strong></div>
  <div class="stat"><span>Users</span><strong><?= $userCount ?></strong></div>
  <div class="stat"><span>Inquiries <?= $inqNew > 0 ? '(' . $inqNew . ' new)' : '' ?></span><strong><?= $inqTotal ?></strong></div>
</div>

<div class="panel">
  <div class="panel-head">
    <div class="tabs tabs-compact" role="tablist">
      <?php foreach ($tabs as $key => $t): ?>
        <a role="tab" class="tab<?= $filter === $key ? ' is-active' : '' ?>" aria-selected="<?= $filter === $key ? 'true' : 'false' ?>"
           href="admin-dashboard.php?filter=<?= e($key) ?><?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>"><?= e($t[0]) ?> <span class="tab-count"><?= $t[1] ?></span></a>
      <?php endforeach; ?>
    </div>
    <form method="get" action="admin-dashboard.php" class="search-mini" role="search">
      <input type="hidden" name="filter" value="<?= e($filter) ?>">
      <?= icon('search', 18) ?>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search title, city, seller…" aria-label="Search listings">
    </form>
  </div>

  <?php if (!$rows): ?>
    <div class="empty empty-flat">
      <span class="empty-icon"><?= icon('list', 30) ?></span>
      <h3>No listings found</h3>
      <p><?= ($q !== '' || $filter !== 'all') ? 'Try a different filter or search term.' : 'Listings submitted by users will appear here for review.' ?></p>
    </div>
  <?php else: ?>
    <div class="table-scroll">
      <table class="data-table stack-table">
        <thead>
          <tr><th>Listing</th><th>Seller</th><th>Price</th><th>Status</th><th>Submitted</th><th class="col-actions">Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $p):
            $state = listing_state($p);
            $cover = image_src($p['cover_image'] ?? '');
        ?>
          <tr>
            <td data-label="Listing">
              <div class="cell-listing">
                <span class="mini-thumb"><?php if ($cover): ?><img src="<?= e($cover) ?>" alt="" loading="lazy"><?php else: ?><?= icon('building', 20) ?><?php endif; ?></span>
                <div>
                  <a class="cell-title" href="admin-property-review.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a>
                  <small class="muted"><?= e($p['city']) ?> &middot; <?= e($p['property_type']) ?> for <?= e($p['listing_type']) ?></small>
                </div>
              </div>
            </td>
            <td data-label="Seller"><span class="cell-val"><?= e($p['seller_name'] ?: 'User #' . $p['user_id']) ?><small class="muted"><?= e($p['seller_email'] ?: '') ?></small></span></td>
            <td data-label="Price"><strong><?= e(inr_short($p['price'])) ?></strong></td>
            <td data-label="Status"><?= state_badge($state) ?></td>
            <td data-label="Submitted"><?= e(fmt_date($p['created_at'])) ?></td>
            <td data-label="Actions" class="col-actions">
              <div class="row-actions">
                <a class="btn btn-secondary btn-sm" href="admin-property-review.php?id=<?= (int)$p['id'] ?>">Review</a>
                <?php if ($state === 'pending' || $state === 'rejected'): ?>
                  <form method="post" action="<?= e(current_path()) ?>">
                    <?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="property_id" value="<?= (int)$p['id'] ?>">
                    <button class="btn btn-primary btn-sm" type="submit"><?= icon('check', 16) ?> Approve</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="panel-foot">
      <span class="muted"><?= number_format($total) ?> listing<?= $total === 1 ? '' : 's' ?></span>
      <?= pagination_html($pageNo, $pages, array('filter' => $filter === 'all' ? '' : $filter, 'q' => $q)) ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>
