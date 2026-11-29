<?php
// POST api/auth/login.php {email, password, remember_me?} — member login.
require __DIR__ . '/../_init.php';
$in = api_post();

$user = authenticate_member((string)($in['email'] ?? ''), (string)($in['password'] ?? ''));
login_member($user, !empty($in['remember_me']));
api_ok([
  'user'       => ['id' => (int)$user['user_id'], 'name' => $user['first_name'] . ' ' . $user['last_name']],
  'redirect'   => pop_redirect_after_auth('index.php'),
  'csrf_token' => csrf_token(), // the session was renewed, so the token changed
]);
