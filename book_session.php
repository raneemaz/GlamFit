<?php
session_start();
require 'glamfit_connection.php';
require_once 'auth_helpers.php';

$session_id = isset($_POST['session_id']) ? (int)$_POST['session_id'] : 0;
if ($session_id <= 0) {
  header("Location: classes.php");
  exit;
}
$stmt = mysqli_prepare($con, "SELECT class_id FROM `class_session` WHERE session_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $session_id);
mysqli_stmt_execute($stmt);
$r = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($r);

if (!$row) {
  header("Location: classes.php");
  exit;
}

$class_id = (int)$row['class_id'];
header("Location: book_class_start.php?class_id=" . $class_id . "&session_id=" . $session_id);

exit;
?>