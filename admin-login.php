<?php
require __DIR__ . '/includes/bootstrap.php';

if (admin_id()) {
    redirect('admin-dashboard.php');
}

$email = '';
$error = '';

if (is_post()) {
    csrf_check();
    $email = strtolower(post('email'));
    $password = (isset($_POST['password']) && is_string($_POST['password'])) ? $_POST['password'] : '';

    if (login_blocked('admin')) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Enter your admin email and password.';
    } else {
        $admin = db_one("SELECT id, name, email, password FROM admins WHERE email = ?", 's', array($email));
        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']    = (int)$admin['id'];
            $_SESSION['admin_name']  = $admin['name'];
            $_SESSION['admin_email'] = $admin['email'];
            login_clear('admin');
            if (password_needs_rehash($admin['password'], PASSWORD_DEFAULT)) {
                db_run("UPDATE admins SET password = ? WHERE id = ?", 'si', array(password_hash($password, PASSWORD_DEFAULT), (int)$admin['id']));
            }
            redirect('admin-dashboard.php');
        }
        login_failed('admin');
        $error = 'Incorrect admin email or password.';
    }
}

$page_title = 'Admin sign in';
$body_class = 'page-auth page-admin-login';
require __DIR__ . '/includes/header.php';
?>

<section class="auth">
  <div class="auth-art auth-art-dark">
    <div class="auth-art-inner">
      <span class="eyebrow eyebrow-light"><?= icon('shield', 16) ?> Restricted access</span>
      <h2>Keep every listing clear, accurate and trustworthy.</h2>
      <p>Review submissions before they appear in public search results, and keep inquiries moving.</p>
    </div>
  </div>

  <div class="auth-panel">
    <div class="auth-card">
      <h1>Admin sign in</h1>
      <p class="muted">Sign in with your administrator credentials.</p>

      <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= icon('x-circle', 20) ?><span><?= e($error) ?></span></div>
      <?php endif; ?>

      <form method="post" action="admin-login.php" class="form" data-once>
        <?= csrf_field() ?>
        <label class="field">
          <span>Admin email</span>
          <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email" autofocus placeholder="admin@example.com">
        </label>
        <label class="field">
          <span>Password</span>
          <span class="input-wrap">
            <input type="password" name="password" required autocomplete="current-password" placeholder="Admin password">
            <button type="button" class="input-btn" data-password-toggle aria-label="Show password"><?= icon('eye', 20) ?></button>
          </span>
        </label>
        <button class="btn btn-primary btn-block btn-lg" type="submit" data-loading="Signing in…">Access dashboard</button>
      </form>
      <p class="switch"><a href="login.php"><?= icon('arrow-left', 16) ?> Back to user login</a></p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
