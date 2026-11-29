<?php
require_once __DIR__ . '/includes/booking.php';

require_login('choose_payment.php');

$checkout = pending_checkout();
if (!$checkout) {
  flash('error', 'Please choose a class or a membership first.');
  redirect('classes.php');
}
// Re-check now that we know who is paying (the choice may have been made before login).
try {
  if ($checkout['type'] === 'membership') {
    start_membership_checkout((string)$checkout['plan'], current_user_id());
  } else {
    start_class_checkout((int)$checkout['class_id'], (int)$checkout['session_id'], current_user_id());
  }
} catch (BookingError $e) {
  unset($_SESSION['checkout']);
  flash('error', $e->getMessage());
  redirect($checkout['back'] ?? 'classes.php');
}
$checkout = pending_checkout();
$back = $checkout['back'] ?? 'index.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Choose Payment Method</title>
  <link rel="stylesheet" href="choose_payment.css">
  <link rel="stylesheet" href="<?= asset('responsive.css') ?>">
</head>
<body>

<a href="<?php echo e($back); ?>" class="back-btn">← Back</a>

<h1 class="title">Choose your Payment Method</h1>
<div class="title-line"></div>

<?php if ($checkout): ?>
  <p style="text-align:center; margin-bottom: 20px;">
    <?php if ($checkout['type'] === 'membership'): ?>
      You are subscribing to the <strong><?php echo e($checkout['label']); ?></strong>
      for $<?php echo e(rtrim(rtrim(number_format((float)$checkout['amount'], 2), '0'), '.')); ?>.
    <?php elseif (!empty($checkout['included'])): ?>
      <strong><?php echo e($checkout['label']); ?></strong> is included in your
      <?php echo e($checkout['membership_label'] ?? 'membership'); ?> — there's nothing to pay.
    <?php else: ?>
      You are booking <strong><?php echo e($checkout['label']); ?></strong>
      for $<?php echo e(rtrim(rtrim(number_format((float)$checkout['amount'], 2), '0'), '.')); ?>.
    <?php endif; ?>
  </p>
<?php endif; ?>

<?php if (!empty($checkout['included'])): ?>
<form method="post" action="book_class_start.php" style="text-align:center; margin-bottom: 40px;">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="class_id" value="<?php echo (int)$checkout['class_id']; ?>">
  <input type="hidden" name="session_id" value="<?php echo (int)$checkout['session_id']; ?>">
  <button type="submit" style="background:#ff0000;color:white;padding:12px 28px;border:none;border-radius:10px;font-size:16px;cursor:pointer;">Confirm booking</button>
</form>
<?php else: ?>
<div class="payment-box">

  <div class="icon-wrap">
    <a href="omt_pay.php">
      <img src="Icons/omt.png" alt="Pay with OMT" class="pay-icon" style="width: 140px;">
    </a>
  </div>

  <div class="separator"></div>

  <div class="icon-wrap">
    <a href="whish_pay.php">
      <img src="Icons/whish.jpg" alt="Pay with Whish Money" class="pay-icon" style="width: 50px; border-radius: 10px;">
    </a>
  </div>

  <div class="separator"></div>

  <div class="icon-wrap">
    <a href="bob_pay.php">
      <img src="Icons/bob.png" alt="Pay with Bank of Beirut" class="pay-icon">
    </a>
  </div>

</div>
<?php endif; ?>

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

<script src="<?= asset('glamfit.js') ?>"></script>
</body>
</html>