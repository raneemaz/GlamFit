<?php
// POST api/payments/pay.php {method: whish|omt|bob, full_name, phone, account_number} — pays the pending checkout.
require __DIR__ . '/../_init.php';
$in = api_post();
$userId = api_require_member();

$method = (string)($in['method'] ?? '');
if (!isset(GF_PAYMENT_METHODS[$method])) {
  throw new ValidationError('Please choose a payment method.', ['method' => 'Please choose a payment method.']);
}
$ref = pay_pending_checkout($userId, $method, $in);
api_ok(['reference' => $ref, 'redirect' => 'success.php?ref=' . $ref], 201);
