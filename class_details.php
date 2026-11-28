<?php require_once 'auth_helpers.php'; ?>
<?php
require 'glamfit_connection.php';

function esc($s) {
  return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  header("Location: classes.php");
  exit;
}
$sql = "SELECT
          c.class_id,
          c.name,
          c.description,
          c.day,
          c.time,
          c.duration,
          c.category,
          c.price,
          c.picture,
          c.capacity,
          c.booked_count,
          CONCAT_WS(' ', i.first_name, i.last_name) AS instructor_name,
          i.information AS instructor_info
        FROM `class` c
        LEFT JOIN `instructor` i ON c.instructor_id = i.instructor_id
        WHERE c.is_active = 1 AND c.class_id = ?
        LIMIT 1";

$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);

if (!$row) {
  mysqli_close($con);
  header("Location: classes.php");
  exit;
}
$sessions = [];
if ($stmtS = mysqli_prepare($con, "
  SELECT session_id, day, time, duration, capacity, booked_count
  FROM `class_session`
  WHERE class_id = ? AND is_active = 1
  ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), time
")) {
  mysqli_stmt_bind_param($stmtS, "i", $id);
  mysqli_stmt_execute($stmtS);
  $resS = mysqli_stmt_get_result($stmtS);
  while ($s = mysqli_fetch_assoc($resS)) {
    $sessions[] = $s;
  }
}

mysqli_close($con);


$pic = trim((string)($row['picture'] ?? ''));

if ($pic !== '') {
  
  $pic = ltrim($pic, "/\\");
  
  
  if (strpos($pic, '/') === false && strpos($pic, '\\') === false) {
    
    $img = "pics/classes/" . $pic;
  } else {
   
    $img = $pic;
  }
} else {
 
  $img = "pics/classes/default_class.jpg";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo esc($row['name']); ?> | GlamFit</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="book_class.css" />
</head>
<body>

<header class="header">
  <div class="container">
    <h1 class="logo">
      <img src="Icons/Logo-dbg.png" alt="GlamFit Logo" style="height:100px;">
    </h1>
    <nav class="nav">
      <ul class="nav-list">
        <li><a href="index.php#home" class="nav-link">Home</a></li>
        <li><a href="learn_more.php" class="nav-link">About us</a></li>
        <li><a href="classes.php" class="nav-link active">Classes</a></li>
        <li><a href="index.php#contact" class="nav-link">Contact</a></li>
        <?php if (!is_logged_in()): ?>
          <li><a href="joinas.php" class="btn-btn-primary">Join Now</a></li>
        <?php else: ?>
          <li><a href="logout.php" class="btn-btn-primary">Logout</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</header>

<div class="back-link">
  <a class="back-btn" href="classes.php">← Back to Classes</a>
</div>

<section class="class-detail">
  <div class="class-main">
    <img 
      src="<?php echo esc($img); ?>" 
      alt="<?php echo esc($row['name']); ?>"
      onerror="this.src='pics/classes/default_class.jpg';"
    >

    <?php if (!empty($row['category'])): ?>
      <span><?php echo esc($row['category']); ?></span>
    <?php endif; ?>

    <h2><?php echo esc($row['name']); ?></h2>

    <p>Instructor: <?php echo esc($row['instructor_name']); ?></p>

    <h3>About This Class</h3>
    <p><?php echo nl2br(esc($row['description'])); ?></p>

    <h3>About Your Instructor</h3>
    <p><?php echo nl2br(esc($row['instructor_info'])); ?></p>
  </div>
  <div class="class-info">
    <h3>Class Information</h3>

    <?php if (count($sessions) > 0): ?>

      <?php foreach ($sessions as $s): ?>
        <?php $available = max(0, (int)$s['capacity'] - (int)$s['booked_count']); ?>

        <p><strong>Date</strong><br><?php echo esc($s['day']); ?></p>

        <p><strong>Time</strong><br>
          <?php echo esc($s['time']); ?> (<?php echo esc($s['duration']); ?>)
        </p>

        <p><strong>Availability</strong><br>
          <?php echo (int)$available; ?> / <?php echo (int)$s['capacity']; ?> spots available
        </p>

        <p><strong>Price</strong><br>
          <span style="color:red; font-weight:700;">$<?php echo esc($row['price'] ?? '20'); ?></span>
        </p>

        <div class="button">
          
            <a href="book_class_start.php?class_id=<?php echo (int)$row['class_id']; ?>&session_id=<?php echo (int)$s['session_id']; ?>"
            style="display:block; text-align:center;"
          >
            Subscribe for $<?php echo esc($row['price'] ?? '20'); ?>
          </a>
        </div>
       
      <?php endforeach; ?>

    <?php else: ?>

      <p><strong>Date</strong><br>
        <?php echo esc($row['day'] ?: 'TBA'); ?>
      </p>

      <p><strong>Time</strong><br>
        <?php
          $t = trim((string)($row['time'] ?? ''));
          $d = trim((string)($row['duration'] ?? ''));
          echo esc($t ?: 'TBA');
          if ($d !== '') echo " (" . esc($d) . ")";
        ?>
      </p>

      <?php
        $cap = (int)($row['capacity'] ?? 0);
        $booked = (int)($row['booked_count'] ?? 0);
        if ($cap > 0) {
          $available = max(0, $cap - $booked);
      ?>
        <p><strong>Availability</strong><br>
          <?php echo $available; ?> / <?php echo $cap; ?> spots available
        </p>
      <?php } ?>

      <p><strong>Price</strong><br>
        <span style="color:red; font-weight:700;">
          $<?php echo esc($row['price'] ?? '20'); ?>
        </span>
      </p>

      <div class="button">
        
          <a href="book_class_start.php?class_id=<?php echo (int)$row['class_id']; ?>"
          style="display:block; text-align:center;">
          Subscribe for $<?php echo esc($row['price'] ?? '20'); ?>
        </a>
      </div>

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