<?php
require_once 'auth_helpers.php';
require 'glamfit_connection.php';

$error = "";

function verify_any_password(string $input, string $stored): bool {
  if ($stored === '') return false;

  if (password_verify($input, $stored)) return true;

  return hash_equals($stored, $input);
}

function try_login(mysqli $con, string $role, string $email, string $password, string &$error): bool {

  if ($role === 'admin') {
    $sql = "SELECT admin_id, email, password FROM admin WHERE email = ? LIMIT 1";
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) { $error = "Database error."; return false; }

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$row) return false;

    if (!verify_any_password($password, (string)$row['password'])) {
      $error = "Incorrect email or password.";
      return false;
    }

    $_SESSION['admin_id'] = (int)$row['admin_id'];
    $_SESSION['role'] = 'admin';
    unset($_SESSION['ia_role']);
    header("Location: Admin View/admin-dashboard.php");
    exit;
  }

  if ($role === 'instructor') {
    $sql = "SELECT instructor_id, email, password FROM instructor WHERE email = ? LIMIT 1";
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) { $error = "Database error."; return false; }

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$row) return false;

    if (!verify_any_password($password, (string)$row['password'])) {
      $error = "Incorrect email or password.";
      return false;
    }

    $_SESSION['instructor_id'] = (int)$row['instructor_id'];
    $_SESSION['role'] = 'instructor';
    unset($_SESSION['ia_role']);
    header("Location: Instructor View/instructor-dashboard.php");
    exit;
  }

  return false;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  $email    = trim($_POST["email"] ?? "");
  $password = (string)($_POST["password"] ?? "");

  if ($email === "" || $password === "") {
    $error = "Please fill in all fields.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Please enter a valid email.";
  } else {

    $wanted_role = $_SESSION['ia_role'] ?? null;

    if ($wanted_role === 'admin' || $wanted_role === 'instructor') {

      $ok = try_login($con, $wanted_role, $email, $password, $error);
      if (!$ok && $error === "") {
        $error = "Incorrect email or password.";
      }

    } else {

      $ok = try_login($con, 'admin', $email, $password, $error);
      if (!$ok) {
        $ok2 = try_login($con, 'instructor', $email, $password, $error);
        if (!$ok2 && $error === "") {
          $error = "Incorrect email or password.";
        }
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>GlamFit – Login</title>

  <link rel="preconnect" href="https:
  <link rel="preconnect" href="https:
  <link
    href="https:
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
              <?php echo htmlspecialchars($error); ?>
            </div>
          <?php endif; ?>

          <form class="login-form" action="IALogin.php" method="post">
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
