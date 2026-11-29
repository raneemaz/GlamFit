<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_login('my_activity.php');
$userId = current_user_id();

// Unenroll (POST only, with CSRF token). The same action is available as POST api/bookings/unenroll.php.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  if (($_POST['action'] ?? '') === 'unenroll') {
    try {
      $b = unenroll($userId, post_int('booking_id'));
      flash('success', 'You have been unenrolled from ' . $b['name']
        . ($b['day'] ? ' (' . $b['day'] . ' ' . format_time($b['time']) . ')' : '') . '. Your seat was released.');
    } catch (AppError $e) {
      flash('error', $e->getMessage());
    }
  }
  redirect('my_activity.php');
}

$flashes = take_flashes();
$overview = member_overview($userId);
$enrollments = $overview['enrollments'];
$membership  = $overview['membership'];
$payments    = $overview['payments'];
$activity    = $overview['activity'];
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
  <title>My Classes &amp; Activity | GlamFit</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/css/classes.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/my-activity.css') ?>">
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
  <h2>My Classes &amp; Activity</h2>
  <hr class="a">
  <p>Hi <?php echo e($_SESSION['user_name'] ?? ''); ?>, here are your classes, membership and payments.</p>
</section>

<main class="activity-page">

  <?php foreach (($flashes['success'] ?? []) as $msg): ?>
    <p class="activity-msg activity-success" role="status"><?php echo e($msg); ?></p>
  <?php endforeach; ?>
  <?php foreach (($flashes['error'] ?? []) as $msg): ?>
    <p class="activity-msg activity-error" role="alert"><?php echo e($msg); ?></p>
  <?php endforeach; ?>

  <section class="activity-card">
    <h3>My enrolled classes</h3>
    <?php if (!$enrollments): ?>
      <p class="muted">You are not enrolled in any class yet. <a href="classes.php">Browse classes</a></p>
    <?php else: ?>
      <div class="table-scroll">
        <table class="activity-table" data-empty="You are not enrolled in any class right now. Browse classes to book one.">
          <thead>
            <tr><th>Class</th><th>When</th><th>Instructor</th><th>Enrolled on</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($enrollments as $en): ?>
              <tr data-row>
                <td><a href="class_details.php?id=<?php echo (int)$en['class_id']; ?>"><?php echo e($en['name']); ?></a>
                  <span class="muted"><?php echo e($en['category']); ?></span></td>
                <td><?php echo e(when_text($en['day'], $en['time'])); ?>
                  <?php if ($en['duration']): ?><span class="muted"><?php echo e($en['duration']); ?></span><?php endif; ?></td>
                <td><?php echo e($en['instructor_name'] ?: '—'); ?></td>
                <td><?php echo e(date('M j, Y', strtotime($en['created_at']))); ?></td>
                <td>
                  <form method="post" action="my_activity.php" data-api="api/bookings/unenroll.php" data-on-success="remove"
                        onsubmit="return confirm('Unenroll from this class? Your seat will be given to someone else. Payments are not refunded automatically.');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="unenroll">
                    <input type="hidden" name="booking_id" value="<?php echo (int)$en['booking_id']; ?>">
                    <button type="submit" class="unenroll-btn">Unenroll</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="activity-card">
    <h3>My membership</h3>
    <?php if (!$membership): ?>
      <p class="muted">You don't have a membership. <a href="monthlyMembership.php">See membership plans</a></p>
    <?php else: ?>
      <p>
        <strong><?php echo e($membership['plan_type']); ?></strong>
        <span class="status status-<?php echo e($membership['status']); ?>"><?php echo e(ucfirst($membership['status'])); ?></span>
      </p>
      <p class="muted">
        <?php echo e(date('M j, Y', strtotime($membership['starts_at']))); ?>
        – <?php echo $membership['ends_at'] ? e(date('M j, Y', strtotime($membership['ends_at']))) : 'no end date'; ?>
        · <?php echo e(money($membership['price'])); ?>
      </p>
      <?php if ($membership['status'] !== 'active' && $membership['status'] !== 'frozen'): ?>
        <p><a href="monthlyMembership.php">Renew or choose a new plan</a></p>
      <?php endif; ?>
    <?php endif; ?>
  </section>

  <section class="activity-card">
    <h3>Payments</h3>
    <?php if (!$payments): ?>
      <p class="muted">No payments yet.</p>
    <?php else: ?>
      <div class="table-scroll">
        <table class="activity-table">
          <thead>
            <tr><th>Date</th><th>For</th><th>Method</th><th>Amount</th><th>Reference</th></tr>
          </thead>
          <tbody>
            <?php foreach ($payments as $p): ?>
              <tr>
                <td><?php echo e(date('M j, Y g:i A', strtotime($p['created_at']))); ?></td>
                <td><?php echo e($p['item'] ?: ($p['purpose'] === 'class' ? 'Class (removed)' : 'Membership')); ?>
                  <?php if ($p['day']): ?><span class="muted"><?php echo e($p['day'] . ' ' . format_time($p['time'])); ?></span><?php endif; ?></td>
                <td><?php echo e(payment_method_label($p['method'])); ?></td>
                <td><?php echo e(money($p['amount'])); ?><?php echo $p['status'] === 'refunded' ? ' <span class="muted">(refunded)</span>' : ''; ?></td>
                <td class="muted"><?php echo e($p['reference']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="activity-card">
    <h3>Activity</h3>
    <?php if (!$activity): ?>
      <p class="muted">Nothing here yet.</p>
    <?php else: ?>
      <ul class="activity-timeline">
        <?php foreach ($activity as $a): ?>
          <li class="kind-<?php echo e($a['kind']); ?>">
            <span class="when"><?php echo e(date('M j, Y g:i A', strtotime($a['at']))); ?></span>
            <span class="what"><?php echo e(activity_text($a)); ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

</main>

<?php include __DIR__ . '/includes/views/site_footer.php'; ?>

<script src="<?= asset('assets/js/glamfit.js') ?>"></script>
</body>
</html>
