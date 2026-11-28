<?php
require_once __DIR__ . '/includes/booking.php';

// The member picked a class session on class_details.php.
require_post();
csrf_verify();

$classId   = post_int('class_id');
$sessionId = post_int('session_id');

if ($classId <= 0) {
  redirect('classes.php');
}

try {
  start_class_checkout($classId, $sessionId, current_user_id());
} catch (BookingError $e) {
  flash('error', $e->getMessage());
  redirect('class_details.php?id=' . $classId);
}

if (!is_logged_in()) {
  // Their choice is kept; after logging in they continue straight to payment.
  require_login('choose_payment.php');
}

redirect('choose_payment.php');
