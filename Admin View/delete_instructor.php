<?php

session_start();
require_once __DIR__ . "/../glamfit_connection.php";


if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "No instructor ID provided";
    header("Location: admin-instructors.php");
    exit();
}

$instructor_id = (int)$_GET['id'];


if ($instructor_id <= 0) {
    $_SESSION['error'] = "Invalid instructor ID";
    header("Location: admin-instructors.php");
    exit();
}


$get_instructor = "SELECT first_name, last_name, picture FROM instructor WHERE instructor_id = ?";
$stmt_get = mysqli_prepare($con, $get_instructor);

if (!$stmt_get) {
    $_SESSION['error'] = "Database error: " . mysqli_error($con);
    mysqli_close($con);
    header("Location: admin-instructors.php");
    exit();
}

mysqli_stmt_bind_param($stmt_get, "i", $instructor_id);
mysqli_stmt_execute($stmt_get);
$result = mysqli_stmt_get_result($stmt_get);
$instructor_data = mysqli_fetch_assoc($result);


if (!$instructor_data) {
    $_SESSION['error'] = "Instructor not found";
    mysqli_stmt_close($stmt_get);
    mysqli_close($con);
    header("Location: admin-instructors.php");
    exit();
}

$instructor_name = trim($instructor_data['first_name']) . ' ' . trim($instructor_data['last_name']);
$picture_filename = $instructor_data['picture'];

mysqli_stmt_close($stmt_get);


$delete_query = "DELETE FROM instructor WHERE instructor_id = ?";
$stmt_delete = mysqli_prepare($con, $delete_query);

if (!$stmt_delete) {
    $_SESSION['error'] = "Database error: " . mysqli_error($con);
    mysqli_close($con);
    header("Location: admin-instructors.php");
    exit();
}

mysqli_stmt_bind_param($stmt_delete, "i", $instructor_id);

if (mysqli_stmt_execute($stmt_delete)) {
   
    $affected_rows = mysqli_stmt_affected_rows($stmt_delete);
    
    if ($affected_rows > 0) {
        $_SESSION['success'] = "Instructor '" . htmlspecialchars($instructor_name) . "' has been permanently deleted!";
        
        
        if ($picture_filename && !empty(trim($picture_filename))) {
            $image_path = __DIR__ . "/../pics/instructors/" . trim($picture_filename);
            if (file_exists($image_path)) {
                if (unlink($image_path)) {
                    error_log("Deleted image file: " . $image_path);
                } else {
                    error_log("Failed to delete image file: " . $image_path);
                }
            }
        }
        
        error_log("Instructor deleted: ID=$instructor_id, Name=$instructor_name");
    } else {
        $_SESSION['error'] = "Instructor not found or already deleted";
    }
} else {
    $_SESSION['error'] = "Error deleting instructor: " . mysqli_stmt_error($stmt_delete);
    error_log("Delete instructor error: " . mysqli_stmt_error($stmt_delete));
}

mysqli_stmt_close($stmt_delete);
mysqli_close($con);

header("Location: admin-instructors.php");
exit();
?>