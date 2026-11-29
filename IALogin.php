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

/** Returns the account id if email+password match an (active) account of that role. */
function find_staff(string $role, string $email, string $password): int {
  if ($role === 'admin') {
    $row = db_one('SELECT admin_id AS id, password FROM admin WHERE email = ? LIMIT 1', [$email]);
  } else {
    $row = db_one('SELECT instructor_id AS id, password FROM instructor WHERE email = ? AND is_active = 1 LIMIT 1', [$email]);
  }
  // Only hashed passwords are accepted (run database/migrate.php to hash old plain-text ones).
  if ($row && password_verify($password, (string)$row['password'])) {
    return (int)$row['id'];
  }
  return 0;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_verify();

  $email    = post_str('email', 255);
  $password = (string)($_POST["password"] ?? "");

  if ($email === "" || $password === "") {
    $error = "Please fill in all fields.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Please enter a valid email.";
  } elseif (login_locked('staff', $email)) {
    $error = "Too many failed attempts. Please wait " . GF_LOCKOUT_MINUTES . " minutes and try again.";
  } else {
    $wanted = $_SESSION['ia_role'] ?? null;
    $roles = ($wanted === 'admin' || $wanted === 'instructor') ? [$wanted] : ['admin', 'instructor'];

    foreach ($roles as $role) {
      $id = find_staff($role, $email, $password);
      if ($id > 0) {
        clear_failed_logins('staff', $email);
        login_staff($role, $id);
        redirect($role === 'admin' ? 'Admin View/admin-dashboard.php' : 'Instructor View/instructor-dashboard.php');
      }
    }

    record_failed_login('staff', $email);
    $error = "Incorrect email or password.";
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>GlamFit – Login</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap"
    rel="stylesheet"
  />

  <link rel="stylesheet" href="IALogin.css" />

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
  <link rel="stylesheet" href="<?= asset('responsive.css') ?>">
  <script src="<?= asset('glamfit.js') ?>" defer></script>
</head>
<body>

  <header class="header">
    <div class="container">
      <h1 class="logo">
        <img src="Icons/Logo-dbg.png" alt="GlamFit Logo" style="height:100px;">
      </h1>
      <nav class="nav">
        <ul class="nav-list">
          <li><a href="index.php#home" class="nav-link">Home</a></li>
          <li><a href="learn_more.php" class="nav-link">About us</a></li>
          <li><a href="classes.php" class="nav-link">Classes</a></li>
          <li><a href="index.php#contact" class="nav-link">Contact</a></li>
        </ul>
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

            <div class="form-options">
              <label class="remember-me">
                <input type="checkbox" />
                <span>Remember Me</span>
              </label>
              <a href="#" class="forgot-link">Forgot Password?</a>
            </div>

            <button type="submit" class="btn btn-primary">
              Login to Your Account
            </button>

            <div class="divider">
              <span class="divider-line"></span>
              <span class="divider-text">or</span>
              <span class="divider-line"></span>
            </div>

            <button type="button" class="btn btn-social">
              <span class="social-icon">
                <img src="Icons/google.png" alt="Google" />
              </span>
              <span>Sign in with Google</span>
            </button>

            <button type="button" class="btn btn-social">
              <span class="social-icon">
                <img src="Icons/facebook.png" alt="Facebook" />
              </span>
              <span>Sign in with Facebook</span>
            </button>

            <button type="button" class="btn btn-social">
              <span class="social-icon">
                <img src="Icons/id-card.png" alt="Gym ID" />
              </span>
              <span>Sign in with your Gym ID</span>
            </button>
          </form>

        </div>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="container">
      <div class="footer-content">
        <div class="footer-section">
          <div class="footer-logo">
            <img src="Icons/Logo-dbg.png" alt="GlamFit Logo" style="height:80px;">
          </div>
          <p class="footer-tagline">
            Transform your body, elevate your mind. Join <i>GlamFit</i> and discover the strength within you.
          </p>

          <a href="#"><img src="Icons/instagram-icon.png" width="36" height="36" alt="Instagram"></a>
          <a href="#"><img src="Icons/facebook-icon.png" width="36" height="36" alt="Facebook"></a>
          <a href="#"><img src="Icons/tiktok-icon.png" width="36" height="36" alt="Tiktok"></a>
        </div>

        <div class="footer-section">
          <h2 class="footer-title">Quick Links</h2>
          <ul class="footer-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="classes.php">Classes</a></li>
            <li><a href="learn_more.php">About</a></li>
            <li><a href="index.php#contact">Contact</a></li>
          </ul>
        </div>

        <div class="footer-section">
          <h2 class="footer-title">Contact Info</h2>
          <ul class="footer-info">
            <div class="info">
              <a href="#"><img src="Icons/location.png" width="20" height="20" alt="location"></a>
              <li>123 Fitness Street, Gym City, GC 12345</li>
            </div>
            <div class="info">
              <a href="#"><img src="Icons/phone.png" width="20" height="20" alt="phone"></a>
              <li>(555) 123-4567</li>
            </div>
            <div class="info">
              <a href="#"><img src="Icons/email.png" width="20" height="20" alt="email"></a>
              <li>info@glamfit.com</li>
            </div>
          </ul>
        </div>

        <div class="footer-section">
          <h2 class="footer-title">Gym Hours</h2>
          <ul class="footer-info">
            <li class="time">Mon - Fri: 5:00 AM - 11:00 PM</li>
            <li class="time">Sat - Sun: 6:00 AM - 10:00 PM</li>
          </ul>
        </div>
      </div>

      <hr class="f">

      <div class="finish">
        <p>&copy; 2025 GlamFit. All Rights Reserved.</p>
        <p>Privacy Policy | Terms of Service</p>
      </div>
    </div>
  </footer>
</body>
</html>
