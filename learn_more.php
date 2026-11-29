<?php require_once __DIR__ . '/includes/bootstrap.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <script src="<?= asset('assets/js/theme-init.js') ?>"></script>
  <link rel="icon" href="<?= asset('favicon.ico') ?>" sizes="16x16 32x32 48x48">
  <link rel="icon" type="image/png" sizes="256x256" href="<?= asset('assets/img/favicon.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset('assets/img/favicon.png') ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GlamFit - Premium Fitness Experience</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= asset('assets/css/about.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/ui.css') ?>">
  <script src="<?= asset('assets/js/ui.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">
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
  </section>

<?php include __DIR__ . '/includes/views/site_footer.php'; ?>


<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

  <script src="<?= asset('assets/js/glamfit.js') ?>"></script>
</body>
</html>