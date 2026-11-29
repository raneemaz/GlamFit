<?php
require_once __DIR__ . '/includes/bootstrap.php';

$id = get_int('id');
$row = $id > 0 ? public_class($id) : null;
if (!$row) {
  redirect('classes.php');
}

$sessions = class_sessions($id, current_user_id());
$flashes = take_flashes();

$img = picture_url($row['picture'] ?? '', 'classes');
$price = (float)$row['price'];
$priceText = money_text($price);
// Silver/Gold members book classes at no extra cost.
$coveredBy = membership_including_classes(current_user_id());
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <script src="<?= asset('assets/js/theme-init.js') ?>"></script>
  <link rel="icon" href="<?= asset('favicon.ico') ?>" sizes="16x16 32x32 48x48">
  <link rel="icon" type="image/png" sizes="256x256" href="<?= asset('assets/img/favicon.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset('assets/img/favicon.png') ?>">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo e($row['name']); ?> | GlamFit</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= asset('assets/css/class-details.css') ?>" />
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
        <span style="color:#ff4d4d; font-weight:700;">Included in your <?php echo e($coveredBy['plan_type']); ?></span>
      <?php else: ?>
        <span style="color:#ff4d4d; font-weight:700;">$<?php echo e($priceText); ?></span>
      <?php endif; ?>
    </p>

    <?php if (count($sessions) === 0): ?>

      <p><strong>Schedule</strong><br>No days have been scheduled for this class yet. Please check back soon.</p>

    <?php else: ?>

      <form method="post" action="book_class_start.php" class="session-picker" data-api="api/bookings/start.php" data-on-success="redirect">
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

<?php include __DIR__ . '/includes/views/site_footer.php'; ?>

</body>
</html>