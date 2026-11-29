<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!isset($_SESSION['redirect_after_auth'])) {
  set_redirect_after_auth('index.php');
}
if (isset($_GET['role'])) {
  $role = strtolower(trim(input_text($_GET, 'role')));

  if ($role === 'admin' || $role === 'instructor') {
    $_SESSION['ia_role'] = $role;
    header("Location: IALogin.php");
    exit;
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
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Join As - GlamFit</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="<?= asset('assets/css/join-as.css') ?>" />
  <link rel="stylesheet" href="<?= asset('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/ui.css') ?>">
  <script src="<?= asset('assets/js/ui.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">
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

  <section class="join-section" id="join-as">
    <div class="join-card">

      <div class="join-left">
        <img src="pics/joinas.png" alt="Join GlamFit" class="join-image" />
        <div class="join-overlay-text">
          <h2>
            Choose your level.<br />
            Commit to your goals.<br />
            Glow with GlamFit.
          </h2>
        </div>
      </div>

      <div class="join-right">
        <h2 class="join-title">Join As....</h2>

        <a href="login.php" class="join-btn">Member</a>

        <a href="joinas.php?role=instructor" class="join-btn">Instructor</a>
        <a href="joinas.php?role=admin" class="join-btn">Admin</a>
      </div>

    </div>
  </section>

  <?php include __DIR__ . '/includes/views/site_footer.php'; ?>

  <script src="<?= asset('assets/js/glamfit.js') ?>"></script>
</body>
</html>