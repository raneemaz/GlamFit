<?php
require_once __DIR__ . '/includes/booking.php';

require_login('choose_payment.php');

$checkout = pending_checkout();
if (!$checkout) {
  flash('error', 'Please choose a class or a membership first.');
  redirect('classes.php');
}

// Classes included in a Silver/Gold membership are never charged.
if (!empty($checkout['included'])) {
  redirect('choose_payment.php');
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $error = handle_payment_post('bob');
}
$amountText = rtrim(rtrim(number_format((float)$checkout['amount'], 2), '0'), '.');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bank of Beirut Payment</title>
  <link rel="stylesheet" href="pay.css">
  <link rel="stylesheet" href="<?= asset('responsive.css') ?>">
</head>
<body>

<a href="choose_payment.php" class="back-btn">← Back</a>

<?php if ($error !== ""): ?>
  <p style="color:red; text-align:center; margin-bottom:10px;"><?php echo e($error); ?></p>
<?php endif; ?>

<div class="container">

  <div class="left-box">

    <a href="bob_pay.php">
      <img src="Icons/bob.png" alt="Bank of Beirut" class="left-main-icon" style="width: 130px; position: relative; top: 30px; bottom: 70px;">
    </a>

    <div class="left-divider" style="position: relative; top: 50px;"></div>

    <a href="whish_pay.php">
      <img src="Icons/whish.jpg" alt="Whish Money" class="left-small-icon" style="width: 40px; border-radius: 10px; position: relative; top:70px;">
    </a>

    <a href="omt_pay.php">
      <img src="Icons/omt.png" alt="OMT" class="left-small-icon" style="width: 100px; position:relative; top: 50px; bottom: 50px; left: -2px;">
    </a>

  </div>

  <div class="right-box">

    <form action="bob_pay.php" method="post">
      <?= csrf_field() ?>
      <p style="margin-bottom:10px;">Paying <strong>$<?php echo e($amountText); ?></strong> for <?php echo e($checkout['label']); ?></p>

      <label for="full_name">Full Name:</label>
      <input type="text" id="full_name" name="full_name" maxlength="120" required autocomplete="name" value="<?php echo e($_POST['full_name'] ?? ($_SESSION['user_name'] ?? '')); ?>">

      <label for="email">Email:</label>
      <input type="email" id="email" name="email" readonly value="<?php echo e($_SESSION['user_email'] ?? ''); ?>">

      <label for="phone">Phone Number:</label>
      <input type="text" id="phone" name="phone" inputmode="numeric" maxlength="8" pattern="[0-9]{8}" placeholder="e.g. 71123456" required autocomplete="tel-national" value="<?php echo e($_POST['phone'] ?? ''); ?>">

      <label for="account_number">Account Number:</label>
      <input type="text" id="account_number" name="account_number" inputmode="numeric" maxlength="20" pattern="[0-9 ]{6,20}" required autocomplete="off">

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

<script src="<?= asset('glamfit.js') ?>"></script>

</body>
</html>