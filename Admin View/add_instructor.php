<?php

session_start();
require_once __DIR__ . "/../glamfit_connection.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $specialty = trim($_POST['specialty'] ?? '');
    $information = trim($_POST['information'] ?? '');
    
    
    $default_password = password_hash('123456', PASSWORD_DEFAULT);
    
    
    $errors = [];
    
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
        $check_email = "SELECT instructor_id FROM instructor WHERE email = ?";
        $stmt_check = mysqli_prepare($con, $check_email);
        mysqli_stmt_bind_param($stmt_check, "s", $email);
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
    

    $picture_filename = null;
    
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
        
        
        $instructor_name = strtolower($first_name . '_' . $last_name);
        $instructor_name = preg_replace('/[^a-z0-9_]/', '', $instructor_name); 
        
        
        $new_filename = $instructor_name . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        
        $counter = 1;
        while (file_exists($target_file)) {
            $new_filename = $instructor_name . '_' . $counter . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;
            $counter++;
        }
        
    
        if (move_uploaded_file($_FILES['instructor_image']['tmp_name'], $target_file)) {
        
            $picture_filename = $new_filename;
        } else {
            $_SESSION['error'] = "Failed to upload image.";
            header("Location: admin-instructors.php");
            exit();
        }
    }
    

    $query = "INSERT INTO instructor (
                first_name, 
                last_name, 
                email, 
                password,
                specialty, 
                information, 
                picture, 
                is_active,
                created_at
              ) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())";
    
    $stmt = mysqli_prepare($con, $query);
    
    if (!$stmt) {
        $_SESSION['error'] = "Database error: " . mysqli_error($con);
        header("Location: admin-instructors.php");
        exit();
    }
    
    mysqli_stmt_bind_param(
        $stmt, 
        "sssssss", 
        $first_name,
        $last_name,
        $email,
        $default_password,
        $specialty,
        $information,
        $picture_filename
    );
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "Instructor '" . htmlspecialchars($first_name . ' ' . $last_name) . "' has been added successfully! Default password: 123456";
    } else {
        $_SESSION['error'] = "Error adding instructor: " . mysqli_stmt_error($stmt);
        
        
        if ($picture_filename && file_exists($target_dir . $picture_filename)) {
            unlink($target_dir . $picture_filename);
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