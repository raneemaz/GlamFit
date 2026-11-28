<?php
require_once 'auth_helpers.php';
require 'glamfit_connection.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first  = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
    $last   = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
    $email  = isset($_POST['email']) ? trim($_POST['email']) : '';
    $pass   = isset($_POST['password']) ? $_POST['password'] : '';
    $terms  = isset($_POST['terms']) ? $_POST['terms'] : '';

    $age    = isset($_POST['age']) ? (int)$_POST['age'] : 0;
    $gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';

    if ($first === '' || $last === '' || $email === '' || $pass === '' || $age <= 0 || $gender === '') {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email.";
    } elseif ($age < 1 || $age > 120) {
        $error = "Please enter a valid age (1–120).";
    } elseif (!in_array($gender, ["Male", "Female"], true)) {
        $error = "Please choose a valid gender.";
    } elseif ($terms !== "on") {
        $error = "You must accept the Terms of Service.";
    } else {
        $check = $con->prepare("SELECT user_id FROM user WHERE email = ? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $res = $check->get_result();

        if ($res && $res->num_rows > 0) {
            $error = "This email is already registered.";
        } else {

            $hashed = password_hash($pass, PASSWORD_DEFAULT);

            $ins = $con->prepare("
                INSERT INTO user (first_name, last_name, email, password, age, gender)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $ins->bind_param("ssssis", $first, $last, $email, $hashed, $age, $gender);

            if ($ins->execute()) {
                $new_id = $con->insert_id;
                $_SESSION['user_id']    = (int)$new_id;
                $_SESSION['user_name']  = $first . " " . $last;
                $_SESSION['user_email'] = $email;
                $target = pop_redirect_after_auth('index.php');
                header("Location: " . $target);
                exit;

            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="register.css">
</head>

<body>

<header class="header">
    <div class="container">
        <h1 class="logo">
            <img src="Icons/Logo-dbg.png" alt="GlamFit Logo" style="height:100px;">
        </h1>

        <nav class="nav">
            <ul class="nav-list">
                <li><a href="index.php" class="nav-link">Home</a></li>
                <li><a href="learn_more.php" class="nav-link">About us</a></li>
                <li><a href="classes.php" class="nav-link">Classes</a></li>
                <li><a href="index.php#contact" class="nav-link">Contact</a></li>
            </ul>
        </nav>
    </div>
</header>

<section class="register-section">

    <div class="register-left">
        <img src="pics/registration.png" class="register-image" alt="registration image">
        <div class="text-overlay">
            <h1>Welcome</h1>
            <hr>
            <p>Discover a new kind of fitness experience.</p>
        </div>
    </div>

    <div class="register-right">

        <div class="auth-toggle">
            <div class="toggle-slider"></div>
            <a href="login.php" class="auth-toggle-btn link-btn">Login</a>
            <button class="auth-toggle-btn active" type="button">Registration</button>
        </div>

        <?php if ($error !== ""): ?>
            <div class="php-msg php-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form action="registration.php" method="post">
            <label for="first-name">First Name:</label>
            <input type="text" id="first-name" name="first_name" value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">

        <br><br>

            <label for="last-name">Last Name:</label>
            <input type="text" id="last-name" name="last_name" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">

            <br><br>

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">

            <br><br>

            <label for="password">Password:</label>
            <input type="password" id="password" name="password">

            <br><br>

            <div class="ag-row">

  <div class="ag-field">
    <label for="age">Age:</label>
    <input
      type="number"
      id="age"
      name="age"
      min="1"
      max="120"
      value="<?php echo isset($_POST['age']) ? htmlspecialchars($_POST['age']) : ''; ?>"
      required
    >
  </div>

  <div class="ag-field">
    <label for="gender">Gender:</label>
    <select id="gender" name="gender" required>
      <option value="">Choose</option>
      <option value="Male" <?php echo (isset($_POST['gender']) && $_POST['gender'] === "Male") ? "selected" : ""; ?>>
        Male
      </option>
      <option value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] === "Female") ? "selected" : ""; ?>>
        Female
      </option>
    </select>
  </div>

</div>

            <br><br>
            <label>
                <input type="checkbox" name="terms" <?php echo (isset($_POST['terms']) ? 'checked' : ''); ?>>
                Accept <a href="#">Terms of Service</a>
            </label>

            <br><br>

            <button type="submit">Join GlamFit</button>
        </form>

    </div>
</section>

<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-logo">
                    <img src="Icons/Logo-dbg.png" alt="GlamFit Logo" style="height:80px;">
                </div>
                <p class="footer-tagline">Transform your body, elevate your mind. Join <i>GlamFit</i> and discover the strength within you.</p>

                <a href="#"><img src="Icons/instagram-icon.png" width="36"></a>
                <a href="#"><img src="Icons/facebook-icon.png" width="36"></a>
                <a href="#"><img src="Icons/tiktok-icon.png" width="36"></a>
            </div>

            <div class="footer-section">
                <h2 class="footer-title">Quick Links</h2>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="classes.php">Classes</a></li>
                    <li><a href="learn_more.php">About</a></li>
                    <li><a href="index.php#contact">Contact</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h2 class="footer-title">Contact Info</h2>
                <ul class="footer-info">
                    <li class="info"><img src="Icons/location.png" width="20"> 123 Fitness Street, Gym City, GC 12345</li>
                    <li class="info"><img src="Icons/phone.png" width="20"> (555) 123-4567</li>
                    <li class="info"><img src="Icons/email.png" width="20"> info@glamfit.com</li>
                </ul>
            </div>

            <div class="footer-section">
                <h2 class="footer-title">Gym Hours</h2>
                <ul class="footer-info">
                    <li class="time">Mon - Fri: 5:00 AM - 11:00 PM</li>
                    <li class="time">Sat - Sun: 6:00 AM - 10:00 PM</li>
                </ul>
            </div>
        </div>

        <hr class="f">
        <div class="finish">
            <p>&copy; 2025 GlamFit. All Rights Reserved.</p>
            <p>Privacy Policy | Terms of Service</p>
        </div>
    </div>
</footer>

</body>
</html>