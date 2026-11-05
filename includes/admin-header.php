<?php
/**
 * Admin shell (top bar + sidebar). Set before including:
 *   $page_title (string)  $admin_nav (dashboard|pending|inquiries)
 * Call require_admin() in the page BEFORE including this file.
 */
$page_title = $page_title ?? 'Admin';
$admin_nav  = $admin_nav ?? 'dashboard';
$adminName  = $_SESSION['admin_name'] ?? 'Admin';
$pendingCnt = (int)db_value("SELECT COUNT(*) FROM properties WHERE is_verified = 0 AND status <> 'Rejected'");
$newInqCnt  = (int)db_value("SELECT COUNT(*) FROM inquiries WHERE status = 'New'");
$cssVer     = (int)@filemtime(ROOT_DIR . '/assets/style.css');
$jsVer      = (int)@filemtime(ROOT_DIR . '/assets/main.js');
$flashes    = get_flashes();
$flashIcons = array('success' => 'check-circle', 'error' => 'x-circle', 'warning' => 'alert', 'info' => 'info');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($page_title) ?> | <?= e(APP_NAME) ?> Admin</title>
<meta name="theme-color" content="#0b1530">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%232f5bea'/%3E%3Cpath d='M7 16 16 8l9 8v9H7z' fill='white'/%3E%3C/svg%3E">
<script>
(function () {
  var d = document.documentElement; d.className += ' js';
  try {
    var t = localStorage.getItem('eh-theme');
    if (!t && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) t = 'dark';
    if (t) d.setAttribute('data-theme', t);
  } catch (e) {}
})();
</script>
<link rel="stylesheet" href="assets/style.css?v=<?= $cssVer ?>">
<script src="assets/main.js?v=<?= $jsVer ?>" defer></script>
</head>
<body class="admin-body">
<a class="skip-link" href="#main">Skip to content</a>

<header class="admin-topbar">
  <a class="brand" href="admin-dashboard.php">
    <span class="brand-mark"><?= icon('home', 18) ?></span>
    <span class="brand-name"><?= e(APP_NAME) ?></span>
    <span class="admin-tag">Admin</span>
  </a>
  <div class="admin-topbar-right">
    <a class="btn btn-ghost btn-sm hide-sm" href="index.php" target="_blank" rel="noopener"><?= icon('external', 16) ?> View site</a>
    <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch colour theme">
      <span class="only-light"><?= icon('moon', 20) ?></span>
      <span class="only-dark"><?= icon('sun', 20) ?></span>
    </button>
    <span class="avatar avatar-sm" title="<?= e($adminName) ?>"><?= e(initial($adminName, 'A')) ?></span>
    <form action="admin-logout.php" method="post" class="inline-form">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-ghost btn-sm"><?= icon('logout', 16) ?> <span class="hide-sm">Log out</span></button>
    </form>
  </div>
</header>

<div class="admin-shell">
  <aside class="admin-sidebar">
    <nav aria-label="Admin">
      <a href="admin-dashboard.php"<?= $admin_nav === 'dashboard' ? ' class="is-active" aria-current="page"' : '' ?>><?= icon('dashboard', 18) ?> <span>Dashboard</span></a>
      <a href="admin-dashboard.php?filter=pending"<?= $admin_nav === 'pending' ? ' class="is-active" aria-current="page"' : '' ?>><?= icon('clock', 18) ?> <span>Pending</span>
        <?php if ($pendingCnt > 0): ?><span class="count-pill"><?= $pendingCnt ?></span><?php endif; ?></a>
      <a href="admin-inquiries.php"<?= $admin_nav === 'inquiries' ? ' class="is-active" aria-current="page"' : '' ?>><?= icon('inbox', 18) ?> <span>Inquiries</span>
        <?php if ($newInqCnt > 0): ?><span class="count-pill"><?= $newInqCnt ?></span><?php endif; ?></a>
    </nav>
  </aside>

  <main id="main" class="admin-main">
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f[0]) ?>" role="<?= $f[0] === 'error' ? 'alert' : 'status' ?>">
        <?= icon($flashIcons[$f[0]] ?? 'info', 20) ?>
        <span><?= e($f[1]) ?></span>
        <button type="button" class="alert-close" data-dismiss aria-label="Dismiss"><?= icon('x', 16) ?></button>
      </div>
    <?php endforeach; ?>
