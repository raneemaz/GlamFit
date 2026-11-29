<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
  redirect(pop_redirect_after_auth('index.php'));
}

$login_error = '';
$flashes = take_flashes();
$login_notice = implode(' ', $flashes['success'] ?? []);
if (!empty($flashes['error'])) {
  $login_error = implode(' ', $flashes['error']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  try {
    $user = authenticate_member(post_str('email', 255), input_text($_POST, 'password'));
    login_member($user, isset($_POST['remember_me']));
    redirect(pop_redirect_after_auth('index.php'));
  } catch (ValidationError $e) {
    $login_error = $e->getMessage();
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <script src="<?= asset('assets/js/theme-init.js') ?>"></script>
  <link rel="icon" href="<?= asset('favicon.ico') ?>" sizes="16x16 32x32 48x48">
  <link rel="icon" type="image/png" sizes="256x256" href="<?= asset('assets/img/favicon.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset('assets/img/favicon.png') ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GlamFit - Login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/css/login.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/ui.css') ?>">
  <script src="<?= asset('assets/js/ui.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">
  <script src="<?= asset('assets/js/glamfit.js') ?>" defer></script>
</head>
<body>

<header class="header">
  <div class="container">
    <h1 class="logo">
      <img src="Icons/Logo-dbg.png" alt="GlamFit Logo" style="height:100px;">
    </h1>

    <nav class="nav">
      <?php include __DIR__ . '/includes/views/site_nav.php'; ?>
    </nav>
  </div>
</header>

<section class="register-section">
  <div class="left">

    <div class="auth-toggle">
      <div class="toggle-slider"></div>
      <button class="auth-toggle-btn active" type="button">Login</button>
      <a href="registration.php" class="auth-toggle-btn link-btn">Register</a>
    </div>

    <div class="login-form">

      
      <?php if ($login_notice !== ''): ?>
        <div class="auth-success" role="status"><?= e($login_notice); ?></div>
      <?php endif; ?>
      <?php if (!empty($login_error)): ?>
        <div style="color:#ff4d4d; margin-bottom:15px; font-size:14px;">
          <?= e($login_error); ?>
        </div>
      <?php endif; ?>

      <form method="post" action="login.php" data-api="api/auth/login.php" data-on-success="redirect">
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="email">Email:</label>
          <input
            type="email"
            id="email"
            name="email"
            placeholder="Enter your email"
            value="<?= e($_POST['email'] ?? '') ?>"
            required
          >
        </div>

        <div class="form-group">
          <label for="password">Password:</label>
          <input type="password" id="password" name="password" placeholder="Enter your password" required>
        </div>

        <div class="options">
          <label><input type="checkbox" name="remember_me"> Remember Me</label>
          <a href="forgot_password.php">Forgot Password?</a>
        </div>

        <div class="login">
          <button type="submit">Login to Your Account</button>
        </div>

        <p class="auth-switch">New to GlamFit? <a href="registration.php">Create an account</a></p>

        <?= demo_login_cards(['member']) ?>

      </form>
    </div>
  </div>

  <div class="right">
    <img src="pics/login.png" alt="registration image">
    <div class="text">
      <h1>Welcome</h1>
      <hr>
      <p>Reclaim your balance and power.</p>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/views/site_footer.php'; ?>

</body>
</html>