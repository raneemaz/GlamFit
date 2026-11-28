<?php require_once 'auth_helpers.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GlamFit - Premium Fitness Experience</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="learn-more.css">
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
          <?php if (!is_logged_in()): ?>
          <li><a href="joinas.php" class="btn-btn-primary">Join Now</a></li>
        <?php else: ?>
          <li><a href="logout.php" class="btn-btn-primary">Logout</a></li>
        <?php endif; ?>
        </ul>
      </nav>
    </div>
  </header>


  <section id="about-us" class="about-us">
    <div class="container2">
      <h2 class="section-title" style="text-decoration: none;">About Us</h2>
      <hr class="a">
      <div class="about-content">
        
        <p>Welcome to <i>GlamFit</i>, where fitness meets elegance, and every workout is designed to empower your body and mind.</p>
        
        <p>We believe fitness isn't just about training — it's about confidence, balance, and lifestyle.</p>
        
        <p>At <i>GlamFit</i>, you'll find a space that blends strength and serenity — from high-intensity bodybuilding and cardio sessions to relaxing yoga and pilates classes. Whether you're here to build, tone, or simply move, our expert coaches will guide you toward your personal goals in an environment that feels both modern and motivating.</p>
        
        <p>Our mission is simple: to help you feel powerful, look amazing, and live well.</p>
        
        <p>Because at <i>GlamFit</i>, strong looks good on you.</p>
      
        <div><a href="team.php" class="btn-btn-primary">Our Team</a></div>
        
      </div>
    </div>
  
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

      <div class="finish" >
        <p style="margin: 0; font-size: 15px;">&copy; 2025 GlamFit. All Rights Reserved.</p>
        <p style="margin: 0; font-size: 15px;">Privacy Policy | Terms of Service</p>
      </div>

    </div>
  </footer>


<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

  <script src="glamfit.js"></script>
</body>
</html>