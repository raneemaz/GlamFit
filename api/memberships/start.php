<?php
// POST api/memberships/start.php {plan: "monthly_gold" | "yearly_basic" | ...}
require __DIR__ . '/../_init.php';
$in = api_post();

$d = Validator::of($in)->in('plan', 'Plan', array_keys(GF_PLANS))->validate();
$checkout = start_membership_checkout($d['plan'], current_user_id());
if (!is_logged_in()) {
  set_redirect_after_auth('choose_payment.php');
  api_ok(['next' => 'login', 'redirect' => 'login.php']);
}
api_ok(['next' => 'pay', 'amount' => $checkout['amount'], 'label' => $checkout['label'], 'redirect' => 'choose_payment.php']);
