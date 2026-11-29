<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/auth_page.php';

const GF_RESET_MINUTES = 60;

$sent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  $email = post_str('email', 255);

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Please enter a valid email.';
  } elseif (login_locked('reset', $email)) {
    $error = 'Too many requests. Please wait ' . GF_LOCKOUT_MINUTES . ' minutes and try again.';
  } else {
    // Counts toward the limit whether or not the email exists.
    record_failed_login('reset', $email);

    $user = db_one('SELECT user_id, first_name FROM `user` WHERE email = ? LIMIT 1', [$email]);
    if ($user) {
      $token = bin2hex(random_bytes(32));
      db_run('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL', [$user['user_id']]);
      db_run(
        'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL ' . GF_RESET_MINUTES . ' MINUTE)',
        [$user['user_id'], hash('sha256', $token)]
      );
      $link = app_url('reset_password.php?token=' . $token);
      send_mail(
        $email,
        'Reset your GlamFit password',
        '<p>Hi ' . e($user['first_name']) . ',</p>'
        . '<p>Someone asked to reset the password for your GlamFit account. '
        . 'If it was you, open this link within ' . GF_RESET_MINUTES . ' minutes:</p>'
        . '<p><a href="' . e($link) . '">' . e($link) . '</a></p>'
        . '<p>If you didn\'t ask for this, you can ignore this email; your password stays the same.</p>'
      );
    }
    // Same answer either way, so this page can't be used to find out who has an account.
    $sent = true;
  }
}

auth_page_start('Forgot your password?');
?>
      <?php if ($sent): ?>
        <p class="auth-note">If <strong><?= e($_POST['email'] ?? '') ?></strong> belongs to a GlamFit account,
          we've emailed a link to choose a new password. It works for <?= GF_RESET_MINUTES ?> minutes.</p>
        <p class="auth-switch"><a href="login.php">Back to login</a></p>
      <?php else: ?>
        <p class="auth-note">Enter the email you registered with and we'll send you a link to choose a new password.</p>

        <?php if ($error !== ''): ?>
          <div class="auth-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="forgot_password.php">
          <?= csrf_field() ?>
          <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" placeholder="Enter your email" required
                   autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
          </div>
          <div class="login">
            <button type="submit">Send reset link</button>
          </div>
          <p class="auth-switch"><a href="login.php">Back to login</a></p>
        </form>
      <?php endif; ?>
<?php
auth_page_end();
