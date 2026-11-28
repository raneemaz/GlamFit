<?php
session_start();
require_once __DIR__ . "/../glamfit_connection.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  $_SESSION['error'] = "Invalid request method";
  header("Location: admin-classes.php");
  exit();
}

$class_id = (int)($_POST['class_id'] ?? 0);
$class_name = mysqli_real_escape_string($con, trim($_POST['class_name'] ?? ''));
$instructor_id = (int)($_POST['instructor_id'] ?? 0);

$selected_days = isset($_POST['days']) && is_array($_POST['days']) ? $_POST['days'] : [];
$days_string = !empty($selected_days) ? implode(', ', $selected_days) : '';

$time = mysqli_real_escape_string($con, trim($_POST['time'] ?? ''));
$duration = mysqli_real_escape_string($con, trim($_POST['duration'] ?? ''));
$description = isset($_POST['description']) ? mysqli_real_escape_string($con, trim($_POST['description'])) : '';
$category = mysqli_real_escape_string($con, trim($_POST['category'] ?? ''));
$capacity = isset($_POST['capacity']) ? (int)$_POST['capacity'] : 20;
$price = (int)($_POST['price'] ?? 20);

$capacity = isset($_POST['capacity']) ? (int)$_POST['capacity'] : $old_capacity;
if ($capacity < 1) $capacity = $old_capacity;

if ($class_id <= 0) $errors[] = "Invalid class ID";
if (empty($class_name)) $errors[] = "Class name is required";
if ($instructor_id <= 0) $errors[] = "Please select a valid instructor";
if (empty($selected_days)) $errors[] = "Please select at least one day";
if (empty($time)) $errors[] = "Time is required";
if (empty($duration)) $errors[] = "Duration is required";
if (empty($category)) $errors[] = "Category is required";
if ($price < 20 || $price > 30) $errors[] = "Price must be between 20 and 30";

if (!empty($errors)) {
  $_SESSION['error'] = implode(", ", $errors);
  header("Location: admin-classes.php");
  exit();
}

$root = realpath(__DIR__ . "/..");
if ($root === false) {
  $_SESSION['error'] = "Server path error.";
  header("Location: admin-classes.php");
  exit();
}

$new_picture = null;


if (isset($_FILES['class_image']) && $_FILES['class_image']['error'] === 0) {
  $max_size = 5 * 1024 * 1024;

  if ($_FILES['class_image']['size'] > $max_size) {
    $_SESSION['error'] = "Image file is too large. Maximum size is 5MB.";
    header("Location: admin-classes.php");
    exit();
  }

  $ext = strtolower(pathinfo($_FILES['class_image']['name'], PATHINFO_EXTENSION));
  $allowed_ext = ['jpg','jpeg','png','gif','webp'];

  if (!in_array($ext, $allowed_ext, true)) {
    $_SESSION['error'] = "Invalid image format. Only JPG, PNG, GIF, and WEBP are allowed.";
    header("Location: admin-classes.php");
    exit();
  }

  $upload_rel_dir = "pics/classes/";
  $upload_abs_dir = $root . DIRECTORY_SEPARATOR . "pics" . DIRECTORY_SEPARATOR . "classes" . DIRECTORY_SEPARATOR;

  if (!is_dir($upload_abs_dir)) {
    mkdir($upload_abs_dir, 0777, true);
  }

  $new_filename = "class_" . uniqid("", true) . "_" . time() . "." . $ext;
  $abs_target = $upload_abs_dir . $new_filename;

  if (!move_uploaded_file($_FILES['class_image']['tmp_name'], $abs_target)) {
    $_SESSION['error'] = "Failed to upload image.";
    header("Location: admin-classes.php");
    exit();
  }

  $new_picture = $upload_rel_dir . $new_filename;


  $old_q = "SELECT picture FROM class WHERE class_id = ?";
  $stmt_old = mysqli_prepare($con, $old_q);
  mysqli_stmt_bind_param($stmt_old, "i", $class_id);
  mysqli_stmt_execute($stmt_old);
  $res_old = mysqli_stmt_get_result($stmt_old);
  $row_old = mysqli_fetch_assoc($res_old);
  mysqli_stmt_close($stmt_old);

  $old_picture = $row_old ? ($row_old['picture'] ?? null) : null;
  if ($old_picture) {
    $old_abs = $root . DIRECTORY_SEPARATOR . str_replace(["/", "\\"], DIRECTORY_SEPARATOR, ltrim($old_picture, "/\\"));
    if (file_exists($old_abs)) unlink($old_abs);
  }
}


if ($new_picture) {
  $query = "UPDATE class
            SET name=?, description=?, category=?, price=?, day=?, time=?, duration=?, instructor_id=?, picture=?
            WHERE class_id=?";
  $stmt = mysqli_prepare($con, $query);
  mysqli_stmt_bind_param($stmt, "ssisssssisi",
    $class_name, $description, $category, $price, $days_string, $time, $duration, $instructor_id, $new_picture, $class_id
  );
} else {
  $query = "UPDATE class
            SET name=?, description=?, category=?, price=?, day=?, time=?, duration=?, instructor_id=?
            WHERE class_id=?";
  $stmt = mysqli_prepare($con, $query);
  mysqli_stmt_bind_param($stmt, "ssissssii",
    $class_name, $description, $category, $price, $days_string, $time, $duration, $instructor_id, $class_id
  );
}

if (!$stmt) {
  $_SESSION['error'] = "Database error: " . mysqli_error($con);
  header("Location: admin-classes.php");
  exit();
}

if (mysqli_stmt_execute($stmt)) {
  $_SESSION['success'] = "Class '" . htmlspecialchars($class_name) . "' has been updated successfully!";
} else {
  $_SESSION['error'] = "Error updating class: " . mysqli_stmt_error($stmt);

 
  if ($new_picture) {
    $abs = $root . DIRECTORY_SEPARATOR . str_replace(["/", "\\"], DIRECTORY_SEPARATOR, ltrim($new_picture, "/\\"));
    if (file_exists($abs)) unlink($abs);
  }
}

mysqli_stmt_close($stmt);
mysqli_close($con);

header("Location: admin-classes.php");
exit();

