<?php
require __DIR__ . '/includes/bootstrap.php';

$next = safe_local_path(post('next', query('next')), '');
if (user_id()) {
    redirect($next !== '' ? $next : 'index.php');
}

$email = '';
$error = '';

if (is_post()) {
    csrf_check();
    $email = strtolower(post('email'));
    $password = (isset($_POST['password']) && is_string($_POST['password'])) ? $_POST['password'] : '';

    if (login_blocked('user')) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Enter your email address and password.';
    } else {
        $user = db_one("SELECT id, name, email, password FROM users WHERE email = ?", 's', array($email));
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']    = (int)$user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            login_clear('user');
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                db_run("UPDATE users SET password = ? WHERE id = ?", 'si', array(password_hash($password, PASSWORD_DEFAULT), (int)$user['id']));
            }
            $first = explode(' ', trim($user['name']));
            flash('Welcome back, ' . $first[0] . '!', 'success');
            redirect($next !== '' ? $next : 'index.php');
        }
        login_failed('user');
        $error = 'Incorrect email or password.';
    }
}

$page_title = 'Log in';
$body_class = 'page-auth';
require __DIR__ . '/includes/header.php';
?>

<section class="auth">
  <div class="auth-art">
    <div class="auth-art-inner">
      <span class="eyebrow eyebrow-light">Welcome back</span>
      <h2>Find it. List it. Connect.</h2>
      <p>Log in to manage your listings and keep track of every property inquiry in one place.</p>
      <ul class="auth-points">
        <li><?= icon('check-circle', 20) ?> Track inquiries you&rsquo;ve sent</li>
        <li><?= icon('check-circle', 20) ?> Reply to buyers and tenants</li>
        <li><?= icon('check-circle', 20) ?> See your listing&rsquo;s review status</li>
      </ul>
    </div>
  </div>

  <div class="auth-panel">
    <div class="auth-card">
      <h1>Log in</h1>
      <p class="muted">Use your EstateHub account.</p>

      <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= icon('x-circle', 20) ?><span><?= e($error) ?></span></div>
      <?php endif; ?>

      <form method="post" action="login.php" class="form" data-once>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label class="field">
          <span>Email address</span>
          <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email" autofocus placeholder="you@example.com">
        </label>
        <label class="field">
          <span>Password</span>
          <span class="input-wrap">
            <input type="password" name="password" required autocomplete="current-password" placeholder="Your password">
            <button type="button" class="input-btn" data-password-toggle aria-label="Show password"><?= icon('eye', 20) ?></button>
          </span>
        </label>
        <button class="btn btn-primary btn-block btn-lg" type="submit" data-loading="Signing in…">Log in</button>
      </form>

      <p class="switch">New to <?= e(APP_NAME) ?>? <a href="register.php<?= $next !== '' ? '?next=' . urlencode($next) : '' ?>">Create an account</a></p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
