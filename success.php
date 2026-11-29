<?php
require_once __DIR__ . '/includes/booking.php';

require_login('my_activity.php');

// This page only *shows* a completed payment; it never creates anything.
$ref = (string)($_GET['ref'] ?? '');
$payment = null;
if (preg_match('/^GF-[A-F0-9]{10}$/', $ref)) {
  $payment = db_one(
    "SELECT p.reference, p.purpose, p.amount, p.method, p.created_at, p.booking_id,
            c.class_id, c.name AS class_name, s.day, s.time, m.plan_type, m.ends_at
       FROM payments p
       LEFT JOIN bookings b ON b.booking_id = p.booking_id
       LEFT JOIN class c ON c.class_id = b.class_id
       LEFT JOIN class_session s ON s.session_id = b.session_id
       LEFT JOIN memberships m ON m.membership_id = p.membership_id
      WHERE p.reference = ? AND p.user_id = ?",
    [$ref, current_user_id()]
  );
}
if (!$payment) {
  redirect('my_activity.php');
}
$amountText = rtrim(rtrim(number_format((float)$payment['amount'], 2), '0'), '.');
$methodText = payment_method_label($payment['method']);
$includedInMembership = $payment['method'] === 'membership';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Successful</title>
  <link rel="stylesheet" href="success.css">
  <link rel="stylesheet" href="<?= asset('theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('responsive.css') ?>">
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

<script src="<?= asset('glamfit.js') ?>"></script>
</body>
</html>