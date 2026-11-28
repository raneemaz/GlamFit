<?php
require_once 'auth_helpers.php';

require 'glamfit_connection.php';

function esc($s) {
  return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function classImageSrc($filename) {
  $filename = trim((string)$filename);
  if ($filename === '') return "pics/classes/default_class.jpg";
  if (strpos($filename, 'pics/') === 0 || strpos($filename, 'pics\\') === 0) {
    return str_replace('\\', '/', $filename);
  }
  return "pics/classes/" . $filename;
}
$featuredClasses = [];
$sql = "SELECT class_id, name, description, duration, picture
        FROM `class`
        WHERE is_active = 1
        ORDER BY class_id ASC
        LIMIT 3";

$res = mysqli_query($con, $sql);
if ($res) {
  while ($row = mysqli_fetch_assoc($res)) {
    $featuredClasses[] = $row;
  }
}
$contactErrors  = $_SESSION['contact_errors'] ?? [];
$contactOld     = $_SESSION['contact_old'] ?? ['name'=>'', 'phone'=>'', 'message'=>''];
$contactSuccess = $_SESSION['contact_success'] ?? '';

unset($_SESSION['contact_errors'], $_SESSION['contact_old'], $_SESSION['contact_success']);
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
  <link rel="stylesheet" href="homePage.css">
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

  <section id="home" class="hero">
    <div class="hero-overlay">
      <img src="pics/homepagepic1.png" alt="hp1" style="width:539px; height: 813px;">
    </div>
    <div class="hero-content">
      <h2 class="hero-title">Elevate your fitness, exude timeless elegance.</h2>
      <p class="hero-subtitle">From yoga mats to barbells — find your balance, find your strength.</p>
      <a href="#classes" class="btn-btn-primary">Get Started</a>
    </div>
  </section>

  <section id="about-us" class="about-us">
    <div class="container2">
      <h2 class="section-title" style="text-decoration: none;">About Us</h2>
      <hr class="a">
      <div class="about-content">
        <p>Welcome to <i>GlamFit</i>, where fitness meets elegance, and every workout is designed to empower your body and mind.</p>
        <p>We believe fitness isn't just about training — it's about confidence, balance, and lifestyle.</p>
        <p>At <i>GlamFit</i>, you'll find a space that blends strength and serenity — from high-intensity bodybuilding and cardio sessions to relaxing yoga and pilates classes.</p>
        <p>Our mission is simple: to help you feel powerful, look amazing, and live well.</p>
        <p>Because at <i>GlamFit</i>, strong looks good on you.</p>
        <div><a href="learn_more.php" class="btn-btn-primary">Learn More</a></div>
      </div>
    </div>

    <div class="stats-grid">
      <div class="stat-box">
        <img src="Icons/Group 76.svg">
        <h3 class="stat-number">3000+</h3>
        <p class="stat-label">Active Members</p>
      </div>
      <div class="stat-box">
        <img src="Icons/Group 77.svg">
        <h3 class="stat-number">100+</h3>
        <p class="stat-label">Weekly Classes</p>
      </div>
      <div class="stat-box">
        <img src="Icons/Group 78.svg">
        <h3 class="stat-number">30+</h3>
        <p class="stat-label">Expert Coaches</p>
      </div>
      <div class="stat-box">
        <img src="Icons/Group 79.svg">
        <h3 class="stat-number">1500+</h3>
        <p class="stat-label">Success Stories</p>
      </div>
    </div>

    <div class="why-choose-section">
      <h2 class="section-title" style="text-decoration: none;">Why Choose GlamFit?</h2>
      <hr class="w">
      <div class="features-grid">
        <div class="feature-box">
          <img src="Icons/Group 80.svg" width="120" height="122">
          <h3>High-Intensity Training</h3>
          <p>Push your limits with our HIIT classes designed for maximum results.</p>
        </div>
        <div class="feature-box">
          <img src="Icons/Group 81.svg" width="120" height="122">
          <h3>Mindful Wellness</h3>
          <p>Balance body and mind with yoga and meditation sessions.</p>
        </div>
        <div class="feature-box">
          <img src="Icons/Group 82.svg" width="120" height="122">
          <h3>Personal Goals</h3>
          <p>Achieve your fitness goals with personalized coaching and support.</p>
        </div>
      </div>
    </div>

  </section>

  <section id="classes" class="classes">
  <div class="container">
    <h2 class="section-title">Explore Our Programs</h2>
    <hr class="e">
    
    <div class="programs-grid">

      <?php if (!empty($featuredClasses)): ?>
        <?php foreach ($featuredClasses as $c): ?>
          <?php
            $img = classImageSrc($c['picture'] ?? '');
            $duration = trim((string)($c['duration'] ?? ''));
            $durationText = $duration !== '' ? $duration : 'TBA';

            $desc = trim((string)($c['description'] ?? ''));
            if ($desc === '') {
              $desc = "Stay tuned for more details on this class.";
            }
          ?>

          <div class="program-card">
            <img src="<?php echo esc($img); ?>"
                 alt="<?php echo esc($c['name']); ?>"
                 style="width:296px; height:182px; border-radius:35px;">

            <h3><?php echo esc($c['name']); ?></h3>
            <p><?php echo esc($desc); ?></p>

            <div class="program-info">
              <span class="program-duration"><?php echo esc($durationText); ?></span>
            </div>
            <a href="class_details.php?id=<?php echo (int)$c['class_id']; ?>" class="btn-btn-primary">Book Class</a>
          </div>

        <?php endforeach; ?>
      <?php else: ?>
        <p style="text-align:center; width:100%;">No classes available yet.</p>
      <?php endif; ?>

    </div>

    <div class="view-all-container">
      <a href="classes.php" class="btn-btn-secondary">View All Classes</a>
    </div>
  </div>
</section>

  <section id="contact" class="contact">
    <div class="container">
      <h2 class="section-title">Get in Touch</h2>
      <hr class="g">

      <div class="container5">

        <form class="contact-form" method="post" action="contact.php">
          <?php if (!empty($contactErrors['global'])): ?>
            <div style="color:#DB0000; margin-bottom:12px; font-size:14px;">
              <?php echo htmlspecialchars($contactErrors['global']); ?>
            </div>
          <?php endif; ?>

          <?php if (!empty($contactSuccess)): ?>
            <div style="color:#22c55e; margin-bottom:12px; font-size:14px;">
              <?php echo htmlspecialchars($contactSuccess); ?>
            </div>
          <?php endif; ?>

          <div class="form-group">
            <label for="name">Name:</label>
            <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($contactOld['name']); ?>">
            <?php if (!empty($contactErrors['name'])): ?>
              <small style="color:#DB0000;"><?php echo htmlspecialchars($contactErrors['name']); ?></small>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label for="phone">Phone Number:</label>
            <input type="text" id="phone" name="phone" required inputmode="numeric" pattern="[0-9]{8}" maxlength="8" minlength="8"
             value="<?php echo htmlspecialchars($contactOld['phone']); ?>"
              oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,8)"
            >
            <?php if (!empty($contactErrors['phone'])): ?>
              <small style="color:#DB0000;"><?php echo htmlspecialchars($contactErrors['phone']); ?></small>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label for="message">Message:</label>
            <textarea id="message" name="message" rows="5" required><?php echo htmlspecialchars($contactOld['message']); ?></textarea>
            <?php if (!empty($contactErrors['message'])): ?>
              <small style="color:#DB0000;"><?php echo htmlspecialchars($contactErrors['message']); ?></small>
            <?php endif; ?>
          </div>

          <button type="submit" class="btn-btn-primary">Send Message</button>
        </form>

        <div class="contact-image">
          <img src="pics/homepagepic2.png" alt="Contact Us" style="width:583px; height:630px;">
        </div>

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