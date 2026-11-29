<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!isset($_SESSION['redirect_after_auth'])) {
  set_redirect_after_auth('index.php');
}
if (isset($_GET['role'])) {
  $role = strtolower(trim((string)$_GET['role']));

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
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Join As - GlamFit</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="joinas.css" />
  <link rel="stylesheet" href="<?= asset('responsive.css') ?>">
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
          <li><a href="learn_more.php" class="nav-link">About us</a></li>
          <li><a href="classes.php" class="nav-link">Classes</a></li>
          <li><a href="index.php#contact" class="nav-link">Contact</a></li>
        </ul>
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
        <p style="margin: 0; font-size: 15px;">&copy; 2025 GlamFit. All Rights Reserved.</p>
        <p style="margin: 0; font-size: 15px;">Privacy Policy | Terms of Service</p>
      </div>

    </div>
  </footer>

  <script src="<?= asset('glamfit.js') ?>"></script>
</body>
</html>