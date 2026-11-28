<?php
session_start();
require 'glamfit_connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['plan_type'], $_SESSION['plan_price'])) {
    header("Location: choose_payment.php");
    exit;
}

$method = "Bank of Beirut";
$error  = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name      = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $email          = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone          = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $account_number = isset($_POST['account_number']) ? trim($_POST['account_number']) : '';

    if ($full_name === '' || $email === '' || $phone === '' || $account_number === '') {
        $error = "Please fill in all fields.";
    } else {
        $_SESSION['last_payment_method'] = $method;
        $_SESSION['last_payment_method'] = 'bob';
        header("Location: success.php");
        exit;

    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bank of Beirut Payment</title>
  <link rel="stylesheet" href="pay.css">
</head>
<body>

<a href="choose_payment.php" class="back-btn">← Back</a>

<?php if ($error !== ""): ?>
  <p style="color:red; text-align:center; margin-bottom:10px;"><?php echo $error; ?></p>
<?php endif; ?>

<div class="container">

  <div class="left-box">

    <a href="bob_pay.php">
      <img src="Icons/bob.png" class="left-main-icon" style="width: 130px; position: relative; top: 30px; bottom: 70px;">
    </a>

    <div class="left-divider" style="position: relative; top: 50px;"></div>

    <a href="whish_pay.php">
      <img src="Icons/whish.jpg" class="left-small-icon" id="pay-icon" style="width: 40px; border-radius: 10px; position: relative; top:70px;">
    </a>

    <a href="omt_pay.php">
      <img src="Icons/omt.png" class="left-small-icon" id="pay-icon" style="width: 100px; position:relative; top: 50px; bottom: 50px; left: -2px;">
    </a>

  </div>

  <div class="right-box">

    <form action="bob_pay.php" method="post">

      <label for="full_name">Full Name:</label>
      <input type="text" id="full_name" name="full_name">

      <label for="email">Email:</label>
      <input type="email" id="email" name="email">

      <label for="phone">Phone Number:</label>
      <input type="text" id="phone" name="phone">

      <label for="account_number">Account Number:</label>
      <input type="text" id="account_number" name="account_number">

      <button type="submit" class="submit-btn" style="position:relative; left:150px;">Submit Payment</button>

    </form>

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
              <div>
                <img src="Icons/location.png" width="20" height="20" alt="location">
              </div>
              &nbsp;
              <div>
                <li>123 Fitness Street, Gym City, GC 12345</li>
              </div>
            </div>

            <div class="info">
              <div>
                <img src="Icons/phone.png" width="20" height="20" alt="phone">
              </div>
              &nbsp;
              <div>
                <li>(555) 123-4567</li>
              </div>
            </div>

            <div class="info">
              <div>
                <img src="Icons/email.png" width="20" height="20" alt="email">
              </div>
              &nbsp;
              <div>
                <li>info@glamfit.com</li>
              </div>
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

<script src="glamfit.js"></script>

</body>
</html>