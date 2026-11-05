<?php
/**
 * Public site header. Set before including:
 *   $page_title (string)  $page_desc (string, optional)  $nav (home|buy|rent|sell|'')  $body_class (optional)
 */
$page_title = $page_title ?? APP_NAME;
$page_desc  = $page_desc ?? 'Find verified homes, apartments, plots and commercial spaces. List your property and connect directly with buyers and tenants.';
$nav        = $nav ?? '';
$body_class = $body_class ?? '';
$uid        = user_id();
$uname      = $_SESSION['user_name'] ?? '';
$newCount   = $uid ? new_inquiry_count() : 0;
$cssVer     = (int)@filemtime(ROOT_DIR . '/assets/style.css');
$jsVer      = (int)@filemtime(ROOT_DIR . '/assets/main.js');
$flashes    = get_flashes();
$flashIcons = array('success' => 'check-circle', 'error' => 'x-circle', 'warning' => 'alert', 'info' => 'info');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($page_title) ?><?= $page_title === APP_NAME ? '' : ' | ' . e(APP_NAME) ?></title>
<meta name="description" content="<?= e($page_desc) ?>">
<meta property="og:title" content="<?= e($page_title) ?>">
<meta property="og:description" content="<?= e($page_desc) ?>">
<meta property="og:type" content="website">
<meta name="theme-color" content="#2f5bea">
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
<body class="<?= e($body_class) ?>">
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="index.php" aria-label="<?= e(APP_NAME) ?> home">
      <span class="brand-mark"><?= icon('home', 18) ?></span>
      <span class="brand-name"><?= e(APP_NAME) ?></span>
    </a>

    <div class="nav-panel" id="nav-panel">
      <nav class="nav-links" aria-label="Main">
        <a href="index.php"<?= $nav === 'home' ? ' class="is-active" aria-current="page"' : '' ?>>Home</a>
        <a href="properties.php?listing=Sale"<?= $nav === 'buy' ? ' class="is-active" aria-current="page"' : '' ?>>Buy</a>
        <a href="properties.php?listing=Rent"<?= $nav === 'rent' ? ' class="is-active" aria-current="page"' : '' ?>>Rent</a>
        <a href="sell-property.php"<?= $nav === 'sell' ? ' class="is-active" aria-current="page"' : '' ?>>Sell</a>
      </nav>

      <div class="nav-actions">
        <?php if ($uid): ?>
          <details class="user-menu">
            <summary>
              <span class="avatar avatar-sm"><?= e(initial($uname)) ?></span>
              <span class="user-name"><?= e($uname) ?></span>
              <?php if ($newCount > 0): ?><span class="dot-badge" title="<?= (int)$newCount ?> new inquiries"><?= (int)$newCount ?></span><?php endif; ?>
              <?= icon('chevron-down', 16, 'chev') ?>
            </summary>
            <div class="user-menu-panel">
              <a href="my-properties.php"><?= icon('building', 18) ?> My listings</a>
              <a href="my-inquiries.php"><?= icon('inbox', 18) ?> Inquiries
                <?php if ($newCount > 0): ?><span class="count-pill"><?= (int)$newCount ?> new</span><?php endif; ?></a>
              <a href="sell-property.php"><?= icon('plus', 18) ?> List a property</a>
              <form action="logout.php" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="menu-logout"><?= icon('logout', 18) ?> Log out</button>
              </form>
            </div>
          </details>
        <?php else: ?>
          <a class="btn btn-ghost" href="login.php">Log in</a>
          <a class="btn btn-primary" href="register.php">Sign up</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="header-tools">
      <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch colour theme">
        <span class="only-light"><?= icon('moon', 20) ?></span>
        <span class="only-dark"><?= icon('sun', 20) ?></span>
      </button>
      <button type="button" class="icon-btn nav-toggle" data-nav-toggle aria-controls="nav-panel" aria-expanded="false" aria-label="Open menu">
        <span class="when-closed"><?= icon('menu', 22) ?></span>
        <span class="when-open"><?= icon('x', 22) ?></span>
      </button>
    </div>
  </div>
</header>

<?php if ($flashes): ?>
  <div class="container flash-stack" role="region" aria-label="Notifications">
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f[0]) ?>" role="<?= $f[0] === 'error' ? 'alert' : 'status' ?>">
        <?= icon($flashIcons[$f[0]] ?? 'info', 20) ?>
        <span><?= e($f[1]) ?></span>
        <button type="button" class="alert-close" data-dismiss aria-label="Dismiss"><?= icon('x', 16) ?></button>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<main id="main">
