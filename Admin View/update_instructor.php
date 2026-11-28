<?php

session_start();
require_once __DIR__ . "/../glamfit_connection.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $instructor_id = (int)($_POST['instructor_id'] ?? 0);
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $specialty = trim($_POST['specialty'] ?? '');
    $information = trim($_POST['information'] ?? '');
    
    
    $errors = [];
    
    if ($instructor_id <= 0) {
        $errors[] = "Invalid instructor ID";
    }
    
    if (empty($first_name)) {
        $errors[] = "First name is required";
    }
    
    if (empty($last_name)) {
        $errors[] = "Last name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($specialty)) {
        $errors[] = "Specialty is required";
    }
    
    if (empty($information)) {
        $errors[] = "Information is required";
    }
    
    
    if (empty($errors)) {
        $check_email = "SELECT instructor_id FROM instructor WHERE email = ? AND instructor_id != ?";
        $stmt_check = mysqli_prepare($con, $check_email);
        mysqli_stmt_bind_param($stmt_check, "si", $email, $instructor_id);
        mysqli_stmt_execute($stmt_check);
        $result_check = mysqli_stmt_get_result($stmt_check);
        
        if (mysqli_num_rows($result_check) > 0) {
            $errors[] = "Email already exists";
        }
        mysqli_stmt_close($stmt_check);
    }
    
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode(", ", $errors);
        header("Location: admin-instructors.php");
        exit();
    }
    
    
    $new_picture_filename = null;
    
    if (isset($_FILES['instructor_image']) && $_FILES['instructor_image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024;
        
        if (!in_array($_FILES['instructor_image']['type'], $allowed_types)) {
            $_SESSION['error'] = "Invalid image format. Only JPG, PNG, GIF, and WEBP are allowed.";
            header("Location: admin-instructors.php");
            exit();
        }
        
        if ($_FILES['instructor_image']['size'] > $max_size) {
            $_SESSION['error'] = "Image file is too large. Maximum size is 5MB.";
            header("Location: admin-instructors.php");
            exit();
        }
        
        $target_dir = __DIR__ . "/../pics/instructors/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['instructor_image']['name'], PATHINFO_EXTENSION));
        $new_filename = 'instructor_' . uniqid() . '_' . time() . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['instructor_image']['tmp_name'], $target_file)) {
            
            $old_image_query = "SELECT picture FROM instructor WHERE instructor_id = ?";
            $stmt_img = mysqli_prepare($con, $old_image_query);
            mysqli_stmt_bind_param($stmt_img, "i", $instructor_id);
            mysqli_stmt_execute($stmt_img);
            $result_img = mysqli_stmt_get_result($stmt_img);
            $row_img = mysqli_fetch_assoc($result_img);
            $old_image = $row_img ? $row_img['picture'] : null;
            
            
            if ($old_image && !empty($old_image)) {
                $old_file = $target_dir . $old_image;
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }
            
            $new_picture_filename = $new_filename;
            mysqli_stmt_close($stmt_img);
        } else {
            $_SESSION['error'] = "Failed to upload image.";
            header("Location: admin-instructors.php");
            exit();
        }
    }
    
    
    if ($new_picture_filename) {
        
        $query = "UPDATE instructor 
                  SET first_name = ?, last_name = ?, email = ?, specialty = ?, information = ?, picture = ?
                  WHERE instructor_id = ?";
        
        $stmt = mysqli_prepare($con, $query);
        mysqli_stmt_bind_param($stmt, "ssssssi", $first_name, $last_name, $email, $specialty, $information, $new_picture_filename, $instructor_id);
    } else {
        
        $query = "UPDATE instructor 
                  SET first_name = ?, last_name = ?, email = ?, specialty = ?, information = ?
                  WHERE instructor_id = ?";
        
        $stmt = mysqli_prepare($con, $query);
        mysqli_stmt_bind_param($stmt, "sssssi", $first_name, $last_name, $email, $specialty, $information, $instructor_id);
    }
    
    if (!$stmt) {
        $_SESSION['error'] = "Database error: " . mysqli_error($con);
        header("Location: admin-instructors.php");
        exit();
    }
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "Instructor '" . htmlspecialchars($first_name . ' ' . $last_name) . "' has been updated successfully!";
    } else {
        $_SESSION['error'] = "Error updating instructor: " . mysqli_stmt_error($stmt);
        
        
        if ($new_picture_filename) {
            $failed_file = __DIR__ . "/../pics/instructors/" . $new_picture_filename;
            if (file_exists($failed_file)) {
                unlink($failed_file);
            }
        }
    }
    
    mysqli_stmt_close($stmt);
    mysqli_close($con);
    
    header("Location: admin-instructors.php");
    exit();
    
} else {
    $_SESSION['error'] = "Invalid request method";
    header("Location: admin-instructors.php");
    exit();
}
?>