<?php require_once 'auth_helpers.php'; ?>
<?php
require_once "glamfit_connection.php";

$sql = "SELECT instructor_id, first_name, last_name, specialty, information, picture
        FROM instructor
        WHERE is_active = 1
        ORDER BY instructor_id ASC";
$res = mysqli_query($con, $sql);

if (!$res) {
  die("Query failed: " . mysqli_error($con));
}

function esc($s) {
  return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GlamFit - Premium Fitness Experience</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="fonts.googleapis.com" rel="stylesheet">

  <link rel="stylesheet" href="team.css">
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
          <li><a href="classes.php" class="nav-link">Classes</a></li>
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

<section id="founders" class="founders">
  <div class="container">
    <h2 class="section-title">Founders</h2>

    <div class="person-block">
      <img src="pics/instructors/Ryan Cole.png" alt="Ryan Cole">
      <div class="person-info">
        <h3>Ryan Cole – Co-Founder &amp; Head Trainer</h3>
        <p>
          Ryan’s philosophy is simple: fitness should challenge you, not overwhelm you.
          With over a decade of coaching experience, he built <span>GlamFit’s</span>
          unique approach — balancing intensity, recovery, and personalized progress.
        </p>
      </div>
    </div>

    <div class="person-block reverse">
      <img src="pics/instructors/Lara Mendez.png" alt="Lara Mendez">
      <div class="person-info">
        <h3>Lara Mendez – Co-Founder &amp; CEO</h3>
        <p>
          Lara founded <span>GlamFit</span> to redefine what a gym could be — a space
          where luxury, wellness, and strength coexist. With a background in fitness
          modeling and wellness management, she turned her vision into a brand that
          inspires confidence, community, and growth.
        </p>
      </div>
    </div>
  </div>
</section>

<section class="instructors">
  <div class="container">
    <h2 class="section-title">Our Coaches</h2>

    <div class="instructors-content">

      <?php while ($row = mysqli_fetch_assoc($res)): ?>
        <?php
          $fullName  = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
          $specialty = $row['specialty'] ?? '';
          $info      = $row['information'] ?? '';
          $img = !empty($row['picture'])
            ? "pics/instructors/" . $row['picture']
            : "pics/instructors/default_instructor.png";
        ?>
        <div class="instructor">
          <img src="<?php echo esc($img); ?>" alt="<?php echo esc($fullName); ?>">
          <h3><?php echo esc($fullName); ?> </h3>
          <br>
           <div class="sp" ><?php echo esc($specialty); ?></div>
          <p><?php echo esc($info); ?></p>
        </div>
      <?php endwhile; ?>

    </div>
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

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
</body>
</html>