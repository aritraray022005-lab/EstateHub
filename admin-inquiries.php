<?php
require __DIR__ . '/includes/bootstrap.php';
require_admin();

$statuses = array('New', 'Read', 'Replied', 'Closed');

// ---- Update status ----
if (is_post()) {
    csrf_check();
    $iid = (int)post('inquiry_id');
    $status = post('status');
    if ($iid > 0 && in_array($status, $statuses, true)) {
        db_run("UPDATE inquiries SET status = ? WHERE id = ?", 'si', array($status, $iid));
        flash('Inquiry #' . $iid . ' marked as ' . strtolower($status) . '.', 'success');
    } else {
        flash('Could not update that inquiry.', 'error');
    }
    redirect(current_path());
}

// ---- Filters ----
$filter = query('status', 'all');
if ($filter !== 'all' && !in_array($filter, $statuses, true)) { $filter = 'all'; }
$q = query('q');
$pageNo = max(1, (int)query('page', '1'));

$counts = array('all' => 0);
foreach ($statuses as $s) { $counts[$s] = 0; }
foreach (db_all("SELECT status, COUNT(*) AS c FROM inquiries GROUP BY status") as $r) {
    $counts[$r['status']] = (int)$r['c'];
    $counts['all'] += (int)$r['c'];
}

$where = array('1 = 1');
$types = '';
$params = array();
if ($filter !== 'all') { $where[] = "i.status = ?"; $types .= 's'; $params[] = $filter; }
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $hasContact = db_has_column('inquiries', 'contact_name');
    if ($hasContact) {
        $where[] = "(p.title LIKE ? OR i.contact_name LIKE ? OR i.contact_email LIKE ? OR i.message LIKE ?)";
        for ($k = 0; $k < 4; $k++) { $params[] = $like; }
        $types .= 'ssss';
    } else {
        $where[] = "(p.title LIKE ? OR sender.name LIKE ? OR sender.email LIKE ? OR i.message LIKE ?)";
        for ($k = 0; $k < 4; $k++) { $params[] = $like; }
        $types .= 'ssss';
    }
}
$whereSql = implode(' AND ', $where);

$total = (int)db_value(
    "SELECT COUNT(*) FROM inquiries i LEFT JOIN properties p ON p.id = i.property_id WHERE $whereSql",
    $types,
    $params
);
list($pageNo, $pages, $offset) = paginate($total, 12, $pageNo);

$rows = db_all(
    "SELECT i.*, p.title AS property_title, p.price, p.location, p.city,
            sender.name AS sender_name, sender.email AS sender_email,
            owner.name AS owner_name, owner.email AS owner_email, owner.phone AS owner_phone
     FROM inquiries i
     LEFT JOIN properties p ON p.id = i.property_id
     LEFT JOIN users sender ON sender.id = i.user_id
     LEFT JOIN users owner ON owner.id = p.user_id
     WHERE $whereSql
     ORDER BY (i.status = 'New') DESC, i.id DESC
     LIMIT ? OFFSET ?",
    $types . 'ii',
    array_merge($params, array(12, $offset))
);

$page_title = 'Inquiries';
$admin_nav = 'inquiries';
require __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-head">
  <div>
    <h1>Inquiries</h1>
    <p class="muted">Every message sent to property owners, with the contact details the sender provided.</p>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <div class="tabs tabs-compact" role="tablist">
      <?php foreach (array_merge(array('all'), $statuses) as $key): ?>
        <a role="tab" class="tab<?= $filter === $key ? ' is-active' : '' ?>" aria-selected="<?= $filter === $key ? 'true' : 'false' ?>"
           href="admin-inquiries.php?status=<?= e($key) ?><?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>"><?= $key === 'all' ? 'All' : e($key) ?> <span class="tab-count"><?= (int)$counts[$key] ?></span></a>
      <?php endforeach; ?>
    </div>
    <form method="get" action="admin-inquiries.php" class="search-mini" role="search">
      <input type="hidden" name="status" value="<?= e($filter) ?>">
      <?= icon('search', 18) ?>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search property, sender, message…" aria-label="Search inquiries">
    </form>
  </div>

  <?php if (!$rows): ?>
    <div class="empty empty-flat">
      <span class="empty-icon"><?= icon('inbox', 30) ?></span>
      <h3>No inquiries found</h3>
      <p><?= ($q !== '' || $filter !== 'all') ? 'Try a different filter or search term.' : 'Inquiries from interested buyers and tenants will appear here.' ?></p>
    </div>
  <?php else: ?>
    <div class="table-scroll">
      <table class="data-table stack-table">
        <thead>
          <tr><th>Property</th><th>From</th><th>Owner</th><th>Message</th><th>Received</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
            $cName  = (string)($r['contact_name'] ?? '');
            $cEmail = (string)($r['contact_email'] ?? '');
            $cPhone = (string)($r['contact_phone'] ?? '');
            $name   = $cName !== '' ? $cName : (!empty($r['sender_name']) ? $r['sender_name'] : 'User #' . $r['user_id']);
            $email  = $cEmail !== '' ? $cEmail : (!empty($r['sender_email']) ? $r['sender_email'] : '');
        ?>
          <tr>
            <td data-label="Property">
              <a class="cell-title" href="admin-property-review.php?id=<?= (int)$r['property_id'] ?>"><?= e($r['property_title'] ?: 'Property #' . $r['property_id']) ?></a>
              <small class="muted"><?= e(inr_short($r['price'])) ?> &middot; <?= e($r['city']) ?></small>
            </td>
            <td data-label="From"><span class="cell-val">
              <strong><?= e($name) ?></strong>
              <?php if ($email !== ''): ?><small class="muted"><?= e($email) ?></small><?php endif; ?>
              <?php if ($cPhone !== ''): ?><small class="muted"><?= e($cPhone) ?></small><?php endif; ?>
            </span></td>
            <td data-label="Owner"><span class="cell-val"><?= e($r['owner_name'] ?: 'Unknown') ?><small class="muted"><?= e($r['owner_phone'] ?: $r['owner_email']) ?></small></span></td>
            <td data-label="Message" class="cell-message"><?= e(str_cut($r['message'], 160)) ?><?= strlen($r['message']) > 160 ? '…' : '' ?></td>
            <td data-label="Received"><span class="cell-val"><?= e(fmt_date($r['created_at'])) ?><small class="muted"><?= e(date('h:i A', strtotime($r['created_at']))) ?></small></span></td>
            <td data-label="Status">
              <form method="post" action="<?= e(current_path()) ?>" class="status-form">
                <?= csrf_field() ?><input type="hidden" name="inquiry_id" value="<?= (int)$r['id'] ?>">
                <select name="status" data-autosubmit aria-label="Inquiry status">
                  <?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>"<?= selected($r['status'], $s) ?>><?= e($s) ?></option><?php endforeach; ?>
                </select>
                <button class="btn btn-secondary btn-sm nojs-only" type="submit">Save</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="panel-foot">
      <span class="muted"><?= number_format($total) ?> inquir<?= $total === 1 ? 'y' : 'ies' ?></span>
      <?= pagination_html($pageNo, $pages, array('status' => $filter === 'all' ? '' : $filter, 'q' => $q)) ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>
