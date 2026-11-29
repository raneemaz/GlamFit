<?php
// POST api/bookings/start.php {class_id, session_id}
// Validates the choice and says what happens next: "login", "pay" (choose_payment.php) or "done" (booked via membership).
require __DIR__ . '/../_init.php';
$in = api_post();

$d = Validator::of($in)->int('class_id', 'Class', 1)->int('session_id', 'Session', 1)->validate();
$checkout = start_class_checkout($d['class_id'], $d['session_id'], current_user_id());

if (!is_logged_in()) {
  set_redirect_after_auth('choose_payment.php');
  api_ok(['next' => 'login', 'redirect' => 'login.php']);
}
if ($checkout['included']) {
  $ref = complete_checkout(current_user_id(), 'membership', null, null);
  api_ok(['next' => 'done', 'reference' => $ref, 'redirect' => 'success.php?ref=' . $ref], 201);
}
api_ok(['next' => 'pay', 'amount' => $checkout['amount'], 'label' => $checkout['label'], 'redirect' => 'choose_payment.php']);
