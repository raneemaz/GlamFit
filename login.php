<?php
session_start();
require_once 'auth_helpers.php';
$host = 'localhost';
$db   = 'glamfit';
$user = 'root';
$pass = '';

$con = mysqli_connect($host, $user, $pass, $db);
if (!$con) {
    die("Failed to connect: " . mysqli_connect_error());
}
$login_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($email === '' || $password === '') {
        $login_error = 'Please enter both email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $login_error = 'Please enter a valid email.';
    } else {

        $sql  = "SELECT user_id, first_name, last_name, email, password FROM user WHERE email = ? LIMIT 1";
        $stmt = mysqli_prepare($con, $sql);

        if (!$stmt) {
            $login_error = "Something went wrong. Please try again.";
        } else {

            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($row = mysqli_fetch_assoc($result)) {

                if (password_verify($password, $row['password'])) {

                    $_SESSION['user_id']    = $row['user_id'];
                    $_SESSION['user_name']  = $row['first_name'] . " " . $row['last_name'];
                    $_SESSION['user_email'] = $row['email'];
                  if (isset($_POST['remember_me'])) {
                      setcookie("remember_me", (string)$row['user_id'], time() + (30 * 24 * 60 * 60), "/");
                  }
                    $target = pop_redirect_after_auth('index.php');
                    header("Location: " . $target);
                    exit;

                } else {
                    $login_error = "Incorrect password.";
                }

            } else {
                $login_error = "Email not found.";
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GlamFit - Login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="login.css">
</head>
<body>

<header class="header">
  <div class="container">
    <h1 class="logo">
      <img src="Icons/Logo-dbg.png" alt="GlamFit Logo" style="height:100px;">
    </h1>

    <nav class="nav">
      <ul class="nav-list">
        <li><a href="index.php" class="nav-link">Home</a></li>
        <li><a href="learn_more.html" class="nav-link">About us</a></li>
        <li><a href="classes.html" class="nav-link">Classes</a></li>
        <li><a href="index.php#contact" class="nav-link">Contact</a></li>
      </ul>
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

      
      <?php if (!empty($login_error)): ?>
        <div style="color:#ff4d4d; margin-bottom:15px; font-size:14px;">
          <?= htmlspecialchars($login_error); ?>
        </div>
      <?php endif; ?>

      <form method="post">

        <div class="form-group">
          <label for="email">Email:</label>
          <input
            type="email"
            id="email"
            name="email"
            placeholder="Enter your email"
            value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
            required
          >
        </div>

        <div class="form-group">
          <label for="password">Password:</label>
          <input type="password" id="password" name="password" placeholder="Enter your password" required>
        </div>

        <div class="options">
          <label><input type="checkbox" name="remember_me"> Remember Me</label>
          <a href="#">Forgot Password?</a>
        </div>

        <div class="login">
          <button type="submit">Login to Your Account</button>
        </div>

        <div class="or">—————— or ——————</div>

        <div class="google">
          <a href="#"><img src="Icons/google.png" alt="Google"></a>
          <button class="social-btn" type="button">Sign in with Google</button>
        </div>

        <div class="facebook">
          <a href="#"><img src="Icons/facebook.png" alt="Facebook"></a>
          <button class="social-btn" type="button">Sign in with Facebook</button>
        </div>

        <div class="gymId">
          <a href="#"><img src="Icons/id-card.png" alt="Gym ID"></a>
          <button class="social-btn" type="button">Sign in with your Gym ID</button>
        </div>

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
<footer class="footer">
    <div class="container">
      <div class="footer-content">

        <div class="footer-section">
          <div class="footer-logo">
            <img src="Icons/Logo-dbg.png" alt="GlamFit Logo" style="height:80px;">
          </div>
          <p class="footer-tagline">Transform your body, elevate your mind. Join <i>GlamFit</i> and discover the strength within you.</p>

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
              <a href="#"><img src="Icons/location.png" width="20" height="20"></a>
              <li>123 Fitness Street, Gym City, GC 12345</li>
            </div>
            <div class="info">
              <a href="#"><img src="Icons/phone.png" width="20" height="20"></a>
              <li>(555) 123-4567</li>
            </div>
            <div class="info">
              <a href="#"><img src="Icons/email.png" width="20" height="20"></a>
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