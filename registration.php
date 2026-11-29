<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
  redirect(pop_redirect_after_auth('index.php'));
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();

  $first  = post_str('first_name', 100);
  $last   = post_str('last_name', 100);
  $email  = post_str('email', 255);
  $pass   = (string)($_POST['password'] ?? '');
  $terms  = isset($_POST['terms']);
  $age    = post_int('age', 0);
  $gender = post_str('gender', 10);

  $namePattern = "/^[\p{L}][\p{L} '\-]{0,99}$/u";

  if ($first === '' || $last === '' || $email === '' || $pass === '' || $age === 0 || $gender === '') {
    $error = "Please fill in all fields.";
  } elseif (!preg_match($namePattern, $first) || !preg_match($namePattern, $last)) {
    $error = "Names can only contain letters, spaces, apostrophes and hyphens.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Please enter a valid email.";
  } elseif (strlen($pass) < 8 || strlen($pass) > 72) {
    $error = "Password must be between 8 and 72 characters.";
  } elseif ($age < 12 || $age > 100) {
    $error = "Please enter a valid age (12–100).";
  } elseif (!in_array($gender, ["Male", "Female"], true)) {
    $error = "Please choose a valid gender.";
  } elseif (!$terms) {
    $error = "You must accept the Terms of Service.";
  } elseif (db_value('SELECT 1 FROM `user` WHERE email = ? LIMIT 1', [$email])) {
    $error = "This email is already registered. Please log in instead.";
  } else {
    db_run(
      'INSERT INTO `user` (first_name, last_name, email, password, age, gender) VALUES (?, ?, ?, ?, ?, ?)',
      [$first, $last, $email, password_hash($pass, PASSWORD_DEFAULT), $age, $gender]
    );
    $newId = (int)db()->lastInsertId();
    login_member(['user_id' => $newId, 'first_name' => $first, 'last_name' => $last, 'email' => $email]);
    redirect(pop_redirect_after_auth('index.php'));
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
  <link rel="stylesheet" href="<?= asset('responsive.css') ?>">
  <script src="<?= asset('glamfit.js') ?>" defer></script>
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
            <div class="php-msg php-error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form action="registration.php" method="post">
            <?= csrf_field() ?>
            <label for="first-name">First Name:</label>
            <input type="text" id="first-name" name="first_name" maxlength="100" required value="<?php echo e($_POST['first_name'] ?? ''); ?>">

        <br><br>

            <label for="last-name">Last Name:</label>
            <input type="text" id="last-name" name="last_name" maxlength="100" required value="<?php echo e($_POST['last_name'] ?? ''); ?>">

            <br><br>

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" maxlength="255" required value="<?php echo e($_POST['email'] ?? ''); ?>">

            <br><br>

            <label for="password">Password:</label>
            <input type="password" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">

            <br><br>

            <div class="ag-row">

  <div class="ag-field">
    <label for="age">Age:</label>
    <input
      type="number"
      id="age"
      name="age"
      min="12"
      max="100"
      value="<?php echo e($_POST['age'] ?? ''); ?>"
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