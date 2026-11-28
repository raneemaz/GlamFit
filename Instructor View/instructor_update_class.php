<?php
session_start();
require_once __DIR__ . "/../glamfit_connection.php";

if (!isset($_SESSION['instructor_id'])) {
  $_SESSION['error'] = "Please login first.";
  header("Location: instructor-login.php");
  exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  $_SESSION['error'] = "Invalid request method";
  header("Location: instructor-classes.php");
  exit();
}

$instructor_id = (int)$_SESSION['instructor_id'];
$class_id = isset($_POST['class_id']) ? (int)$_POST['class_id'] : 0;

if ($class_id <= 0) {
  $_SESSION['error'] = "Invalid class ID";
  header("Location: instructor-classes.php");
  exit();
}

$get_q = "SELECT picture, capacity, name FROM class WHERE class_id = ? AND instructor_id = ? LIMIT 1";
$stmt_get = mysqli_prepare($con, $get_q);
if (!$stmt_get) {
  $_SESSION['error'] = "Database error: " . mysqli_error($con);
  header("Location: instructor-classes.php");
  exit();
}
mysqli_stmt_bind_param($stmt_get, "ii", $class_id, $instructor_id);
mysqli_stmt_execute($stmt_get);
$res = mysqli_stmt_get_result($stmt_get);
$old = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt_get);

if (!$old) {
  $_SESSION['error'] = "Class not found or not yours.";
  header("Location: instructor-classes.php");
  exit();
}

$old_picture = $old['picture'];
$old_capacity = (int)$old['capacity'];

$class_name = mysqli_real_escape_string($con, trim($_POST['class_name'] ?? ""));
$selected_days = isset($_POST['days']) && is_array($_POST['days']) ? $_POST['days'] : [];
$days_string = !empty($selected_days) ? implode(', ', $selected_days) : '';

$time = mysqli_real_escape_string($con, trim($_POST['time'] ?? ""));
$duration = mysqli_real_escape_string($con, trim($_POST['duration'] ?? ""));
$description = isset($_POST['description']) ? mysqli_real_escape_string($con, trim($_POST['description'])) : '';
$category = mysqli_real_escape_string($con, trim($_POST['category'] ?? ""));
$price = isset($_POST['price']) ? (int)$_POST['price'] : 20;

$capacity = isset($_POST['capacity']) ? (int)$_POST['capacity'] : $old_capacity;
if ($capacity < 1) $capacity = $old_capacity;

$errors = [];
if (empty($class_name)) $errors[] = "Class name is required";
if (empty($selected_days)) $errors[] = "Please select at least one day";
if (empty($time)) $errors[] = "Time is required";
if (empty($duration)) $errors[] = "Duration is required";
if (empty($category)) $errors[] = "Category is required";
if ($price < 20 || $price > 30) $errors[] = "Price must be between 20 and 30";

if (!empty($errors)) {
  $_SESSION['error'] = implode(", ", $errors);
  header("Location: instructor-classes.php");
  exit();
}

$new_picture = $old_picture;
$uploaded_new = false;

if (isset($_FILES['class_image']) && $_FILES['class_image']['error'] === 0) {
  $max_size = 5 * 1024 * 1024;

  if ($_FILES['class_image']['size'] > $max_size) {
    $_SESSION['error'] = "Image file is too large. Maximum size is 5MB.";
    header("Location: instructor-classes.php");
    exit();
  }

  $ext = strtolower(pathinfo($_FILES['class_image']['name'], PATHINFO_EXTENSION));
  $allowed_ext = ['jpg','jpeg','png','gif','webp'];

  if (!in_array($ext, $allowed_ext, true)) {
    $_SESSION['error'] = "Invalid image format. Only JPG, PNG, GIF, and WEBP are allowed.";
    header("Location: instructor-classes.php");
    exit();
  }

  $root = realpath(__DIR__ . "/..");
  if ($root === false) {
    $_SESSION['error'] = "Server path error.";
    header("Location: instructor-classes.php");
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
    header("Location: instructor-classes.php");
    exit();
  }

  $new_picture = $upload_rel_dir . $new_filename;
  $uploaded_new = true;
}

$upd = "UPDATE class
        SET name = ?, description = ?, category = ?, price = ?, picture = ?, day = ?, time = ?, duration = ?, capacity = ?
        WHERE class_id = ? AND instructor_id = ?";

$stmt = mysqli_prepare($con, $upd);
if (!$stmt) {
  $_SESSION['error'] = "Database error: " . mysqli_error($con);
  header("Location: instructor-classes.php");
  exit();
}

mysqli_stmt_bind_param(
  $stmt,
  "sssissssiii",
  $class_name,
  $description,
  $category,
  $price,
  $new_picture,
  $days_string,
  $time,
  $duration,
  $capacity,
  $class_id,
  $instructor_id
);


if (mysqli_stmt_execute($stmt)) {
  $_SESSION['success'] = "Class '" . htmlspecialchars($class_name) . "' updated successfully!";

  if ($uploaded_new && $old_picture && $old_picture !== $new_picture) {
    $root = realpath(__DIR__ . "/..");
    $abs_old = $root . DIRECTORY_SEPARATOR . str_replace(["/", "\\"], DIRECTORY_SEPARATOR, ltrim($old_picture, "/\\"));
    if (file_exists($abs_old)) unlink($abs_old);
  }
} else {
  $_SESSION['error'] = "Error updating class: " . mysqli_stmt_error($stmt);

  if ($uploaded_new && $new_picture) {
    $root = realpath(__DIR__ . "/..");
    $abs_new = $root . DIRECTORY_SEPARATOR . str_replace(["/", "\\"], DIRECTORY_SEPARATOR, ltrim($new_picture, "/\\"));
    if (file_exists($abs_new)) unlink($abs_new);
  }
}

mysqli_stmt_close($stmt);
mysqli_close($con);

header("Location: instructor-classes.php");
exit();
