<?php
// GET api/session.php — who is logged in, plus the CSRF token for POST calls.
require __DIR__ . '/_init.php';
api_method('GET');

$user = null;
if (is_logged_in()) {
  $user = ['id' => current_user_id(), 'name' => $_SESSION['user_name'] ?? '', 'email' => $_SESSION['user_email'] ?? ''];
}
api_ok([
  'role'       => current_role(),
  'user'       => $user,
  'csrf_token' => csrf_token(),
]);
