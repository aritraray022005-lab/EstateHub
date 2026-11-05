<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$uid = user_id();
$statuses = array('New', 'Read', 'Replied', 'Closed');
$errors = array();
$editId = (int)query('edit');
$editOld = array();

// ---- Actions ----
if (is_post()) {
    csrf_check();
    $action = post('action');
    $iid = (int)post('inquiry_id');

    // Buyer edits their own inquiry
    if ($action === 'edit') {
        $editId = $iid;
        $editOld = array(
            'message'       => post('message'),
            'contact_name'  => post('contact_name'),
            'contact_email' => post('contact_email'),
            'contact_phone' => post('contact_phone'),
        );
        $mine = db_value("SELECT id FROM inquiries WHERE id = ? AND user_id = ?", 'ii', array($iid, $uid));
        if (!$mine) {
            flash('Inquiry not found.', 'error');
            redirect('my-inquiries.php?tab=sent');
        }
        if (strlen($editOld['message']) < 10 || strlen($editOld['message']) > 1500) { $errors['message'] = 'Message must be 10–1,500 characters.'; }
        if ($editOld['contact_name'] === '' || strlen($editOld['contact_name']) > 100) { $errors['contact_name'] = 'Enter your name.'; }
        if (!filter_var($editOld['contact_email'], FILTER_VALIDATE_EMAIL)) { $errors['contact_email'] = 'Enter a valid email.'; }
        if (!valid_phone($editOld['contact_phone'])) { $errors['contact_phone'] = 'Enter a valid phone number.'; }

        if (!$errors) {
            db_run(
                "UPDATE inquiries SET message = ?, contact_name = ?, contact_email = ?, contact_phone = ? WHERE id = ? AND user_id = ?",
                'ssssii',
                array($editOld['message'], $editOld['contact_name'], $editOld['contact_email'], $editOld['contact_phone'], $iid, $uid)
            );
            flash('Your inquiry was updated.', 'success');
            redirect('my-inquiries.php?tab=sent#inquiry-' . $iid);
        }
        $_GET['tab'] = 'sent';
    }

    // Buyer cancels their own inquiry
    elseif ($action === 'delete') {
        db_run("DELETE FROM inquiries WHERE id = ? AND user_id = ?", 'ii', array($iid, $uid));
        flash('Your inquiry was cancelled.', 'info');
        redirect('my-inquiries.php?tab=sent');
    }

    // Seller updates the status of an inquiry on one of their listings
    elseif ($action === 'status') {
        $status = post('status');
        $owned = db_value(
            "SELECT i.id FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE i.id = ? AND p.user_id = ?",
            'ii',
            array($iid, $uid)
        );
        if ($owned && in_array($status, $statuses, true)) {
            db_run("UPDATE inquiries SET status = ? WHERE id = ?", 'si', array($status, $iid));
            flash('Inquiry marked as ' . strtolower($status) . '.', 'success');
        } else {
            flash('Could not update that inquiry.', 'error');
        }
        redirect('my-inquiries.php?tab=received#inquiry-' . $iid);
    }
    else {
        redirect('my-inquiries.php');
    }
}

// ---- Counts for the tabs ----
$sentCount = (int)db_value("SELECT COUNT(*) FROM inquiries WHERE user_id = ?", 'i', array($uid));
$recvCount = (int)db_value("SELECT COUNT(*) FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE p.user_id = ?", 'i', array($uid));
$newCount  = new_inquiry_count();

$tab = query('tab', '');
if ($tab !== 'sent' && $tab !== 'received') {
    $tab = ($newCount > 0 || ($recvCount > 0 && $sentCount === 0)) ? 'received' : 'sent';
}
$propertyFilter = (int)query('property');

// ---- Load the list for the active tab ----
if ($tab === 'sent') {
    $rows = db_all(
        "SELECT i.*, p.title AS property_title, p.price, p.location, p.city, p.listing_type, p.is_verified, p.status AS prop_status,
                " . cover_sql() . ", u.name AS seller_name
         FROM inquiries i
         JOIN properties p ON p.id = i.property_id
         LEFT JOIN users u ON u.id = p.user_id
         WHERE i.user_id = ? ORDER BY i.id DESC LIMIT 200",
        'i',
        array($uid)
    );
} else {
    $sql = "SELECT i.*, p.title AS property_title, p.price, p.location, p.city, p.listing_type, p.is_verified, p.status AS prop_status,
                   " . cover_sql() . "
            FROM inquiries i
            JOIN properties p ON p.id = i.property_id
            WHERE p.user_id = ?";
    $types = 'i';
    $params = array($uid);
    if ($propertyFilter > 0) {
        $sql .= " AND p.id = ?";
        $types .= 'i';
        $params[] = $propertyFilter;
    }
    $sql .= " ORDER BY (i.status = 'New') DESC, i.id DESC LIMIT 200";
    $rows = db_all($sql, $types, $params);
}

$page_title = 'Inquiries';
$nav = '';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="index.php">Home</a><span>/</span><span aria-current="page">Inquiries</span></nav>
    <h1>Inquiries</h1>
    <p class="lead-sm">Messages you&rsquo;ve sent to owners, and messages buyers have sent about your listings.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="container narrow">

    <div class="tabs" role="tablist">
      <a role="tab" class="tab<?= $tab === 'received' ? ' is-active' : '' ?>" aria-selected="<?= $tab === 'received' ? 'true' : 'false' ?>" href="my-inquiries.php?tab=received">
        Received <span class="tab-count"><?= $recvCount ?></span><?php if ($newCount > 0): ?><span class="count-pill"><?= $newCount ?> new</span><?php endif; ?>
      </a>
      <a role="tab" class="tab<?= $tab === 'sent' ? ' is-active' : '' ?>" aria-selected="<?= $tab === 'sent' ? 'true' : 'false' ?>" href="my-inquiries.php?tab=sent">
        Sent <span class="tab-count"><?= $sentCount ?></span>
      </a>
    </div>

    <?php if ($tab === 'received' && $propertyFilter > 0): ?>
      <p class="filter-note">Showing inquiries for one listing. <a href="my-inquiries.php?tab=received">Show all</a></p>
    <?php endif; ?>

    <?php if (!$rows): ?>
      <div class="empty">
        <span class="empty-icon"><?= icon('inbox', 32) ?></span>
        <?php if ($tab === 'sent'): ?>
          <h3>You haven&rsquo;t sent any inquiries</h3>
          <p>Found a place you like? Open any verified listing and message the owner.</p>
          <a class="btn btn-primary" href="properties.php">Browse properties</a>
        <?php else: ?>
          <h3>No inquiries received yet</h3>
          <p>When someone contacts you about one of your listings, it will show up here and you&rsquo;ll see a badge in the menu.</p>
          <a class="btn btn-secondary" href="my-properties.php">View my listings</a>
        <?php endif; ?>
      </div>

    <?php elseif ($tab === 'sent'): ?>
      <div class="inquiry-list">
        <?php foreach ($rows as $r):
            $isEditing = ($editId === (int)$r['id']);
            $cover = image_src($r['cover_image'] ?? '');
            $f = $isEditing && $editOld ? $editOld : array(
                'message' => $r['message'], 'contact_name' => $r['contact_name'],
                'contact_email' => $r['contact_email'], 'contact_phone' => $r['contact_phone'],
            );
        ?>
          <article class="inquiry-card" id="inquiry-<?= (int)$r['id'] ?>">
            <div class="inquiry-property">
              <a class="mini-thumb" href="property-details.php?id=<?= (int)$r['property_id'] ?>" tabindex="-1" aria-hidden="true">
                <?php if ($cover): ?><img src="<?= e($cover) ?>" alt="" loading="lazy"><?php else: ?><?= icon('building', 22) ?><?php endif; ?>
              </a>
              <div class="grow">
                <a class="inquiry-title" href="property-details.php?id=<?= (int)$r['property_id'] ?>"><?= e($r['property_title']) ?></a>
                <p class="muted sm"><?= e($r['location'] . ', ' . $r['city']) ?> &middot; <strong><?= e(inr_short($r['price'])) ?></strong> &middot; Owner: <?= e($r['seller_name'] ?: 'Owner') ?></p>
              </div>
              <div class="inquiry-status">
                <?= inquiry_badge($r['status']) ?>
                <small class="muted"><?= e(fmt_date($r['created_at'])) ?></small>
              </div>
            </div>

            <?php if (!$isEditing): ?>
              <blockquote class="message"><?= nl2br(e($r['message'])) ?></blockquote>
              <dl class="contact-grid">
                <div><dt>Name</dt><dd><?= e($r['contact_name'] ?: '—') ?></dd></div>
                <div><dt>Email</dt><dd><?= e($r['contact_email'] ?: '—') ?></dd></div>
                <div><dt>Phone</dt><dd><?= e($r['contact_phone'] ?: '—') ?></dd></div>
              </dl>
              <div class="inquiry-actions">
                <a class="btn btn-secondary btn-sm" href="my-inquiries.php?tab=sent&amp;edit=<?= (int)$r['id'] ?>#inquiry-<?= (int)$r['id'] ?>"><?= icon('edit', 16) ?> Edit</a>
                <form method="post" action="my-inquiries.php" data-confirm="Cancel this inquiry? The owner will no longer see it." data-confirm-danger>
                  <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="inquiry_id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-danger-ghost btn-sm" type="submit"><?= icon('x', 16) ?> Cancel inquiry</button>
                </form>
              </div>
            <?php else: ?>
              <form method="post" action="my-inquiries.php?tab=sent&amp;edit=<?= (int)$r['id'] ?>" class="form edit-box" data-once>
                <?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="inquiry_id" value="<?= (int)$r['id'] ?>">
                <label class="field">
                  <span>Your message</span>
                  <textarea name="message" rows="4" maxlength="1500" required<?= aria_invalid($errors, 'message') ?>><?= e($f['message']) ?></textarea>
                  <?= field_error($errors, 'message') ?>
                </label>
                <div class="form-grid three">
                  <label class="field"><span>Name</span><input type="text" name="contact_name" value="<?= e($f['contact_name']) ?>" maxlength="100" required<?= aria_invalid($errors, 'contact_name') ?>><?= field_error($errors, 'contact_name') ?></label>
                  <label class="field"><span>Email</span><input type="email" name="contact_email" value="<?= e($f['contact_email']) ?>" maxlength="150" required<?= aria_invalid($errors, 'contact_email') ?>><?= field_error($errors, 'contact_email') ?></label>
                  <label class="field"><span>Phone</span><input type="tel" name="contact_phone" value="<?= e($f['contact_phone']) ?>" maxlength="20"<?= aria_invalid($errors, 'contact_phone') ?>><?= field_error($errors, 'contact_phone') ?></label>
                </div>
                <div class="form-actions">
                  <a class="btn btn-ghost btn-sm" href="my-inquiries.php?tab=sent#inquiry-<?= (int)$r['id'] ?>">Cancel</a>
                  <button class="btn btn-primary btn-sm" type="submit" data-loading="Saving…"><?= icon('check', 16) ?> Save changes</button>
                </div>
              </form>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>

    <?php else: ?>
      <div class="inquiry-list">
        <?php foreach ($rows as $r):
            $cover = image_src($r['cover_image'] ?? '');
            $phone = preg_replace('/[^0-9+]/', '', (string)$r['contact_phone']);
            $wa = phone_digits($r['contact_phone']);
            if (strlen($wa) === 10) { $wa = '91' . $wa; }   // assume India when no country code is given
            $mailSubject = rawurlencode('Re: ' . $r['property_title']);
        ?>
          <article class="inquiry-card<?= $r['status'] === 'New' ? ' is-new' : '' ?>" id="inquiry-<?= (int)$r['id'] ?>">
            <div class="inquiry-property">
              <span class="avatar"><?= e(initial($r['contact_name'], '?')) ?></span>
              <div class="grow">
                <strong class="inquiry-title"><?= e($r['contact_name'] ?: 'Interested buyer') ?></strong>
                <p class="muted sm">About <a href="property-details.php?id=<?= (int)$r['property_id'] ?>"><?= e($r['property_title']) ?></a> &middot; <?= e(inr_short($r['price'])) ?></p>
              </div>
              <div class="inquiry-status">
                <?= inquiry_badge($r['status']) ?>
                <small class="muted"><?= e(fmt_date($r['created_at'], true)) ?></small>
              </div>
            </div>

            <blockquote class="message"><?= nl2br(e($r['message'])) ?></blockquote>

            <div class="reply-row">
              <?php if ($r['contact_email'] !== ''): ?>
                <a class="btn btn-secondary btn-sm" href="mailto:<?= e($r['contact_email']) ?>?subject=<?= $mailSubject ?>"><?= icon('mail', 16) ?> <?= e($r['contact_email']) ?></a>
              <?php endif; ?>
              <?php if ($phone !== ''): ?>
                <a class="btn btn-secondary btn-sm" href="tel:<?= e($phone) ?>"><?= icon('phone', 16) ?> <?= e($r['contact_phone']) ?></a>
                <?php if ($wa !== ''): ?>
                  <a class="btn btn-secondary btn-sm" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('chat', 16) ?> WhatsApp</a>
                <?php endif; ?>
              <?php endif; ?>
            </div>

            <form method="post" action="my-inquiries.php" class="status-form">
              <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="inquiry_id" value="<?= (int)$r['id'] ?>">
              <label class="inline-label">
                <span>Status</span>
                <select name="status" data-autosubmit aria-label="Inquiry status">
                  <?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>"<?= selected($r['status'], $s) ?>><?= e($s) ?></option><?php endforeach; ?>
                </select>
              </label>
              <button class="btn btn-secondary btn-sm nojs-only" type="submit">Save</button>
            </form>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
