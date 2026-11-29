<?php
// POST api/auth/forgot.php {email} — emails a reset link if the account exists (same answer either way).
require __DIR__ . '/../_init.php';
$in = api_post();

request_password_reset((string)($in['email'] ?? ''));
api_ok(['message' => 'If that email belongs to a GlamFit account, we sent a link to choose a new password.']);
