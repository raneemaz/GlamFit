<?php
// POST api/auth/register.php {first_name, last_name, email, password, age, gender, terms}
require __DIR__ . '/../_init.php';
$in = api_post();

$user = register_member($in);
login_member($user);
api_ok([
  'user'       => ['id' => $user['user_id'], 'name' => $user['first_name'] . ' ' . $user['last_name']],
  'redirect'   => pop_redirect_after_auth('index.php'),
  'csrf_token' => csrf_token(),
], 201);
