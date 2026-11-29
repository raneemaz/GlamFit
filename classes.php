<?php
require_once __DIR__ . '/includes/booking.php';
require_once __DIR__ . '/includes/images.php';

function esc($s) {
  return e($s);
}

$classes = db_all(
  "SELECT c.class_id, c.name, c.description, c.duration, c.picture,
          CONCAT_WS(' ', i.first_name, i.last_name) AS instructor_name,
          (SELECT GROUP_CONCAT(LEFT(s.day, 3) ORDER BY FIELD(s.day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') SEPARATOR ', ')
             FROM class_session s WHERE s.class_id = c.class_id AND s.is_active = 1) AS days
     FROM `class` c
     LEFT JOIN `instructor` i ON c.instructor_id = i.instructor_id
    WHERE c.is_active = 1
    ORDER BY c.class_id ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Classes</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="classes.css">
  <link rel="stylesheet" href="<?= asset('responsive.css') ?>">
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

<section class="page-header">
  <h2>Our Classes</h2>
  <hr class="a">
  <p>Choose from our wide variety of fitness classes designed to help you reach your goals.</p>
</section>

<section class="class-container">

  <?php if ($classes): ?>
    <?php foreach ($classes as $row): ?>
      <?php
        $img = picture_url($row['picture'] ?? '', 'classes');
        $duration = trim((string)($row['duration'] ?? ''));
        $leftText = ($row['days'] ? $row['days'] . ' · ' : '') . ($duration !== '' ? $duration : 'TBA');
      ?>
      <div class="class-card">
        <img src="<?php echo esc($img); ?>"
             alt="<?php echo esc($row['name']); ?>"
             style="width:300px; height: 185px; border-radius:35px;">

        <h3><?php echo esc($row['name']); ?></h3>

        <p>
          <?php
            if (!empty($row['description'])) {
              echo nl2br(esc($row['description']));
            } else {
              echo "Stay tuned for more details on this class.";
            }
          ?>
        </p>

        <div class="class-meta">
          <span class="class-time"><?php echo esc($leftText); ?></span>
        </div>

        <a href="class_details.php?id=<?php echo (int)$row['class_id']; ?>">
        <button type="button">Book Class</button>

</a>

      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <p style="text-align:center; width:100%;">No classes available yet.</p>
  <?php endif; ?>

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

<script src="<?= asset('glamfit.js') ?>"></script>
</body>
</html>
