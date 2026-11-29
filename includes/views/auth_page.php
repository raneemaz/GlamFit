<?php
/**
 * Simple page frame for small member auth pages (forgot / reset password),
 * using the login page's look. Call auth_page_start($title) and auth_page_end().
 */
function auth_page_start(string $title): void {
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
  <title><?= e($title) ?> | GlamFit</title>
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
      <?php include __DIR__ . '/site_nav.php'; ?>
    </nav>
  </div>
</header>

<section class="register-section">
  <div class="left">
    <div class="login-form">
      <h2 class="auth-title"><?= e($title) ?></h2>
  <?php
}

function auth_page_end(): void {
  ?>
    </div>
  </div>

  <div class="right">
    <img src="pics/login.png" alt="">
    <div class="text">
      <h1>Welcome</h1>
      <hr>
      <p>Reclaim your balance and power.</p>
    </div>
  </div>
</section>

<?php include __DIR__ . '/site_footer.php'; ?>

</body>
</html>
  <?php
}
