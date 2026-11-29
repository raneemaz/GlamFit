<?php
require_once __DIR__ . '/includes/bootstrap.php';

$classes = public_classes();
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
  <title>Classes</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/css/classes.css') ?>">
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

<?php include __DIR__ . '/includes/views/site_footer.php'; ?>

<script src="<?= asset('assets/js/glamfit.js') ?>"></script>
</body>
</html>
