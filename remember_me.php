<?php
session_start();
require_once 'glamfit_connection.php';

if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {

    $user_id = (int) $_COOKIE['remember_me'];

    if ($user_id > 0) {
        $stmt = mysqli_prepare($con, "SELECT user_id, first_name, last_name, email FROM user WHERE user_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($res)) {
            $_SESSION['user_id'] = $row['user_id'];
            $_SESSION['user_name'] = $row['first_name'] . " " . $row['last_name'];
            $_SESSION['user_email'] = $row['email'];

            header("Location: index.php");
            exit;
        }
    }
    setcookie("remember_me", "", time() - 3600, "/");
}

header("Location: index.php");
exit;