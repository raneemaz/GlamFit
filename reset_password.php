<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth_page.php';

$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$reset = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
  $reset = db_one(
    'SELECT r.reset_id, r.user_id, u.email
       FROM password_resets r JOIN `user` u ON u.user_id = r.user_id
      WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > NOW()
      LIMIT 1',
    [hash('sha256', $token)]
  );
}

$error = '';
if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  $pass    = (string)($_POST['password'] ?? '');
  $confirm = (string)($_POST['password_confirm'] ?? '');

  if (strlen($pass) < 8 || strlen($pass) > 72) {
    $error = 'Password must be between 8 and 72 characters.';
  } elseif (!hash_equals($pass, $confirm)) {
    $error = "The two passwords don't match.";
  } else {
    $pdo = db();
    $pdo->beginTransaction();
    db_run('UPDATE `user` SET password = ? WHERE user_id = ?', [password_hash($pass, PASSWORD_DEFAULT), $reset['user_id']]);
    db_run('UPDATE password_resets SET used_at = NOW() WHERE reset_id = ?', [$reset['reset_id']]);
    // Sign out every "remember me" device and clear lockouts for this account.
    db_run('DELETE FROM remember_tokens WHERE user_id = ?', [$reset['user_id']]);
    db_run('DELETE FROM login_attempts WHERE email = ?', [strtolower($reset['email'])]);
    $pdo->commit();

    flash('success', 'Your password was changed. You can log in now.');
    redirect('login.php');
  }
}

auth_page_start('Choose a new password');
?>
      <?php if (!$reset): ?>
        <div class="auth-error" role="alert">This reset link is invalid or has expired.</div>
        <p class="auth-switch"><a href="forgot_password.php">Send a new link</a> · <a href="login.php">Back to login</a></p>
      <?php else: ?>
        <p class="auth-note">For <strong><?= e($reset['email']) ?></strong></p>

        <?php if ($error !== ''): ?>
          <div class="auth-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="reset_password.php">
          <?= csrf_field() ?>
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="form-group">
            <label for="password">New password:</label>
            <input type="password" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
          </div>
          <div class="form-group">
            <label for="password_confirm">Repeat new password:</label>
            <input type="password" id="password_confirm" name="password_confirm" minlength="8" maxlength="72" required autocomplete="new-password">
          </div>
          <div class="login">
            <button type="submit">Save new password</button>
          </div>
        </form>
      <?php endif; ?>
<?php
auth_page_end();
