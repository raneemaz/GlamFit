<?php
session_start();
require 'glamfit_connection.php';
require_once 'auth_helpers.php';

$class_id   = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;

if ($class_id <= 0) {
  header("Location: classes.php");
  exit;
}


$stmt = mysqli_prepare($con, "SELECT name, price FROM `class` WHERE class_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $class_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$row) {
  header("Location: classes.php");
  exit;
}

$class_name = $row['name'] ?? 'Class';
$price      = isset($row['price']) ? (float)$row['price'] : 20.00;


$_SESSION['purchase_type']      = 'class_booking';
$_SESSION['pending_class_id']   = $class_id;
$_SESSION['pending_session_id'] = ($session_id > 0) ? $session_id : null;


$_SESSION['plan_type']  = "Class Booking: " . $class_name;
$_SESSION['plan_price'] = $price;


$_SESSION['payment_back'] = 'class_details.php?id=' . $class_id;


if (!is_logged_in()) {
  set_redirect_after_auth('choose_payment.php');
  header("Location: joinas.php");
  exit;
}

header("Location: choose_payment.php");
exit;
