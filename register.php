<?php
require __DIR__ . '/includes/bootstrap.php';

$next = safe_local_path(post('next', query('next')), '');
if (user_id()) {
    redirect($next !== '' ? $next : 'index.php');
}

$old = array('name' => '', 'email' => '', 'phone' => '');
$errors = array();

if (is_post()) {
    csrf_check();
    $old['name']  = post('name');
    $old['email'] = strtolower(post('email'));
    $old['phone'] = post('phone');
    $password = (isset($_POST['password']) && is_string($_POST['password'])) ? $_POST['password'] : '';
    $confirm  = (isset($_POST['password_confirm']) && is_string($_POST['password_confirm'])) ? $_POST['password_confirm'] : '';

    if (strlen($old['name']) < 2 || strlen($old['name']) > 100) { $errors['name'] = 'Enter your full name.'; }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) { $errors['email'] = 'Enter a valid email address.'; }
    if (!valid_phone($old['phone'])) { $errors['phone'] = 'Enter a valid phone number.'; }
    if (strlen($password) < 8)  { $errors['password'] = 'Use at least 8 characters.'; }
    if (strlen($password) > 72) { $errors['password'] = 'Use 72 characters or fewer.'; }
    if ($password !== $confirm) { $errors['password_confirm'] = 'Passwords do not match.'; }

    if (!isset($errors['email']) && db_value("SELECT id FROM users WHERE email = ?", 's', array($old['email']))) {
        $errors['email'] = 'An account with this email already exists. Try logging in.';
    }

    if (!$errors) {
        $ok = db_run(
            "INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)",
            'ssss',
            array($old['name'], $old['email'], $old['phone'], password_hash($password, PASSWORD_DEFAULT))
        );
        if ($ok === false) {
            $errors['form'] = 'We could not create your account. Please try again.';
        } else {
            $newId = db_insert_id();
            session_regenerate_id(true);
            $_SESSION['user_id']    = $newId;
            $_SESSION['user_name']  = $old['name'];
            $_SESSION['user_email'] = $old['email'];
            flash('Welcome to ' . APP_NAME . '! Your account is ready.', 'success');
            redirect($next !== '' ? $next : 'index.php');
        }
    }
}

$page_title = 'Create your account';
$body_class = 'page-auth';
require __DIR__ . '/includes/header.php';
?>

<section class="auth">
  <div class="auth-art">
    <div class="auth-art-inner">
      <span class="eyebrow eyebrow-light">Join <?= e(APP_NAME) ?></span>
      <h2>Your next chapter starts with the right space.</h2>
      <p>One free account to list properties and to inquire about properties listed by others.</p>
      <ul class="auth-points">
        <li><?= icon('check-circle', 20) ?> List a property for free</li>
        <li><?= icon('check-circle', 20) ?> Contact owners directly</li>
        <li><?= icon('check-circle', 20) ?> Your phone is shared only with owners you contact</li>
      </ul>
    </div>
  </div>

  <div class="auth-panel">
    <div class="auth-card">
      <h1>Create account</h1>
      <p class="muted">For home seekers and property owners.</p>

      <?php if (!empty($errors['form'])): ?>
        <div class="alert alert-error" role="alert"><?= icon('x-circle', 20) ?><span><?= e($errors['form']) ?></span></div>
      <?php endif; ?>

      <form method="post" action="register.php" class="form" data-once>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label class="field">
          <span>Full name</span>
          <input type="text" name="name" value="<?= e($old['name']) ?>" maxlength="100" required autocomplete="name" placeholder="Your full name"<?= aria_invalid($errors, 'name') ?>>
          <?= field_error($errors, 'name') ?>
        </label>
        <label class="field">
          <span>Email address</span>
          <input type="email" name="email" value="<?= e($old['email']) ?>" maxlength="150" required autocomplete="email" placeholder="you@example.com"<?= aria_invalid($errors, 'email') ?>>
          <?= field_error($errors, 'email') ?>
        </label>
        <label class="field">
          <span>Phone number <em class="optional">optional</em></span>
          <input type="tel" name="phone" value="<?= e($old['phone']) ?>" maxlength="20" autocomplete="tel" placeholder="+91 98765 43210"<?= aria_invalid($errors, 'phone') ?>>
          <?= field_error($errors, 'phone') ?>
        </label>
        <label class="field">
          <span>Password</span>
          <span class="input-wrap">
            <input type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password" placeholder="At least 8 characters"<?= aria_invalid($errors, 'password') ?>>
            <button type="button" class="input-btn" data-password-toggle aria-label="Show password"><?= icon('eye', 20) ?></button>
          </span>
          <span class="strength" data-strength aria-hidden="true"><i></i><i></i><i></i><i></i></span>
          <?= field_error($errors, 'password') ?>
        </label>
        <label class="field">
          <span>Confirm password</span>
          <input type="password" name="password_confirm" maxlength="72" required autocomplete="new-password" placeholder="Repeat your password"<?= aria_invalid($errors, 'password_confirm') ?>>
          <?= field_error($errors, 'password_confirm') ?>
        </label>
        <button class="btn btn-primary btn-block btn-lg" type="submit" data-loading="Creating account…">Create account</button>
      </form>

      <p class="switch">Already registered? <a href="login.php<?= $next !== '' ? '?next=' . urlencode($next) : '' ?>">Log in</a></p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
