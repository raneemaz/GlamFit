<?php
require_once __DIR__ . '/includes/bootstrap.php';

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
  <script src="<?= asset('assets/js/theme-init.js') ?>"></script>
  <link rel="icon" href="<?= asset('favicon.ico') ?>" sizes="16x16 32x32 48x48">
  <link rel="icon" type="image/png" sizes="256x256" href="<?= asset('assets/img/favicon.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset('assets/img/favicon.png') ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Choose Payment Method</title>
  <link rel="stylesheet" href="<?= asset('assets/css/choose-payment.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/ui.css') ?>">
  <script src="<?= asset('assets/js/ui.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">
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
  <button type="submit" class="confirm-btn" style="padding:12px 28px;font-size:16px;cursor:pointer;">Confirm booking</button>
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

<?php include __DIR__ . '/includes/views/site_footer.php'; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

<script src="<?= asset('assets/js/glamfit.js') ?>"></script>
</body>
</html>