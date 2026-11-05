<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$uid = user_id();

// ---- Actions: delete / change availability ----
if (is_post()) {
    csrf_check();
    $pid    = (int)post('property_id');
    $action = post('action');
    $p = db_one("SELECT * FROM properties WHERE id = ? AND user_id = ?", 'ii', array($pid, $uid));

    if (!$p) {
        flash('Listing not found.', 'error');
    } elseif ($action === 'delete') {
        delete_property_files($pid);
        db_run("DELETE FROM properties WHERE id = ? AND user_id = ?", 'ii', array($pid, $uid));
        flash('Your listing was deleted.', 'info');
    } elseif ($action === 'close' && (int)$p['is_verified'] === 1) {
        $newStatus = $p['listing_type'] === 'Rent' ? 'Rented' : 'Sold';
        db_run("UPDATE properties SET status = ? WHERE id = ? AND user_id = ?", 'sii', array($newStatus, $pid, $uid));
        flash('Marked as ' . strtolower($newStatus) . '. It no longer appears in search.', 'success');
    } elseif ($action === 'reopen' && (int)$p['is_verified'] === 1) {
        db_run("UPDATE properties SET status = 'Available' WHERE id = ? AND user_id = ?", 'ii', array($pid, $uid));
        flash('Your listing is live again.', 'success');
    } else {
        flash('That action is not available for this listing.', 'warning');
    }
    redirect('my-properties.php');
}

// ---- Load listings ----
$items = db_all(
    "SELECT p.*, " . cover_sql() . ",
            (SELECT COUNT(*) FROM inquiries i WHERE i.property_id = p.id) AS inquiry_count,
            (SELECT COUNT(*) FROM inquiries i WHERE i.property_id = p.id AND i.status = 'New') AS new_count
     FROM properties p WHERE p.user_id = ? ORDER BY p.id DESC",
    'i',
    array($uid)
);

$stat = array('total' => count($items), 'live' => 0, 'pending' => 0, 'inquiries' => 0);
foreach ($items as $it) {
    $s = listing_state($it);
    if ($s === 'live') { $stat['live']++; }
    if ($s === 'pending') { $stat['pending']++; }
    $stat['inquiries'] += (int)$it['inquiry_count'];
}

$page_title = 'My listings';
$nav = '';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
  <div class="container head-row">
    <div>
      <nav class="breadcrumb" aria-label="Breadcrumb"><a href="index.php">Home</a><span>/</span><span aria-current="page">My listings</span></nav>
      <h1>My listings</h1>
      <p class="lead-sm">Track review status, edit details and manage availability.</p>
    </div>
    <a class="btn btn-primary btn-lg" href="sell-property.php"><?= icon('plus', 20) ?> New listing</a>
  </div>
</section>

<section class="section section-tight">
  <div class="container">

    <div class="stat-row">
      <div class="stat"><span>Total listings</span><strong><?= $stat['total'] ?></strong></div>
      <div class="stat"><span>Live</span><strong><?= $stat['live'] ?></strong></div>
      <div class="stat"><span>Pending review</span><strong><?= $stat['pending'] ?></strong></div>
      <div class="stat"><span>Inquiries received</span><strong><?= $stat['inquiries'] ?></strong></div>
    </div>

    <?php if (!$items): ?>
      <div class="empty">
        <span class="empty-icon"><?= icon('building', 32) ?></span>
        <h3>You haven&rsquo;t listed anything yet</h3>
        <p>Ready to sell or rent out a property? Add the details and photos and we&rsquo;ll verify it.</p>
        <a class="btn btn-primary" href="sell-property.php"><?= icon('plus', 18) ?> List a property</a>
      </div>
    <?php else: ?>
      <div class="manage-list">
        <?php foreach ($items as $p):
            $state = listing_state($p);
            $cover = image_src($p['cover_image'] ?? '');
            $view  = 'property-details.php?id=' . (int)$p['id'];
        ?>
          <article class="manage-card">
            <a class="manage-thumb" href="<?= e($view) ?>" tabindex="-1" aria-hidden="true">
              <?php if ($cover): ?><img src="<?= e($cover) ?>" alt="" loading="lazy"><?php else: ?><?= icon('building', 32) ?><?php endif; ?>
            </a>

            <div class="manage-main">
              <div class="badge-row">
                <?= state_badge($state) ?>
                <span class="badge badge-neutral">For <?= e($p['listing_type']) ?></span>
                <span class="badge badge-neutral"><?= e($p['property_type']) ?></span>
              </div>
              <h3><a href="<?= e($view) ?>"><?= e($p['title']) ?></a></h3>
              <p class="card-loc"><?= icon('pin', 16) ?> <span><?= e($p['location'] . ', ' . $p['city']) ?></span></p>
              <p class="price-line"><?= price_html($p, false) ?></p>
              <div class="manage-meta">
                <a href="my-inquiries.php?tab=received&amp;property=<?= (int)$p['id'] ?>"><?= icon('inbox', 16) ?> <?= (int)$p['inquiry_count'] ?> inquir<?= (int)$p['inquiry_count'] === 1 ? 'y' : 'ies' ?><?php if ((int)$p['new_count'] > 0): ?> <span class="count-pill"><?= (int)$p['new_count'] ?> new</span><?php endif; ?></a>
                <span><?= icon('clock', 16) ?> Submitted <?= e(fmt_date($p['created_at'])) ?></span>
              </div>
              <?php if ($state === 'rejected'): ?>
                <div class="note note-danger"><?= icon('x-circle', 18) ?><span><strong>Rejected.</strong> <?= !empty($p['admin_note']) ? e($p['admin_note']) : 'Please review the details and resubmit.' ?> Edit the listing to fix this and resubmit.</span></div>
              <?php elseif ($state === 'pending'): ?>
                <div class="note note-warning"><?= icon('clock', 18) ?><span>Waiting for admin review. It will go live once approved.</span></div>
              <?php endif; ?>
            </div>

            <div class="manage-actions">
              <a class="btn btn-secondary btn-sm" href="<?= e($view) ?>"><?= icon('eye', 16) ?> View</a>
              <a class="btn btn-secondary btn-sm" href="sell-property.php?id=<?= (int)$p['id'] ?>"><?= icon('edit', 16) ?> Edit</a>

              <?php if ($state === 'live'): ?>
                <form method="post" action="my-properties.php" data-confirm="Mark this listing as <?= $p['listing_type'] === 'Rent' ? 'rented' : 'sold' ?>? It will be removed from public search.">
                  <?= csrf_field() ?><input type="hidden" name="property_id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="close">
                  <button class="btn btn-secondary btn-sm" type="submit"><?= icon('check', 16) ?> Mark <?= $p['listing_type'] === 'Rent' ? 'rented' : 'sold' ?></button>
                </form>
              <?php elseif ($state === 'sold' || $state === 'rented'): ?>
                <form method="post" action="my-properties.php">
                  <?= csrf_field() ?><input type="hidden" name="property_id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="reopen">
                  <button class="btn btn-secondary btn-sm" type="submit">Relist</button>
                </form>
              <?php endif; ?>

              <form method="post" action="my-properties.php" data-confirm="Delete &ldquo;<?= e($p['title']) ?>&rdquo;? This also removes its photos and inquiries and cannot be undone." data-confirm-danger>
                <?= csrf_field() ?><input type="hidden" name="property_id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="delete">
                <button class="btn btn-danger-ghost btn-sm" type="submit"><?= icon('trash', 16) ?> Delete</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
