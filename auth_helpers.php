<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

function is_logged_in() {
  return isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
}

function set_redirect_after_auth($path) {
  $allowed = [
  'index.php',
  'classes.php','class_details.php',
  'joinas.php','login.php','registration.php',
  'choose_payment.php',
  'monthlyMembership.php','yearlyMembership.php',
  'success.php'
];
  if (in_array($path, $allowed, true)) {
    $_SESSION['redirect_after_auth'] = $path;
  }
}

function pop_redirect_after_auth($default = 'index.php') {
  $target = $_SESSION['redirect_after_auth'] ?? $default;
  unset($_SESSION['redirect_after_auth']);
  return $target;
}

function require_login($redirectTarget = 'index.php') {
  if (!is_logged_in()) {
    set_redirect_after_auth($redirectTarget);
    header("Location: joinas.php");
    exit;
  }
}