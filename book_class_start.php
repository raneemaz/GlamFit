<?php
require_once __DIR__ . '/includes/bootstrap.php';

// The member picked a class session on class_details.php (or confirmed it on choose_payment.php).
require_post();
csrf_verify();

$classId   = post_int('class_id');
$sessionId = post_int('session_id');

if ($classId <= 0) {
  redirect('classes.php');
}

try {
  $checkout = start_class_checkout($classId, $sessionId, current_user_id());

  if (!is_logged_in()) {
    // Their choice is kept; after logging in they continue to payment / confirmation.
    require_login('choose_payment.php');
  }

  if ($checkout['included']) {
    // Silver/Gold membership: book straight away, nothing to pay.
    $ref = complete_checkout(current_user_id(), 'membership', null, null);
    redirect('success.php?ref=' . urlencode($ref));
  }
} catch (BookingError $e) {
  flash('error', $e->getMessage());
  redirect('class_details.php?id=' . $classId);
}

redirect('choose_payment.php');
