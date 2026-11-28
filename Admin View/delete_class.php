<?php

session_start();
require_once __DIR__ . "/../glamfit_connection.php";


if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "No class ID provided";
    header("Location: admin-classes.php");
    exit();
}

$class_id = (int)$_GET['id'];


if ($class_id <= 0) {
    $_SESSION['error'] = "Invalid class ID";
    header("Location: admin-classes.php");
    exit();
}


$get_class_query = "SELECT name, picture FROM class WHERE class_id = ?";
$stmt_get = mysqli_prepare($con, $get_class_query);

if (!$stmt_get) {
    $_SESSION['error'] = "Database error: " . mysqli_error($con);
    header("Location: admin-classes.php");
    exit();
}

mysqli_stmt_bind_param($stmt_get, "i", $class_id);
mysqli_stmt_execute($stmt_get);
$result = mysqli_stmt_get_result($stmt_get);
$class_data = mysqli_fetch_assoc($result);

if (!$class_data) {
    $_SESSION['error'] = "Class not found";
    mysqli_stmt_close($stmt_get);
    mysqli_close($con);
    header("Location: admin-classes.php");
    exit();
}

$class_name = $class_data['name'];
$picture_path = $class_data['picture'];

mysqli_stmt_close($stmt_get);


$delete_query = "DELETE FROM class WHERE class_id = ?";
$stmt_delete = mysqli_prepare($con, $delete_query);

if (!$stmt_delete) {
    $_SESSION['error'] = "Database error: " . mysqli_error($con);
    mysqli_close($con);
    header("Location: admin-classes.php");
    exit();
}

mysqli_stmt_bind_param($stmt_delete, "i", $class_id);

if (mysqli_stmt_execute($stmt_delete)) {
    $_SESSION['success'] = "Class '" . htmlspecialchars($class_name) . "' has been permanently deleted!";
    
    
    if ($picture_path && file_exists($picture_path)) {
        if (unlink($picture_path)) {
            error_log("Deleted image file: $picture_path");
        } else {
            error_log("Failed to delete image file: $picture_path");
        }
    }
    
    error_log("Class deleted: ID=$class_id, Name=$class_name");
} else {
    $_SESSION['error'] = "Error deleting class: " . mysqli_stmt_error($stmt_delete);
    error_log("MySQL Error: " . mysqli_stmt_error($stmt_delete));
}

mysqli_stmt_close($stmt_delete);
mysqli_close($con);

header("Location: admin-classes.php");
exit();

?>
