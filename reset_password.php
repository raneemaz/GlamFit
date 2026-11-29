<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/views/auth_page.php';

$token = input_text($_GET, 'token') ?: input_text($_POST, 'token');
$reset = find_password_reset($token);

$error = '';
if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  try {
    complete_password_reset($reset, $_POST);
    flash('success', 'Your password was changed. You can log in now.');
    redirect('login.php');
  } catch (ValidationError $e) {
    $error = $e->getMessage();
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

        <form method="post" action="reset_password.php" data-validate>
          <?= csrf_field() ?>
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="form-group">
            <label for="password">New password:</label>
            <input type="password" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
          </div>
          <div class="form-group">
            <label for="password_confirm">Repeat new password:</label>
            <input type="password" id="password_confirm" name="password_confirm" minlength="8" maxlength="72" required autocomplete="new-password" data-match="password">
          </div>
          <div class="login">
            <button type="submit">Save new password</button>
          </div>
        </form>
      <?php endif; ?>
<?php
auth_page_end();
