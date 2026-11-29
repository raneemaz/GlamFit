<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/views/auth_page.php';

$sent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  try {
    request_password_reset(post_str('email', 255));
    $sent = true;
  } catch (ValidationError $e) {
    $error = $e->getMessage();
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

        <form method="post" action="forgot_password.php" data-validate>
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
