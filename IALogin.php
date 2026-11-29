<?php
require_once __DIR__ . '/includes/bootstrap.php';

$error = "";

// Already logged in as staff? Go straight to the right dashboard.
if (current_admin_id() > 0) {
  redirect('Admin View/admin-dashboard.php');
}
if (current_instructor_id() > 0) {
  redirect('Instructor View/instructor-dashboard.php');
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_verify();
  $wanted = $_SESSION['ia_role'] ?? null;
  $roles = ($wanted === 'admin' || $wanted === 'instructor') ? [$wanted] : ['admin', 'instructor'];
  try {
    $who = authenticate_staff(post_str('email', 255), input_text($_POST, 'password'), $roles);
    login_staff($who['role'], $who['id']);
    redirect($who['role'] === 'admin' ? 'Admin View/admin-dashboard.php' : 'Instructor View/instructor-dashboard.php');
  } catch (ValidationError $e) {
    $error = $e->getMessage();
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
  <title>GlamFit – Login</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap"
    rel="stylesheet"
  />

  <link rel="stylesheet" href="<?= asset('assets/css/staff-login.css') ?>" />

  <style>
  .login-right{
    position: relative;
    padding-top: 80px !important;
  }

  .login-error{
    position: absolute;
    top: 18px;
    left: 50%;
    transform: translateX(-50%);

    width: min(420px, calc(100% - 40px));
    box-sizing: border-box;

    margin: 0;
    padding: 12px 14px;

    border-radius: 14px;
    border: 1px solid rgba(255,0,0,0.35);
    background: rgba(255,0,0,0.10);

    color: #ffb3b3;
    font-weight: 600;
    text-align: center;
}

  </style>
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

  <main class="main">
    <section class="login-section">
      <div class="login-card">

        <div class="login-left">
          <img src="pics/admin_instructorlogin.png" alt="GlamFit training" class="login-image" />
          <div class="login-overlay">
            <h1 class="welcome-title">Welcome</h1>
            <div class="welcome-divider"></div>
            <p class="welcome-text">Log in to continue shaping the GlamFit experience.</p>
          </div>
        </div>

        <div class="login-right">

          
          <?php if ($error !== ""): ?>
            <div class="login-error" role="alert">
              <?php echo e($error); ?>
            </div>
          <?php endif; ?>

          <form class="login-form" action="IALogin.php" method="post">
            <?= csrf_field() ?>
            <div class="form-group">
              <label for="email">Email:</label>
              <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email"
                required
              />
            </div>

            <div class="form-group">
              <label for="password">Password:</label>
              <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                required
              />
            </div>

            <button type="submit" class="btn btn-primary">
              Login to Your Account
            </button>

            <p class="staff-help">Forgot your password? Ask a GlamFit admin to reset it for you.</p>

            <?php
              $demoWanted = $_SESSION['ia_role'] ?? null;
              echo demo_login_cards($demoWanted === 'admin' || $demoWanted === 'instructor' ? [$demoWanted] : ['instructor', 'admin']);
            ?>
          </form>

        </div>
      </div>
    </section>
  </main>

  <?php include __DIR__ . '/includes/views/site_footer.php'; ?>
</body>
</html>
