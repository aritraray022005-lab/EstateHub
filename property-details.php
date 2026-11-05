<?php
require __DIR__ . '/includes/bootstrap.php';

$id = (int)query('id');
$property = null;
if ($id > 0) {
    $property = db_one(
        "SELECT p.*, u.name AS seller_name, u.created_at AS seller_since
         FROM properties p LEFT JOIN users u ON u.id = p.user_id WHERE p.id = ?",
        'i',
        array($id)
    );
}

$state   = $property ? listing_state($property) : '';
$isOwner = $property && user_id() && (int)$property['user_id'] === user_id();
$isAdmin = admin_id() > 0;
$isPublic = in_array($state, array('live', 'sold', 'rented'), true);
$canView = $property && ($isPublic || $isOwner || $isAdmin);

// ---- Prefill for the inquiry form ----
$old = array(
    'message'       => '',
    'contact_name'  => $_SESSION['user_name'] ?? '',
    'contact_email' => $_SESSION['user_email'] ?? '',
    'contact_phone' => '',
);
if (user_id()) {
    $old['contact_phone'] = (string)db_value("SELECT phone FROM users WHERE id = ?", 'i', array(user_id()));
}
$errors = array();
$duplicate = false;

// ---- Send an inquiry ----
if ($canView && is_post()) {
    csrf_check();
    require_login();

    if ($isOwner) {
        flash('This is your own listing.', 'info');
        redirect('property-details.php?id=' . $id);
    }
    if ($state !== 'live') {
        flash('This property is no longer accepting inquiries.', 'warning');
        redirect('property-details.php?id=' . $id);
    }

    $old['message']       = post('message');
    $old['contact_name']  = post('contact_name');
    $old['contact_email'] = post('contact_email');
    $old['contact_phone'] = post('contact_phone');

    if (strlen($old['message']) < 10)   { $errors['message'] = 'Please write at least 10 characters.'; }
    if (strlen($old['message']) > 1500) { $errors['message'] = 'Please keep your message under 1,500 characters.'; }
    if ($old['contact_name'] === '' || strlen($old['contact_name']) > 100) { $errors['contact_name'] = 'Enter your name.'; }
    if (!filter_var($old['contact_email'], FILTER_VALIDATE_EMAIL)) { $errors['contact_email'] = 'Enter a valid email address.'; }
    if (!valid_phone($old['contact_phone'])) { $errors['contact_phone'] = 'Enter a valid phone number.'; }

    if (!$errors) {
        $open = (int)db_value(
            "SELECT COUNT(*) FROM inquiries WHERE user_id = ? AND property_id = ? AND status <> 'Closed'",
            'ii',
            array(user_id(), $id)
        );
        if ($open > 0) {
            $duplicate = true;
        }
    }

    if (!$errors && !$duplicate) {
        $hasContact = db_has_column('inquiries', 'contact_name');
        if ($hasContact) {
            $ok = db_run(
                "INSERT INTO inquiries (user_id, property_id, message, contact_name, contact_email, contact_phone, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'New')",
                'iissss',
                array(user_id(), $id, $old['message'], $old['contact_name'], $old['contact_email'], $old['contact_phone'])
            );
        } else {
            $ok = db_run(
                "INSERT INTO inquiries (user_id, property_id, message, status)
                 VALUES (?, ?, ?, 'New')",
                'iis',
                array(user_id(), $id, $old['message'])
            );
        }
        if ($ok === false) {
            $errors['message'] = 'We could not send your inquiry. Please try again.';
        } else {
            flash('Inquiry sent! The owner will contact you using the details you provided.', 'success');
            redirect('my-inquiries.php');
        }
    }
}

// ---- Photos & related listings ----
$images = array();
$similar = array();
if ($canView) {
    foreach (db_all("SELECT image_path FROM property_images WHERE property_id = ? ORDER BY id", 'i', array($id)) as $r) {
        $src = image_src($r['image_path']);
        if ($src !== '') { $images[] = $src; }
    }
    $similar = db_all(
        "SELECT p.*, " . cover_sql() . " FROM properties p
         WHERE p.is_verified = 1 AND p.status = 'Available' AND p.city = ? AND p.id <> ?
         ORDER BY p.id DESC LIMIT 3",
        'si',
        array($property['city'], $id)
    );
}

// ---- Page chrome ----
if (!$canView) {
    http_response_code(404);
    $page_title = 'Property not found';
} else {
    $page_title = $property['title'];
    $page_desc  = str_cut(preg_replace('/\s+/', ' ', $property['description']), 155);
}
$nav = '';
$showCta = $canView && $state === 'live' && !$isOwner;
$body_class = $showCta ? 'has-mobile-cta' : '';
require __DIR__ . '/includes/header.php';
?>

<section class="section section-tight">
  <div class="container">
  <?php if (!$canView): ?>
    <div class="empty">
      <span class="empty-icon"><?= icon('lock', 32) ?></span>
      <h3>This property isn&rsquo;t available</h3>
      <p>It may have been removed, or it&rsquo;s still waiting for admin verification.</p>
      <a class="btn btn-primary" href="properties.php">Browse verified properties</a>
    </div>
  <?php else: ?>

    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="index.php">Home</a><span>/</span>
      <a href="properties.php?listing=<?= e($property['listing_type']) ?>"><?= $property['listing_type'] === 'Rent' ? 'Rent' : 'Buy' ?></a><span>/</span>
      <a href="properties.php?q=<?= urlencode($property['city']) ?>"><?= e($property['city']) ?></a>
    </nav>

    <?php if (!$isPublic): ?>
      <div class="alert alert-<?= $state === 'rejected' ? 'error' : 'warning' ?>" role="status">
        <?= icon($state === 'rejected' ? 'x-circle' : 'clock', 20) ?>
        <span>
          <?php if ($state === 'rejected'): ?>
            This listing was rejected and is not public.<?= !empty($property['admin_note']) ? ' Reason: ' . e($property['admin_note']) : '' ?>
          <?php else: ?>
            Preview &mdash; this listing is waiting for admin review and is not public yet.
          <?php endif; ?>
        </span>
      </div>
    <?php endif; ?>

    <div class="detail-layout">
      <div class="detail-main">

        <div class="gallery" data-gallery data-images="<?= e(json_encode($images)) ?>">
          <?php if ($images): ?>
            <button type="button" class="gallery-main" data-lightbox-open aria-label="Open photo viewer">
              <img src="<?= e($images[0]) ?>" alt="<?= e($property['title']) ?>" data-gallery-main>
              <span class="gallery-hint"><?= icon('image', 16) ?> <?= count($images) ?> photo<?= count($images) === 1 ? '' : 's' ?></span>
            </button>
            <?php if (count($images) > 1): ?>
              <div class="gallery-thumbs">
                <?php foreach ($images as $i => $src): ?>
                  <button type="button" class="thumb<?= $i === 0 ? ' is-active' : '' ?>" data-thumb="<?= (int)$i ?>" aria-label="Show photo <?= $i + 1 ?>">
                    <img src="<?= e($src) ?>" alt="" loading="lazy">
                  </button>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          <?php else: ?>
            <div class="gallery-main gallery-empty"><?= icon('building', 64) ?><span>No photos uploaded</span></div>
          <?php endif; ?>
        </div>

        <div class="detail-title">
          <div>
            <div class="badge-row">
              <span class="badge badge-brand">For <?= e($property['listing_type']) ?></span>
              <span class="badge badge-neutral"><?= e($property['property_type']) ?></span>
              <?php if ($isPublic): ?><span class="badge badge-success"><?= icon('check', 14) ?> Verified</span><?php endif; ?>
              <?php if ($state === 'sold' || $state === 'rented'): ?><?= state_badge($state) ?><?php endif; ?>
            </div>
            <h1><?= e($property['title']) ?></h1>
            <p class="card-loc"><?= icon('pin', 18) ?> <span><?= e($property['location'] . ', ' . $property['city'] . ', ' . $property['state']) ?></span></p>
          </div>
          <div class="detail-price"><?= price_html($property, false) ?></div>
        </div>

        <ul class="facts">
          <?php if ((int)$property['bedrooms'] > 0): ?>
            <li><?= icon('bed', 22) ?><strong><?= (int)$property['bedrooms'] ?></strong><span>Bedrooms</span></li>
          <?php endif; ?>
          <?php if ((int)$property['bathrooms'] > 0): ?>
            <li><?= icon('bath', 22) ?><strong><?= (int)$property['bathrooms'] ?></strong><span>Bathrooms</span></li>
          <?php endif; ?>
          <?php if ((float)$property['area_sqft'] > 0): ?>
            <li><?= icon('area', 22) ?><strong><?= number_format((float)$property['area_sqft']) ?></strong><span>Sq. ft.</span></li>
          <?php endif; ?>
          <li><?= icon('building', 22) ?><strong><?= e($property['property_type']) ?></strong><span>Type</span></li>
        </ul>

        <h2 class="h3">About this property</h2>
        <p class="prose"><?= nl2br(e($property['description'])) ?></p>

        <h2 class="h3">Property details</h2>
        <dl class="detail-list">
          <div><dt>Listing type</dt><dd>For <?= e($property['listing_type']) ?></dd></div>
          <div><dt>Property type</dt><dd><?= e($property['property_type']) ?></dd></div>
          <div><dt>Locality</dt><dd><?= e($property['location']) ?></dd></div>
          <div><dt>City / State</dt><dd><?= e($property['city'] . ', ' . $property['state']) ?></dd></div>
          <div><dt>Listed on</dt><dd><?= e(fmt_date($property['created_at'])) ?></dd></div>
          <div><dt>Property ID</dt><dd>#<?= (int)$property['id'] ?></dd></div>
        </dl>
      </div>

      <aside class="contact-card" id="contact">
        <div class="seller">
          <span class="avatar"><?= e(initial($property['seller_name'], 'O')) ?></span>
          <div>
            <strong><?= e($property['seller_name'] ?: 'Property owner') ?></strong>
            <small>Owner<?= $property['seller_since'] ? ' · Member since ' . e(date('M Y', strtotime($property['seller_since']))) : '' ?></small>
          </div>
        </div>

        <?php if ($state === 'sold' || $state === 'rented'): ?>
          <div class="notice"><?= icon('info', 18) ?> This property has been marked <strong><?= e($state) ?></strong> and is no longer accepting inquiries.</div>

        <?php elseif ($isOwner): ?>
          <div class="notice"><?= icon('info', 18) ?> This is your listing.</div>
          <div class="stack-sm">
            <a class="btn btn-primary btn-block" href="sell-property.php?id=<?= (int)$property['id'] ?>"><?= icon('edit', 18) ?> Edit listing</a>
            <a class="btn btn-secondary btn-block" href="my-inquiries.php?tab=received"><?= icon('inbox', 18) ?> View received inquiries</a>
          </div>

        <?php elseif ($state !== 'live'): ?>
          <div class="notice"><?= icon('lock', 18) ?> Inquiries open once this listing is approved.</div>
          <?php if ($isAdmin): ?><a class="btn btn-primary btn-block" href="admin-property-review.php?id=<?= (int)$property['id'] ?>">Open in admin review</a><?php endif; ?>

        <?php elseif (!user_id()): ?>
          <h2 class="h4">Interested in this property?</h2>
          <p class="muted">Log in to send the owner a message. Your contact details are shared only with them.</p>
          <div class="stack-sm">
            <a class="btn btn-primary btn-block" href="login.php?next=<?= urlencode(current_relative()) ?>">Log in to inquire</a>
            <a class="btn btn-secondary btn-block" href="register.php?next=<?= urlencode(current_relative()) ?>">Create a free account</a>
          </div>

        <?php else: ?>
          <h2 class="h4">Contact the owner</h2>
          <p class="muted">Your details are shared only with this owner.</p>
          <?php if ($duplicate): ?>
            <div class="alert alert-warning"><?= icon('alert', 20) ?><span>You already have an open inquiry for this property. <a href="my-inquiries.php">Edit it in My Inquiries</a>.</span></div>
          <?php endif; ?>
          <form method="post" action="property-details.php?id=<?= (int)$property['id'] ?>#contact" class="form" data-once>
            <?= csrf_field() ?>
            <label class="field">
              <span>Your message</span>
              <textarea name="message" rows="4" maxlength="1500" required<?= aria_invalid($errors, 'message') ?> placeholder="Hi, I&rsquo;m interested in this property. When can I visit?"><?= e($old['message']) ?></textarea>
              <?= field_error($errors, 'message') ?>
            </label>
            <label class="field">
              <span>Name</span>
              <input type="text" name="contact_name" value="<?= e($old['contact_name']) ?>" maxlength="100" required autocomplete="name"<?= aria_invalid($errors, 'contact_name') ?>>
              <?= field_error($errors, 'contact_name') ?>
            </label>
            <label class="field">
              <span>Email</span>
              <input type="email" name="contact_email" value="<?= e($old['contact_email']) ?>" maxlength="150" required autocomplete="email"<?= aria_invalid($errors, 'contact_email') ?>>
              <?= field_error($errors, 'contact_email') ?>
            </label>
            <label class="field">
              <span>Phone / WhatsApp <em class="optional">optional</em></span>
              <input type="tel" name="contact_phone" value="<?= e($old['contact_phone']) ?>" maxlength="20" autocomplete="tel" placeholder="+91 98765 43210"<?= aria_invalid($errors, 'contact_phone') ?>>
              <?= field_error($errors, 'contact_phone') ?>
            </label>
            <button class="btn btn-primary btn-block btn-lg" type="submit" data-loading="Sending…"><?= icon('chat', 20) ?> Send inquiry</button>
          </form>
        <?php endif; ?>
      </aside>
    </div>

    <?php if ($similar): ?>
      <div class="section-head sm-top">
        <div><span class="eyebrow">More in <?= e($property['city']) ?></span><h2>Similar properties</h2></div>
        <a class="text-link" href="properties.php?q=<?= urlencode($property['city']) ?>">See all <?= icon('arrow-right', 18) ?></a>
      </div>
      <div class="property-grid">
        <?php foreach ($similar as $p): ?>
          <?php include __DIR__ . '/includes/property-card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php endif; ?>
  </div>
</section>

<?php if ($showCta): ?>
  <div class="mobile-cta"><a class="btn btn-primary btn-lg" href="#contact"><?= icon('chat', 20) ?> Contact owner</a></div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
