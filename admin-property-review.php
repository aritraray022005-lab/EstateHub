<?php
require __DIR__ . '/includes/bootstrap.php';
require_admin();

$id = (int)query('id');
if ($id <= 0) {
    redirect('admin-dashboard.php');
}

$property = db_one(
    "SELECT p.*, u.name AS seller_name, u.email AS seller_email, u.phone AS seller_phone, u.created_at AS seller_since
     FROM properties p LEFT JOIN users u ON u.id = p.user_id WHERE p.id = ?",
    'i',
    array($id)
);

$reasonError = '';
$reasonOld = '';

/** After approving/rejecting, jump to the next pending listing (smooth review queue). */
function after_review_redirect($currentId)
{
    $next = (int)db_value(
        "SELECT id FROM properties WHERE is_verified = 0 AND status <> 'Rejected' AND id <> ? ORDER BY id ASC LIMIT 1",
        'i',
        array((int)$currentId)
    );
    redirect($next > 0 ? 'admin-property-review.php?id=' . $next : 'admin-dashboard.php');
}

// ---- Actions ----
if ($property && is_post()) {
    csrf_check();
    $action = post('action');

    if ($action === 'approve') {
        $hasNote = db_has_column('properties', 'admin_note');
        $sql = $hasNote
            ? "UPDATE properties SET is_verified = 1, status = 'Available', admin_note = NULL, verified_by = ?, verified_at = CURRENT_TIMESTAMP WHERE id = ?"
            : "UPDATE properties SET is_verified = 1, status = 'Available', verified_by = ?, verified_at = CURRENT_TIMESTAMP WHERE id = ?";
        $n = db_run($sql, 'ii', array(admin_id(), $id));
        if ($n !== false) {
            flash('“' . $property['title'] . '” approved and now live.', 'success');
        } else {
            flash('Could not approve that listing.', 'error');
        }
        after_review_redirect($id);
    }

    if ($action === 'reject') {
        $reasonOld = post('reason');
        if (strlen($reasonOld) < 5) {
            $reasonError = 'Give the seller a short reason (at least 5 characters).';
        } else {
            $hasNote = db_has_column('properties', 'admin_note');
            if ($hasNote) {
                db_run(
                    "UPDATE properties SET is_verified = 0, status = 'Rejected', admin_note = ?, verified_by = ?, verified_at = NULL WHERE id = ?",
                    'sii',
                    array(str_cut($reasonOld, 500), admin_id(), $id)
                );
            } else {
                db_run(
                    "UPDATE properties SET is_verified = 0, status = 'Rejected', verified_by = ?, verified_at = NULL WHERE id = ?",
                    'ii',
                    array(admin_id(), $id)
                );
            }
            flash('“' . $property['title'] . '” rejected. The seller can see your reason and resubmit.', 'info');
            after_review_redirect($id);
        }
    }

    if ($action === 'delete') {
        delete_property_files($id);
        db_run("DELETE FROM properties WHERE id = ?", 'i', array($id));
        flash('Listing #' . $id . ' was permanently deleted.', 'info');
        redirect('admin-dashboard.php');
    }
}

// ---- Photos ----
$images = array();
if ($property) {
    foreach (db_all("SELECT image_path FROM property_images WHERE property_id = ? ORDER BY id", 'i', array($id)) as $r) {
        $src = image_src($r['image_path']);
        if ($src !== '') { $images[] = $src; }
    }
    $sellerListings = (int)db_value("SELECT COUNT(*) FROM properties WHERE user_id = ?", 'i', array((int)$property['user_id']));
    $state = listing_state($property);
    $descLen = strlen(trim($property['description']));
    $checks = array(
        array(count($images) > 0, count($images) > 0 ? count($images) . ' photo' . (count($images) === 1 ? '' : 's') . ' attached' : 'No photos uploaded'),
        array($descLen >= 50, $descLen >= 50 ? 'Description is detailed enough' : 'Description is very short (' . $descLen . ' characters)'),
        array((float)$property['price'] > 0, 'Price: ' . inr($property['price']) . ($property['listing_type'] === 'Rent' ? ' / month' : '')),
        array(trim($property['location']) !== '' && trim($property['city']) !== '', 'Location: ' . $property['location'] . ', ' . $property['city']),
    );
}

$page_title = $property ? 'Review: ' . $property['title'] : 'Listing not found';
$admin_nav = 'pending';
require __DIR__ . '/includes/admin-header.php';
?>

<a class="back-link" href="admin-dashboard.php"><?= icon('arrow-left', 18) ?> Back to dashboard</a>

<?php if (!$property): ?>
  <div class="empty">
    <span class="empty-icon"><?= icon('alert', 32) ?></span>
    <h3>Listing not found</h3>
    <p>It may have been deleted by the seller or another admin.</p>
    <a class="btn btn-primary" href="admin-dashboard.php">Return to dashboard</a>
  </div>
<?php else: ?>

  <div class="admin-head">
    <div>
      <div class="badge-row">
        <?= state_badge($state) ?>
        <span class="badge badge-neutral">For <?= e($property['listing_type']) ?></span>
        <span class="badge badge-neutral"><?= e($property['property_type']) ?></span>
        <span class="muted sm">Listing #<?= (int)$property['id'] ?></span>
      </div>
      <h1><?= e($property['title']) ?></h1>
      <p class="card-loc"><?= icon('pin', 18) ?> <span><?= e($property['location'] . ', ' . $property['city'] . ', ' . $property['state']) ?></span></p>
    </div>
    <div class="detail-price"><?= price_html($property, false) ?></div>
  </div>

  <?php if ($property['status'] === 'Rejected' && !empty($property['admin_note'])): ?>
    <div class="alert alert-error"><?= icon('x-circle', 20) ?><span><strong>Previously rejected:</strong> <?= e($property['admin_note']) ?></span></div>
  <?php endif; ?>

  <div class="review-layout">
    <div class="review-main">
      <div class="panel panel-pad">
        <h2 class="h4">Photos</h2>
        <?php if ($images): ?>
          <div class="review-gallery">
            <?php foreach ($images as $src): ?>
              <a href="<?= e($src) ?>" target="_blank" rel="noopener"><img src="<?= e($src) ?>" alt="Listing photo" loading="lazy"></a>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="muted">The seller didn&rsquo;t upload any photos.</p>
        <?php endif; ?>
      </div>

      <div class="panel panel-pad">
        <h2 class="h4">Description</h2>
        <p class="prose"><?= nl2br(e($property['description'])) ?></p>
        <ul class="facts facts-inline">
          <li><strong><?= (int)$property['bedrooms'] ?></strong><span>Bedrooms</span></li>
          <li><strong><?= (int)$property['bathrooms'] ?></strong><span>Bathrooms</span></li>
          <li><strong><?= number_format((float)$property['area_sqft']) ?></strong><span>Sq. ft.</span></li>
          <li><strong><?= e($property['status']) ?></strong><span>Status</span></li>
        </ul>
      </div>

      <div class="panel panel-pad">
        <h2 class="h4">Seller</h2>
        <div class="seller">
          <span class="avatar"><?= e(initial($property['seller_name'], 'U')) ?></span>
          <div>
            <strong><?= e($property['seller_name'] ?: 'User #' . $property['user_id']) ?></strong>
            <small><?= e($property['seller_email'] ?: 'No email') ?> &middot; <?= e($property['seller_phone'] ?: 'No phone') ?></small>
            <small>Member since <?= e(fmt_date($property['seller_since'])) ?> &middot; <?= $sellerListings ?> listing<?= $sellerListings === 1 ? '' : 's' ?> in total</small>
          </div>
        </div>
        <p class="muted sm">Submitted <?= e(fmt_date($property['created_at'], true)) ?><?php if ($property['verified_at']): ?> &middot; Verified <?= e(fmt_date($property['verified_at'])) ?><?php endif; ?></p>
      </div>
    </div>

    <aside class="review-side">
      <div class="panel panel-pad sticky">
        <h2 class="h4">Review checklist</h2>
        <ul class="checklist">
          <?php foreach ($checks as $c): ?>
            <li class="<?= $c[0] ? 'ok' : 'warn' ?>"><?= icon($c[0] ? 'check-circle' : 'alert', 18) ?> <span><?= e($c[1]) ?></span></li>
          <?php endforeach; ?>
        </ul>

        <div class="review-actions">
          <?php if ($state !== 'live' && $state !== 'sold' && $state !== 'rented'): ?>
            <form method="post" action="admin-property-review.php?id=<?= (int)$id ?>" data-once>
              <?= csrf_field() ?><input type="hidden" name="action" value="approve">
              <button class="btn btn-primary btn-block btn-lg" type="submit" data-loading="Approving…"><?= icon('check', 20) ?> Approve &amp; publish</button>
            </form>
          <?php else: ?>
            <a class="btn btn-secondary btn-block" href="property-details.php?id=<?= (int)$id ?>" target="_blank" rel="noopener"><?= icon('external', 18) ?> View on public site</a>
          <?php endif; ?>

          <?php if ($state !== 'rejected'): ?>
            <form method="post" action="admin-property-review.php?id=<?= (int)$id ?>" class="form reject-form" data-once>
              <?= csrf_field() ?><input type="hidden" name="action" value="reject">
              <label class="field">
                <span><?= $state === 'live' ? 'Unpublish &amp; reject' : 'Reject with a reason' ?></span>
                <textarea name="reason" rows="3" maxlength="500" required placeholder="e.g. Photos are missing or the price looks incorrect."<?= $reasonError ? ' aria-invalid="true"' : '' ?>><?= e($reasonOld) ?></textarea>
                <?php if ($reasonError): ?><small class="field-error"><?= icon('alert', 14) ?> <span><?= e($reasonError) ?></span></small><?php endif; ?>
                <small class="hint">The seller will see this message.</small>
              </label>
              <button class="btn btn-danger btn-block" type="submit"><?= icon('x', 18) ?> Reject listing</button>
            </form>
          <?php endif; ?>

          <form method="post" action="admin-property-review.php?id=<?= (int)$id ?>" data-confirm="Permanently delete this listing, its photos and inquiries? This cannot be undone." data-confirm-danger>
            <?= csrf_field() ?><input type="hidden" name="action" value="delete">
            <button class="btn btn-danger-ghost btn-block btn-sm" type="submit"><?= icon('trash', 16) ?> Delete permanently</button>
          </form>
        </div>
      </div>
    </aside>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>
