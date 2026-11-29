<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
  redirect(pop_redirect_after_auth('index.php'));
}

$error = "";
$fieldErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  try {
    $user = register_member($_POST);
    login_member($user);
    redirect(pop_redirect_after_auth('index.php'));
  } catch (ValidationError $e) {
    $error = $e->getMessage();
    $fieldErrors = $e->fields;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script src="<?= asset('assets/js/theme-init.js') ?>"></script>
    <link rel="icon" href="<?= asset('favicon.ico') ?>" sizes="16x16 32x32 48x48">
    <link rel="icon" type="image/png" sizes="256x256" href="<?= asset('assets/img/favicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= asset('assets/img/favicon.png') ?>">
  <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= asset('assets/css/register.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/ui.css') ?>">
  <script src="<?= asset('assets/js/ui.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">
  <script src="<?= asset('assets/js/glamfit.js') ?>" defer></script>
</head>

<body>

<header class="header">
    <div class="container">
        <h1 class="logo">
            <img src="Icons/Logo-dbg.png" alt="GlamFit Logo" style="height:100px;">
        </h1>

        <nav class="nav">
            <?php include __DIR__ . '/includes/views/site_nav.php'; ?>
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

        <form action="registration.php" method="post" data-api="api/auth/register.php" data-on-success="redirect">
            <?= csrf_field() ?>
            <div class="ag-row">
              <div class="ag-field">
                <label for="first-name">First Name:</label>
                <input type="text" id="first-name" name="first_name" maxlength="100" required autocomplete="given-name" value="<?php echo e($_POST['first_name'] ?? ''); ?>">
              </div>
              <div class="ag-field">
                <label for="last-name">Last Name:</label>
                <input type="text" id="last-name" name="last_name" maxlength="100" required autocomplete="family-name" value="<?php echo e($_POST['last_name'] ?? ''); ?>">
              </div>
            </div>

            <div class="reg-field">
              <label for="email">Email:</label>
              <input type="email" id="email" name="email" maxlength="255" required autocomplete="email" value="<?php echo e($_POST['email'] ?? ''); ?>">
            </div>

            <div class="reg-field">
              <label for="password">Password:</label>
              <input type="password" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
            </div>

            <div class="ag-row">
              <div class="ag-field">
                <label for="age">Age:</label>
                <input type="number" id="age" name="age" min="12" max="100" required value="<?php echo e($_POST['age'] ?? ''); ?>">
              </div>
              <div class="ag-field">
                <label for="gender">Gender:</label>
                <select id="gender" name="gender" required>
                  <option value="">Choose</option>
                  <option value="Male" <?php echo (isset($_POST['gender']) && $_POST['gender'] === "Male") ? "selected" : ""; ?>>Male</option>
                  <option value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] === "Female") ? "selected" : ""; ?>>Female</option>
                </select>
              </div>
            </div>

            <label class="reg-terms">
                <input type="checkbox" name="terms" required <?php echo (isset($_POST['terms']) ? 'checked' : ''); ?>>
                I accept the <a href="terms.php" target="_blank" rel="noopener">membership terms and privacy policy</a>
            </label>

            <button type="submit">Join GlamFit</button>
        </form>

    </div>
</section>

<?php include __DIR__ . '/includes/views/site_footer.php'; ?>

</body>
</html>