<?php
require_once __DIR__ . '/includes/bootstrap.php';

$res = public_instructors();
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
  <title>GlamFit - Premium Fitness Experience</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= asset('assets/css/team.css') ?>">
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

      <?php foreach ($res as $row): ?>
        <?php
          $fullName  = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
          $specialty = $row['specialty'] ?? '';
          $info      = $row['information'] ?? '';
          $img = picture_url($row['picture'] ?? '', 'instructors', 'Icons/profile.png');
        ?>
        <div class="instructor">
          <img src="<?php echo esc($img); ?>" alt="<?php echo esc($fullName); ?>">
          <h3><?php echo esc($fullName); ?> </h3>
          <br>
           <div class="sp" ><?php echo esc($specialty); ?></div>
          <p><?php echo esc($info); ?></p>
        </div>
      <?php endforeach; ?>

    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/views/site_footer.php'; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
</body>
</html>