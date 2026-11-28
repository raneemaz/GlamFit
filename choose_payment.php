<?php
require_once 'auth_helpers.php';
require 'glamfit_connection.php';
if (!is_logged_in()) {

    header("Location: login.php");
    exit;
}
$plan_type  = $_SESSION['plan_type']  ?? null;
$plan_price = $_SESSION['plan_price'] ?? null;
$back = $_SESSION['payment_back'] ?? 'index.php';
if (!is_string($back) || $back === '' || strpos($back, 'http') === 0) {
    $back = 'index.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Choose Payment Method</title>
  <link rel="stylesheet" href="choose_payment.css">
</head>
<body>

<a href="<?php echo htmlspecialchars($back, ENT_QUOTES, 'UTF-8'); ?>" class="back-btn">← Back</a>

<h1 class="title">Choose your Payment Method</h1>
<div class="title-line"></div>

<?php if ($plan_type && $plan_price): ?>
  <p style="text-align:center; margin-bottom: 20px;">
    You are subscribing to the
    <strong><?php echo htmlspecialchars($plan_type, ENT_QUOTES, 'UTF-8'); ?></strong>
    plan for $<?php echo htmlspecialchars($plan_price, ENT_QUOTES, 'UTF-8'); ?>.
  </p>
<?php endif; ?>

<div class="payment-box">

  <div class="icon-wrap">
    <a href="omt_pay.php">
      <img src="Icons/omt.png" class="pay-icon" style="width: 140px;">
    </a>
  </div>

  <div class="separator"></div>

  <div class="icon-wrap">
    <a href="whish_pay.php">
      <img src="Icons/whish.jpg" class="pay-icon" style="width: 50px; border-radius: 10px;">
    </a>
  </div>

  <div class="separator"></div>

  <div class="icon-wrap">
    <a href="bob_pay.php">
      <img src="Icons/bob.png" class="pay-icon">
    </a>
  </div>

</div>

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
            <div><img src="Icons/location.png" width="20" height="20" alt="location"></div>
            &nbsp;
            <div><li>123 Fitness Street, Gym City, GC 12345</li></div>
          </div>

          <div class="info">
            <div><img src="Icons/phone.png" width="20" height="20" alt="phone"></div>
            &nbsp;
            <div><li>(555) 123-4567</li></div>
          </div>

          <div class="info">
            <div><img src="Icons/email.png" width="20" height="20" alt="email"></div>
            &nbsp;
            <div><li>info@glamfit.com</li></div>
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

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

<script src="glamfit.js"></script>
</body>
</html>