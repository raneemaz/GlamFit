<?php
require_once __DIR__ . '/includes/booking.php';

require_login('my_activity.php');
$userId = current_user_id();

// Unenroll (POST only, with CSRF token).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  if (($_POST['action'] ?? '') === 'unenroll') {
    try {
      $b = unenroll($userId, post_int('booking_id'));
      flash('success', 'You have been unenrolled from ' . $b['name']
        . ($b['day'] ? ' (' . $b['day'] . ' ' . format_time($b['time']) . ')' : '') . '. Your seat was released.');
    } catch (BookingError $e) {
      flash('error', $e->getMessage());
    }
  }
  redirect('my_activity.php');
}

$flashes = take_flashes();

$enrollments = db_all(
  "SELECT b.booking_id, b.created_at, c.class_id, c.name, c.category,
          CONCAT_WS(' ', i.first_name, i.last_name) AS instructor_name,
          s.day, s.time, s.duration
     FROM bookings b
     JOIN class c ON c.class_id = b.class_id
     LEFT JOIN instructor i ON i.instructor_id = c.instructor_id
     LEFT JOIN class_session s ON s.session_id = b.session_id
    WHERE b.user_id = ? AND b.status = 'enrolled'
    ORDER BY FIELD(s.day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), s.time, c.name",
  [$userId]
);

$membership = current_membership($userId);
if (!$membership) {
  $membership = db_one('SELECT * FROM memberships WHERE user_id = ? ORDER BY starts_at DESC LIMIT 1', [$userId]);
}

$payments = db_all(
  "SELECT p.created_at, p.purpose, p.amount, p.method, p.reference, p.status,
          COALESCE(c.name, m.plan_type) AS item, s.day, s.time
     FROM payments p
     LEFT JOIN bookings b ON b.booking_id = p.booking_id
     LEFT JOIN class c ON c.class_id = b.class_id
     LEFT JOIN class_session s ON s.session_id = b.session_id
     LEFT JOIN memberships m ON m.membership_id = p.membership_id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC",
  [$userId]
);

// One timeline built from the real records (no separate log to drift out of sync).
$activity = db_all(
  "SELECT * FROM (
      SELECT 'enrolled' AS kind, b.created_at AS at, c.name AS item, s.day, s.time, NULL AS amount, NULL AS method
        FROM bookings b JOIN class c ON c.class_id = b.class_id
        LEFT JOIN class_session s ON s.session_id = b.session_id
       WHERE b.user_id = ? AND b.status IN ('enrolled','cancelled')
      UNION ALL
      SELECT 'unenrolled', b.cancelled_at, c.name, s.day, s.time, NULL, NULL
        FROM bookings b JOIN class c ON c.class_id = b.class_id
        LEFT JOIN class_session s ON s.session_id = b.session_id
       WHERE b.user_id = ? AND b.status = 'cancelled' AND b.cancelled_at IS NOT NULL
      UNION ALL
      SELECT 'payment', p.created_at, COALESCE(c.name, m.plan_type), s.day, s.time, p.amount, p.method
        FROM payments p
        LEFT JOIN bookings b ON b.booking_id = p.booking_id
        LEFT JOIN class c ON c.class_id = b.class_id
        LEFT JOIN class_session s ON s.session_id = b.session_id
        LEFT JOIN memberships m ON m.membership_id = p.membership_id
       WHERE p.user_id = ?
      UNION ALL
      SELECT 'membership_started', m.starts_at, m.plan_type, NULL, NULL, NULL, NULL
        FROM memberships m WHERE m.user_id = ?
      UNION ALL
      SELECT CONCAT('membership_', m.status), m.cancelled_at, m.plan_type, NULL, NULL, NULL, NULL
        FROM memberships m WHERE m.user_id = ? AND m.cancelled_at IS NOT NULL
    ) t
    WHERE at IS NOT NULL
    ORDER BY at DESC
    LIMIT 100",
  [$userId, $userId, $userId, $userId, $userId]
);

function money($v): string {
  return '$' . rtrim(rtrim(number_format((float)$v, 2), '0'), '.');
}

function when_text(?string $day, ?string $time): string {
  return $day ? $day . ' · ' . format_time($time) : 'Any day (booked before day selection existed)';
}

function activity_text(array $a): string {
  $slot = $a['day'] ? ' (' . $a['day'] . ' ' . format_time($a['time']) . ')' : '';
  switch ($a['kind']) {
    case 'enrolled':   return 'Enrolled in ' . $a['item'] . $slot;
    case 'unenrolled': return 'Unenrolled from ' . $a['item'] . $slot;
    case 'payment':
      if ($a['method'] === 'membership') {
        return 'Booked ' . $a['item'] . ' with your membership (no charge)';
      }
      return 'Paid ' . money($a['amount']) . ' for ' . $a['item'] . ' via ' . payment_method_label($a['method']);
    case 'membership_started':   return 'Started ' . $a['item'];
    case 'membership_cancelled': return $a['item'] . ' was cancelled';
    case 'membership_frozen':    return $a['item'] . ' was frozen';
    default: return ucfirst(str_replace('_', ' ', $a['kind'])) . ': ' . $a['item'];
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Classes &amp; Activity | GlamFit</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="classes.css">
  <link rel="stylesheet" href="<?= asset('my_activity.css') ?>">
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
        <table class="activity-table">
          <thead>
            <tr><th>Class</th><th>When</th><th>Instructor</th><th>Enrolled on</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($enrollments as $en): ?>
              <tr>
                <td><a href="class_details.php?id=<?php echo (int)$en['class_id']; ?>"><?php echo e($en['name']); ?></a>
                  <span class="muted"><?php echo e($en['category']); ?></span></td>
                <td><?php echo e(when_text($en['day'], $en['time'])); ?>
                  <?php if ($en['duration']): ?><span class="muted"><?php echo e($en['duration']); ?></span><?php endif; ?></td>
                <td><?php echo e($en['instructor_name'] ?: '—'); ?></td>
                <td><?php echo e(date('M j, Y', strtotime($en['created_at']))); ?></td>
                <td>
                  <form method="post" action="my_activity.php"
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
          <li class="info"><img src="Icons/location.png" width="20" height="20" alt=""> 123 Fitness Street, Gym City, GC 12345</li>
          <li class="info"><img src="Icons/phone.png" width="20" height="20" alt=""> (555) 123-4567</li>
          <li class="info"><img src="Icons/email.png" width="20" height="20" alt=""> info@glamfit.com</li>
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
      <p style="margin: 0; font-size: 15px;">&copy; <?php echo date('Y'); ?> GlamFit. All Rights Reserved.</p>
      <p style="margin: 0; font-size: 15px;">Privacy Policy | Terms of Service</p>
    </div>
  </div>
</footer>

<script src="<?= asset('glamfit.js') ?>"></script>
</body>
</html>
