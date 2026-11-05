<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$uid = user_id();

// ---- Edit mode: ?id=123 (owner only) ----
$editId = (int)query('id');
$existing = null;
$existingImages = array();
if ($editId > 0) {
    $existing = db_one("SELECT * FROM properties WHERE id = ? AND user_id = ?", 'ii', array($editId, $uid));
    if (!$existing) {
        flash('That listing was not found.', 'error');
        redirect('my-properties.php');
    }
    foreach (db_all("SELECT id, image_path FROM property_images WHERE property_id = ? ORDER BY id", 'i', array($editId)) as $img) {
        if (image_src($img['image_path']) !== '') {
            $existingImages[] = $img;
        }
    }
}
$isEdit = $existing !== null;

$old = $isEdit ? array(
    'title'         => $existing['title'],
    'listing_type'  => $existing['listing_type'],
    'property_type' => $existing['property_type'],
    'price'         => rtrim(rtrim((string)$existing['price'], '0'), '.'),
    'area_sqft'     => (float)$existing['area_sqft'] > 0 ? rtrim(rtrim((string)$existing['area_sqft'], '0'), '.') : '',
    'bedrooms'      => (string)(int)$existing['bedrooms'],
    'bathrooms'     => (string)(int)$existing['bathrooms'],
    'location'      => $existing['location'],
    'city'          => $existing['city'],
    'state'         => $existing['state'],
    'description'   => $existing['description'],
) : array(
    'title' => '', 'listing_type' => 'Sale', 'property_type' => 'Apartment', 'price' => '', 'area_sqft' => '',
    'bedrooms' => '2', 'bathrooms' => '1', 'location' => '', 'city' => '', 'state' => '', 'description' => '',
);
$errors = array();

// ---- Save ----
if (is_post()) {
    csrf_check();
    foreach ($old as $k => $v) {
        $old[$k] = post($k, $v);
    }

    $price = (float)$old['price'];
    $area  = (float)$old['area_sqft'];
    $beds  = (int)$old['bedrooms'];
    $baths = (int)$old['bathrooms'];
    $noRooms = ($old['property_type'] === 'Plot');
    if ($noRooms) { $beds = 0; $baths = 0; }

    if (strlen($old['title']) < 5 || strlen($old['title']) > 200)    { $errors['title'] = 'Give your listing a title (5–200 characters).'; }
    if (!in_array($old['listing_type'], LISTING_TYPES, true))        { $errors['listing_type'] = 'Choose Sale or Rent.'; }
    if (!in_array($old['property_type'], PROPERTY_TYPES, true))      { $errors['property_type'] = 'Choose a property type.'; }
    if ($price <= 0 || $price > 100000000000)                        { $errors['price'] = 'Enter a valid price.'; }
    if ($area < 0 || $area > 100000000)                              { $errors['area_sqft'] = 'Enter a valid area.'; }
    if ($beds < 0 || $beds > 50 || $baths < 0 || $baths > 50)        { $errors['bedrooms'] = 'Enter a valid number of rooms.'; }
    if (strlen($old['location']) < 3 || strlen($old['location']) > 200) { $errors['location'] = 'Enter the address or locality.'; }
    if (strlen($old['city']) < 2 || strlen($old['city']) > 100)      { $errors['city'] = 'Enter the city.'; }
    if (strlen($old['state']) < 2 || strlen($old['state']) > 100)    { $errors['state'] = 'Enter the state.'; }
    if (strlen($old['description']) < 20)                            { $errors['description'] = 'Add a description of at least 20 characters.'; }
    if (strlen($old['description']) > 8000)                          { $errors['description'] = 'Keep the description under 8,000 characters.'; }

    if (!$errors) {
        if ($isEdit) {
            // Photos the owner ticked "remove" on
            $remove = (isset($_POST['remove_images']) && is_array($_POST['remove_images'])) ? $_POST['remove_images'] : array();
            foreach ($remove as $rid) {
                $row = db_one(
                    "SELECT pi.id, pi.image_path FROM property_images pi WHERE pi.id = ? AND pi.property_id = ?",
                    'ii',
                    array((int)$rid, $editId)
                );
                if ($row) {
                    if (strpos($row['image_path'], 'uploads/properties/') === 0 && strpos($row['image_path'], '..') === false && is_file(ROOT_DIR . '/' . $row['image_path'])) {
                        @unlink(ROOT_DIR . '/' . $row['image_path']);
                    }
                    db_run("DELETE FROM property_images WHERE id = ?", 'i', array((int)$row['id']));
                }
            }

            // Any edit sends the listing back to the review queue.
            $hasNote = db_has_column('properties', 'admin_note');
            $updateSql = $hasNote
                ? "UPDATE properties SET title = ?, description = ?, property_type = ?, listing_type = ?, price = ?, location = ?,
                          city = ?, state = ?, bedrooms = ?, bathrooms = ?, area_sqft = ?,
                          is_verified = 0, status = 'Available', admin_note = NULL, verified_by = NULL, verified_at = NULL
                   WHERE id = ? AND user_id = ?"
                : "UPDATE properties SET title = ?, description = ?, property_type = ?, listing_type = ?, price = ?, location = ?,
                          city = ?, state = ?, bedrooms = ?, bathrooms = ?, area_sqft = ?,
                          is_verified = 0, status = 'Available', verified_by = NULL, verified_at = NULL
                   WHERE id = ? AND user_id = ?";
            db_run(
                $updateSql,
                'ssssdsssiidii',
                array($old['title'], $old['description'], $old['property_type'], $old['listing_type'], $price, $old['location'],
                      $old['city'], $old['state'], $beds, $baths, $area, $editId, $uid)
            );
            $propertyId = $editId;
            $already = (int)db_value("SELECT COUNT(*) FROM property_images WHERE property_id = ?", 'i', array($propertyId));
        } else {
            $ok = db_run(
                "INSERT INTO properties (user_id, title, description, property_type, listing_type, price, location, city, state,
                                         bedrooms, bathrooms, area_sqft, is_verified, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'Available')",
                'issssdsssiid',
                array($uid, $old['title'], $old['description'], $old['property_type'], $old['listing_type'], $price,
                      $old['location'], $old['city'], $old['state'], $beds, $baths, $area)
            );
            if ($ok === false) {
                $errors['form'] = 'We could not save your listing. Please try again.';
            }
            $propertyId = db_insert_id();
            $already = 0;
        }
    }

    if (!$errors) {
        list($saved, $skipped) = save_property_images($propertyId, $already);
        $total = $already + $saved;

        if ($skipped > 0) {
            flash($skipped . ' photo' . ($skipped === 1 ? ' was' : 's were') . ' skipped (use JPG, PNG or WEBP under ' . MAX_IMAGE_MB . ' MB, up to ' . MAX_IMAGES . ' photos).', 'warning');
        }
        if ($total === 0) {
            flash('Tip: listings with photos get far more inquiries. You can add photos by editing the listing.', 'info');
        }
        flash($isEdit
            ? 'Listing updated and sent back for admin review.'
            : 'Listing submitted! It will appear publicly once an admin approves it.', 'success');
        redirect('my-properties.php');
    }
}

$page_title = $isEdit ? 'Edit listing' : 'List a property';
$page_desc  = 'Submit your property details and photos. Our team verifies every listing before it goes live.';
$nav = 'sell';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="index.php">Home</a><span>/</span><a href="my-properties.php">My listings</a><span>/</span><span aria-current="page"><?= $isEdit ? 'Edit' : 'New listing' ?></span></nav>
    <h1><?= $isEdit ? 'Edit your listing' : 'Tell people about your space' ?></h1>
    <p class="lead-sm"><?= $isEdit ? 'Saving changes sends this listing back to the review queue.' : 'Add the details and photos. We verify every listing before it goes public.' ?></p>
  </div>
</section>

<section class="section section-tight">
  <div class="container form-layout">

    <form method="post" action="sell-property.php<?= $isEdit ? '?id=' . (int)$editId : '' ?>" enctype="multipart/form-data" class="form form-sections" data-once>
      <?= csrf_field() ?>

      <?php if ($errors): ?>
        <div class="alert alert-error" role="alert"><?= icon('x-circle', 20) ?><span><?= e($errors['form'] ?? 'Please fix the highlighted fields and try again.') ?></span></div>
      <?php endif; ?>

      <fieldset class="form-card">
        <legend><span class="legend-num">1</span> Basics</legend>
        <label class="field">
          <span>Listing title</span>
          <input type="text" name="title" value="<?= e($old['title']) ?>" maxlength="200" required placeholder="e.g. Bright 2 BHK apartment in New Town"<?= aria_invalid($errors, 'title') ?>>
          <?= field_error($errors, 'title') ?>
        </label>
        <div class="field">
          <span>I want to</span>
          <div class="segmented segmented-lg" role="radiogroup" aria-label="Listing type">
            <label><input type="radio" name="listing_type" value="Sale"<?= $old['listing_type'] === 'Sale' ? ' checked' : '' ?>><span>Sell</span></label>
            <label><input type="radio" name="listing_type" value="Rent"<?= $old['listing_type'] === 'Rent' ? ' checked' : '' ?>><span>Rent out</span></label>
          </div>
          <?= field_error($errors, 'listing_type') ?>
        </div>
        <label class="field">
          <span>Property type</span>
          <select name="property_type" required data-rooms-toggle<?= aria_invalid($errors, 'property_type') ?>>
            <?php foreach (PROPERTY_TYPES as $t): ?>
              <option value="<?= e($t) ?>"<?= selected($old['property_type'], $t) ?>><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
          <?= field_error($errors, 'property_type') ?>
        </label>
      </fieldset>

      <fieldset class="form-card">
        <legend><span class="legend-num">2</span> Price &amp; size</legend>
        <div class="form-grid">
          <label class="field">
            <span>Price (₹) <small class="muted" data-price-preview></small></span>
            <input type="number" inputmode="decimal" name="price" min="1" step="any" value="<?= e($old['price']) ?>" required placeholder="6500000" data-price-input<?= aria_invalid($errors, 'price') ?>>
            <small class="hint">For rentals, enter the monthly rent.</small>
            <?= field_error($errors, 'price') ?>
          </label>
          <label class="field">
            <span>Area (sq. ft.)</span>
            <input type="number" inputmode="decimal" name="area_sqft" min="0" step="any" value="<?= e($old['area_sqft']) ?>" placeholder="1180"<?= aria_invalid($errors, 'area_sqft') ?>>
            <?= field_error($errors, 'area_sqft') ?>
          </label>
          <label class="field" data-rooms>
            <span>Bedrooms</span>
            <input type="number" name="bedrooms" min="0" max="50" value="<?= e($old['bedrooms']) ?>"<?= aria_invalid($errors, 'bedrooms') ?>>
            <?= field_error($errors, 'bedrooms') ?>
          </label>
          <label class="field" data-rooms>
            <span>Bathrooms</span>
            <input type="number" name="bathrooms" min="0" max="50" value="<?= e($old['bathrooms']) ?>">
          </label>
        </div>
      </fieldset>

      <fieldset class="form-card">
        <legend><span class="legend-num">3</span> Location</legend>
        <label class="field">
          <span>Address / locality</span>
          <input type="text" name="location" value="<?= e($old['location']) ?>" maxlength="200" required placeholder="Street, neighbourhood or locality"<?= aria_invalid($errors, 'location') ?>>
          <?= field_error($errors, 'location') ?>
        </label>
        <div class="form-grid">
          <label class="field">
            <span>City</span>
            <input type="text" name="city" value="<?= e($old['city']) ?>" maxlength="100" required placeholder="Kolkata"<?= aria_invalid($errors, 'city') ?>>
            <?= field_error($errors, 'city') ?>
          </label>
          <label class="field">
            <span>State</span>
            <input type="text" name="state" value="<?= e($old['state']) ?>" maxlength="100" required placeholder="West Bengal"<?= aria_invalid($errors, 'state') ?>>
            <?= field_error($errors, 'state') ?>
          </label>
        </div>
      </fieldset>

      <fieldset class="form-card">
        <legend><span class="legend-num">4</span> Description</legend>
        <label class="field">
          <span>Describe the property</span>
          <textarea name="description" rows="6" maxlength="8000" required data-counter placeholder="Facilities, amenities, floor, furnishing, nearby transport and schools…"<?= aria_invalid($errors, 'description') ?>><?= e($old['description']) ?></textarea>
          <small class="hint counter-line"><span data-counter-out>0</span> / 8000 characters</small>
          <?= field_error($errors, 'description') ?>
        </label>
      </fieldset>

      <fieldset class="form-card">
        <legend><span class="legend-num">5</span> Photos</legend>

        <?php if ($existingImages): ?>
          <p class="muted sm">Current photos &mdash; tick any you want to remove.</p>
          <div class="existing-photos">
            <?php foreach ($existingImages as $img): ?>
              <label class="existing-photo">
                <img src="<?= e(image_src($img['image_path'])) ?>" alt="">
                <input type="checkbox" name="remove_images[]" value="<?= (int)$img['id'] ?>">
                <span class="remove-tag"><?= icon('trash', 14) ?> Remove</span>
              </label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <label class="dropzone" data-dropzone>
          <?= icon('upload', 30) ?>
          <strong>Drop photos here or click to browse</strong>
          <span>JPG, PNG or WEBP &middot; up to <?= (int)MAX_IMAGES ?> photos &middot; max <?= (int)MAX_IMAGE_MB ?> MB each</span>
          <input type="file" name="images[]" id="property-images" accept="image/jpeg,image/png,image/webp" multiple
                 data-max="<?= (int)MAX_IMAGES - count($existingImages) ?>" data-max-mb="<?= (int)MAX_IMAGE_MB ?>">
        </label>
        <p class="hint" id="image-note" aria-live="polite"></p>
        <div id="image-preview" class="preview-grid"></div>
      </fieldset>

      <div class="form-actions">
        <a class="btn btn-ghost" href="my-properties.php">Cancel</a>
        <button type="submit" class="btn btn-primary btn-lg" data-loading="Saving…"><?= $isEdit ? 'Save &amp; resubmit for review' : 'Submit for verification' ?> <?= icon('arrow-right', 20) ?></button>
      </div>
    </form>

    <aside class="side-card">
      <h2 class="h4">How verification works</h2>
      <ol class="timeline">
        <li><strong>You submit</strong><span>Fill in the details and add photos.</span></li>
        <li><strong>We review</strong><span>An admin checks the information, usually within a day.</span></li>
        <li><strong>It goes live</strong><span>Approved listings appear in search and you start receiving inquiries.</span></li>
      </ol>
      <div class="notice"><?= icon('camera', 18) ?> Clear, bright photos of every room make a big difference.</div>
    </aside>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
