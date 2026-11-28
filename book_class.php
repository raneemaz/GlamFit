<?php
session_start();
require 'glamfit_connection.php';
require_once 'auth_helpers.php';

$class_id = isset($_POST['class_id']) ? (int)$_POST['class_id'] : 0;
if ($class_id <= 0) {
  header("Location: classes.php");
  exit;
}
header("Location: book_class_start.php?class_id=" . $class_id);

exit;
?>