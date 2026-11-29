<?php
require_once __DIR__ . '/includes/bootstrap.php';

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
  <script src="<?= asset('assets/js/theme-init.js') ?>"></script>
  <link rel="icon" href="<?= asset('favicon.ico') ?>" sizes="16x16 32x32 48x48">
  <link rel="icon" type="image/png" sizes="256x256" href="<?= asset('assets/img/favicon.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset('assets/img/favicon.png') ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bank of Beirut Payment</title>
  <link rel="stylesheet" href="<?= asset('assets/css/pay.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/ui.css') ?>">
  <script src="<?= asset('assets/js/ui.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">
</head>
<body>

<a href="choose_payment.php" class="back-btn">← Back</a>

<?php if ($error !== ""): ?>
  <p style="color:#ff4d4d; text-align:center; margin-bottom:10px;"><?php echo e($error); ?></p>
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

    <form action="bob_pay.php" method="post" data-api="api/payments/pay.php" data-on-success="redirect">
      <input type="hidden" name="method" value="bob">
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

<?php include __DIR__ . '/includes/views/site_footer.php'; ?>

<script src="<?= asset('assets/js/glamfit.js') ?>"></script>

</body>
</html>