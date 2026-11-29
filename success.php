<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_login('my_activity.php');

// This page only *shows* a completed payment; it never creates anything.
$payment = member_receipt(current_user_id(), input_text($_GET, 'ref'));
if (!$payment) {
  redirect('my_activity.php');
}
$amountText = money_text($payment['amount']);
$methodText = payment_method_label($payment['method']);
$includedInMembership = $payment['method'] === 'membership';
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
  <title>Payment Successful</title>
  <link rel="stylesheet" href="<?= asset('assets/css/success.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/ui.css') ?>">
  <script src="<?= asset('assets/js/ui.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">
</head>
<body>

  <h1 class="logo">
    <img src="Icons/Logo-dbg.png" alt="GlamFit Logo">
  </h1>

  <div class="success-container">
    <h1>Payment Successful!</h1>
    <?php if ($includedInMembership): ?>
      <p>This class is included in your membership — nothing was charged.</p>
    <?php else: ?>
      <p>Thank you for your payment of $<?php echo e($amountText); ?> via <?php echo e($methodText); ?>.</p>
    <?php endif; ?>

    <?php if ($payment['purpose'] === 'class'): ?>
      <p>You are enrolled in <strong><?php echo e($payment['class_name']); ?></strong>
        every <?php echo e($payment['day']); ?> at <?php echo e(format_time($payment['time'])); ?>.</p>
    <?php else: ?>
      <p>Your <strong><?php echo e($payment['plan_type']); ?></strong> is active until
        <?php echo e(date('F j, Y', strtotime((string)$payment['ends_at']))); ?>.</p>
    <?php endif; ?>
    <p>Reference: <?php echo e($payment['reference']); ?></p>

    <div class="btns">
      <a href="my_activity.php">
        <button class="membership" style="margin-top:10px;">My Classes &amp; Activity</button>
      </a>
      <?php if ($payment['purpose'] === 'class'): ?>
        <a href="class_details.php?id=<?php echo (int)$payment['class_id']; ?>">
          <button class="homepage" style="margin-top:10px;">Back to Class</button>
        </a>
      <?php else: ?>
        <a href="classes.php">
          <button class="homepage" style="margin-top:10px;">Browse Classes</button>
        </a>
      <?php endif; ?>
    </div>

  </div>

<script src="<?= asset('assets/js/glamfit.js') ?>"></script>
</body>
</html>