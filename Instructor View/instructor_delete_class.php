<?php
session_start();
require_once __DIR__ . "/../glamfit_connection.php";

if (!isset($_SESSION['instructor_id'])) {
  $_SESSION['error'] = "Please login first.";
  header("Location: instructor-login.php");
  exit();
}

$instructor_id = (int)$_SESSION['instructor_id'];

if (!isset($_GET['id']) || empty($_GET['id'])) {
  $_SESSION['error'] = "No class ID provided";
  header("Location: instructor-classes.php");
  exit();
}

$class_id = (int)$_GET['id'];
if ($class_id <= 0) {
  $_SESSION['error'] = "Invalid class ID";
  header("Location: instructor-classes.php");
  exit();
}

$get_class_query = "SELECT name, picture FROM class WHERE class_id = ? AND instructor_id = ? LIMIT 1";
$stmt_get = mysqli_prepare($con, $get_class_query);

if (!$stmt_get) {
  $_SESSION['error'] = "Database error: " . mysqli_error($con);
  header("Location: instructor-classes.php");
  exit();
}

mysqli_stmt_bind_param($stmt_get, "ii", $class_id, $instructor_id);
mysqli_stmt_execute($stmt_get);
$result = mysqli_stmt_get_result($stmt_get);
$class_data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt_get);

if (!$class_data) {
  $_SESSION['error'] = "Class not found or not yours.";
  mysqli_close($con);
  header("Location: instructor-classes.php");
  exit();
}

$class_name = $class_data['name'];
$picture_path = $class_data['picture'];

$delete_query = "DELETE FROM class WHERE class_id = ? AND instructor_id = ?";
$stmt_delete = mysqli_prepare($con, $delete_query);

if (!$stmt_delete) {
  $_SESSION['error'] = "Database error: " . mysqli_error($con);
  mysqli_close($con);
  header("Location: instructor-classes.php");
  exit();
}

mysqli_stmt_bind_param($stmt_delete, "ii", $class_id, $instructor_id);

if (mysqli_stmt_execute($stmt_delete)) {
  $_SESSION['success'] = "Class '" . htmlspecialchars($class_name) . "' has been permanently deleted!";

  if ($picture_path) {
    $root = realpath(__DIR__ . "/..");
    if ($root !== false) {
      $abs = $root . DIRECTORY_SEPARATOR . str_replace(["/", "\\"], DIRECTORY_SEPARATOR, ltrim($picture_path, "/\\"));
      if (file_exists($abs)) unlink($abs);
    }
  }
} else {
  $_SESSION['error'] = "Error deleting class: " . mysqli_stmt_error($stmt_delete);
}

mysqli_stmt_close($stmt_delete);
mysqli_close($con);

header("Location: instructor-classes.php");
exit();
