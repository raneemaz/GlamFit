<?php
/**
 * One-time setup on a fresh server: creates the first admin account.
 *  - Works only while the admin table is empty; afterwards it answers 404 for good.
 *  - Needs the SETUP_KEY from .env (at least 16 characters), typed into the form.
 * Delete this file after use if you like; it is harmless once an admin exists.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/views/auth_page.php';

$setupKey = (string)gf_env('SETUP_KEY', '');
if (strlen($setupKey) < 16 || db_value('SELECT COUNT(*) FROM admin') > 0) {
  http_response_code(404);
  exit('Not found.');
}

$error = '';
$fields = ['name' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  $fields['name'] = post_str('name', 100);
  $fields['email'] = post_str('email', 255);
  try {
    // Slow down guessing of the setup key.
    if (!hash_equals($setupKey, input_text($_POST, 'setup_key'))) {
      sleep(2);
      throw new ValidationError('The setup key is not correct.');
    }
    $d = Validator::of($_POST)
      ->name('name', 'Name')
      ->email('email')
      ->str('password', 'Password', ['min' => 8, 'max' => 72, 'trim' => false])
      ->rule(input_text($_POST, 'password') === input_text($_POST, 'password_confirm'), 'password_confirm', 'The passwords do not match.')
      ->validate();
    db_run('INSERT INTO admin (name, email, password) VALUES (?, ?, ?)', [
      $d['name'], strtolower($d['email']), password_hash($d['password'], PASSWORD_DEFAULT),
    ]);
    auth_page_start('Setup complete');
    ?>
      <div class="auth-success" role="status">Admin account created. This setup page is now switched off.</div>
      <p class="auth-switch"><a href="IALogin.php">Go to the staff login</a></p>
    <?php
    auth_page_end();
    exit;
  } catch (ValidationError $e) {
    $error = $e->getMessage();
  }
}

auth_page_start('Create the first admin');
?>
      <p class="auth-note">One-time setup: create the first admin account for this site.</p>

      <?php if ($error !== ''): ?>
        <div class="auth-error" role="alert"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="admin_setup.php" autocomplete="off">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="setup_key">Setup key (SETUP_KEY in .env):</label>
          <input type="password" id="setup_key" name="setup_key" required autocomplete="off">
        </div>
        <div class="form-group">
          <label for="name">Admin name:</label>
          <input type="text" id="name" name="name" maxlength="100" required value="<?= e($fields['name']) ?>">
        </div>
        <div class="form-group">
          <label for="email">Admin email:</label>
          <input type="email" id="email" name="email" maxlength="255" required value="<?= e($fields['email']) ?>">
        </div>
        <div class="form-group">
          <label for="password">Password (8+ characters):</label>
          <input type="password" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
        </div>
        <div class="form-group">
          <label for="password_confirm">Repeat password:</label>
          <input type="password" id="password_confirm" name="password_confirm" minlength="8" maxlength="72" required autocomplete="new-password" data-match="password">
        </div>
        <div class="login">
          <button type="submit">Create admin</button>
        </div>
      </form>
<?php
auth_page_end();
