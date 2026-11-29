<?php
require_once __DIR__ . '/includes/booking.php';

$id = get_int('id');
if ($id <= 0) {
  redirect('classes.php');
}

$row = db_one(
  "SELECT c.class_id, c.name, c.description, c.category, c.price, c.picture,
          CONCAT_WS(' ', i.first_name, i.last_name) AS instructor_name,
          i.information AS instructor_info
     FROM `class` c
     LEFT JOIN `instructor` i ON c.instructor_id = i.instructor_id
    WHERE c.is_active = 1 AND c.class_id = ?
    LIMIT 1",
  [$id]
);
if (!$row) {
  redirect('classes.php');
}

$sessions = class_sessions($id, current_user_id());
$flashes = take_flashes();

$pic = ltrim(trim((string)($row['picture'] ?? '')), "/\\");
if ($pic === '') {
  $img = "pics/classes/default_class.jpg";
} elseif (strpos($pic, '/') === false && strpos($pic, '\\') === false) {
  $img = "pics/classes/" . $pic;
} else {
  $img = str_replace('\\', '/', $pic);
}
$price = (float)$row['price'];
$priceText = rtrim(rtrim(number_format($price, 2), '0'), '.');
// Silver/Gold members book classes at no extra cost.
$coveredBy = membership_including_classes(current_user_id());
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo e($row['name']); ?> | GlamFit</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= asset('book_class.css') ?>" />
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
      <?php include __DIR__ . '/includes/site_nav.php'; ?>
    </nav>
  </div>
</header>

<div class="back-link">
  <a class="back-btn" href="classes.php">← Back to Classes</a>
</div>

<section class="class-detail">
  <div class="class-main">
    <img 
      src="<?php echo e($img); ?>" 
      alt="<?php echo e($row['name']); ?>"
      onerror="this.src='pics/classes/default_class.jpg';"
    >

    <?php if (!empty($row['category'])): ?>
      <span><?php echo e($row['category']); ?></span>
    <?php endif; ?>

    <h2><?php echo e($row['name']); ?></h2>

    <p>Instructor: <?php echo e($row['instructor_name']); ?></p>

    <h3>About This Class</h3>
    <p><?php echo nl2br(e($row['description'])); ?></p>

    <h3>About Your Instructor</h3>
    <p><?php echo nl2br(e($row['instructor_info'])); ?></p>
  </div>
  <div class="class-info">
    <h3>Class Information</h3>

    <?php foreach (($flashes['error'] ?? []) as $msg): ?>
      <p class="booking-msg booking-error" role="alert"><?php echo e($msg); ?></p>
    <?php endforeach; ?>
    <?php foreach (($flashes['success'] ?? []) as $msg): ?>
      <p class="booking-msg booking-success" role="status"><?php echo e($msg); ?></p>
    <?php endforeach; ?>

    <p><strong>Price</strong><br>
      <?php if ($coveredBy): ?>
        <span style="text-decoration:line-through;">$<?php echo e($priceText); ?></span>
        <span style="color:red; font-weight:700;">Included in your <?php echo e($coveredBy['plan_type']); ?></span>
      <?php else: ?>
        <span style="color:red; font-weight:700;">$<?php echo e($priceText); ?></span>
      <?php endif; ?>
    </p>

    <?php if (count($sessions) === 0): ?>

      <p><strong>Schedule</strong><br>No days have been scheduled for this class yet. Please check back soon.</p>

    <?php else: ?>

      <form method="post" action="book_class_start.php" class="session-picker">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="class_id" value="<?php echo (int)$row['class_id']; ?>">

        <p><strong>Choose a day and time</strong></p>

        <?php $firstOpen = true; ?>
        <?php foreach ($sessions as $s): ?>
          <?php
            $left = max(0, (int)$s['capacity'] - (int)$s['taken']);
            $mine = (int)$s['mine'] > 0;
            $disabled = $left === 0 || $mine;
            $checked = !$disabled && $firstOpen;
            if ($checked) $firstOpen = false;
          ?>
          <label class="session-option<?php echo $disabled ? ' is-disabled' : ''; ?>">
            <input type="radio" name="session_id" value="<?php echo (int)$s['session_id']; ?>"
              <?php echo $disabled ? 'disabled' : ''; ?> <?php echo $checked ? 'checked' : ''; ?> required>
            <span class="session-when">
              <?php echo e($s['day']); ?> · <?php echo e(format_time($s['time'])); ?>
              <small>(<?php echo e($s['duration']); ?>)</small>
            </span>
            <span class="session-seats">
              <?php if ($mine): ?>
                You're enrolled
              <?php elseif ($left === 0): ?>
                Full
              <?php else: ?>
                <?php echo $left; ?> / <?php echo (int)$s['capacity']; ?> spots left
              <?php endif; ?>
            </span>
          </label>
        <?php endforeach; ?>

        <?php if ($firstOpen): ?>
          <p>All sessions are full<?php echo is_logged_in() ? ' or you are already enrolled' : ''; ?>.</p>
        <?php else: ?>
          <div class="button">
            <button type="submit" class="book-btn"><?php echo $coveredBy ? 'Book (included)' : 'Book for $' . e($priceText); ?></button>
          </div>
        <?php endif; ?>
      </form>

    <?php endif; ?>

    <?php if (is_logged_in()): ?>
      <p><a href="my_activity.php" class="my-classes-link">View my classes &amp; activity</a></p>
    <?php endif; ?>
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
        <a href="#"><img src="Icons/instagram-icon.png" width="36" height="36" alt="Instagram"></a>
        <a href="#"><img src="Icons/facebook-icon.png" width="36" height="36" alt="Facebook"></a>
        <a href="#"><img src="Icons/tiktok-icon.png" width="36" height="36" alt="Tiktok"></a>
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
          <div class="info">
            <a href="#"><img src="Icons/location.png" width="20" height="20" alt="location"></a>
            <li>123 Fitness Street, Gym City, GC 12345</li>
          </div>
          <div class="info">
            <a href="#"><img src="Icons/phone.png" width="20" height="20" alt="phone"></a>
            <li>(555) 123-4567</li>
          </div>
          <div class="info">
            <a href="#"><img src="Icons/email.png" width="20" height="20" alt="email"></a>
            <li>info@glamfit.com</li>
          </div>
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
      <p style="margin: 0; font-size: 15px;">&copy; 2025 GlamFit. All Rights Reserved.</p>
      <p style="margin: 0; font-size: 15px;">Privacy Policy | Terms of Service</p>
    </div>
  </div>
</footer>

</body>
</html>