<?php
/**
 * Booking, checkout and payment rules in one place.
 *
 * Model:
 *  - A class has one or more weekly sessions (class_session: day + time).
 *  - A member enrolls in ONE session; `bookings` is the only enrollment table
 *    (status 'enrolled' or 'cancelled').
 *  - Every purchase writes a row in `payments`.
 *  - Seats are counted from active bookings (not a hand-kept counter), inside
 *    a transaction that locks the session row, so two people cannot take the
 *    last seat at the same time.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/payouts.php';

const GF_WEEKDAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

/** Membership plans: the only place prices are defined. */
const GF_PLANS = [
  'monthly_basic'  => ['label' => 'Monthly Basic Membership',  'period' => 'monthly', 'price' => 39],
  'monthly_silver' => ['label' => 'Monthly Silver Membership', 'period' => 'monthly', 'price' => 59],
  'monthly_gold'   => ['label' => 'Monthly Gold Membership',   'period' => 'monthly', 'price' => 89],
  'yearly_basic'   => ['label' => 'Yearly Basic Membership',   'period' => 'yearly',  'price' => 150],
  'yearly_silver'  => ['label' => 'Yearly Silver Membership',  'period' => 'yearly',  'price' => 300],
  'yearly_gold'    => ['label' => 'Yearly Gold Membership',    'period' => 'yearly',  'price' => 500],
];

const GF_PAYMENT_METHODS = [
  'whish' => 'Whish Money',
  'omt'   => 'OMT',
  'bob'   => 'Bank of Beirut',
];

class BookingError extends RuntimeException {}

/* ------------------------------------------------------------------ */
/* Reading                                                             */
/* ------------------------------------------------------------------ */

/** Active sessions of a class with seats taken/left, in week order. */
function class_sessions(int $classId, int $userId = 0): array {
  return db_all(
    "SELECT s.session_id, s.day, s.time, s.duration, s.capacity,
            (SELECT COUNT(*) FROM bookings b WHERE b.session_id = s.session_id AND b.status = 'enrolled') AS taken,
            (SELECT COUNT(*) FROM bookings b WHERE b.session_id = s.session_id AND b.status = 'enrolled' AND b.user_id = ?) AS mine
       FROM class_session s
      WHERE s.class_id = ? AND s.is_active = 1
      ORDER BY FIELD(s.day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), s.time",
    [$userId, $classId]
  );
}

/** The member's current membership (active or frozen, not past its end date), or null. */
function current_membership(int $userId): ?array {
  // Lazily mark finished memberships as expired so status is always truthful.
  db_run("UPDATE memberships SET status = 'expired' WHERE user_id = ? AND status = 'active' AND ends_at IS NOT NULL AND ends_at < NOW()", [$userId]);
  return db_one(
    "SELECT * FROM memberships
      WHERE user_id = ? AND status IN ('active','frozen') AND (ends_at IS NULL OR ends_at >= NOW())
      ORDER BY starts_at DESC LIMIT 1",
    [$userId]
  );
}

/**
 * Membership tiers whose plan includes classes at no extra cost
 * (Silver: "Access to all classes", Gold: "Unlimited gym & class access").
 * Basic members still pay per class.
 */
const GF_CLASS_INCLUDED_TIERS = ['Silver', 'Gold'];

/** The member's active (not frozen) membership if it includes classes, else null. */
function membership_including_classes(int $userId): ?array {
  if ($userId <= 0) return null;
  $m = current_membership($userId);
  if (!$m || $m['status'] !== 'active') return null;
  foreach (GF_CLASS_INCLUDED_TIERS as $tier) {
    if (stripos((string)$m['plan_type'], $tier) !== false) return $m;
  }
  return null;
}

function payment_method_label(?string $method): string {
  if ($method === 'membership') return 'Included in membership';
  if ($method === 'legacy') return 'Before records';
  return GF_PAYMENT_METHODS[$method] ?? ucfirst((string)$method);
}

function format_time(?string $t): string {
  $t = trim((string)$t);
  if ($t === '') return 'TBA';
  $ts = strtotime($t);
  return $ts ? date('g:i A', $ts) : $t;
}

/* ------------------------------------------------------------------ */
/* Checkout (what the member is about to pay for), kept in the session */
/* ------------------------------------------------------------------ */

/** Validates a class + session choice and stores it as the pending checkout. */
function start_class_checkout(int $classId, int $sessionId, int $userId = 0): array {
  $row = db_one(
    "SELECT c.class_id, c.name, c.price, s.session_id, s.day, s.time, s.capacity,
            (SELECT COUNT(*) FROM bookings b WHERE b.session_id = s.session_id AND b.status = 'enrolled') AS taken
       FROM class c JOIN class_session s ON s.class_id = c.class_id
      WHERE c.class_id = ? AND s.session_id = ? AND c.is_active = 1 AND s.is_active = 1",
    [$classId, $sessionId]
  );
  if (!$row) {
    throw new BookingError('Please choose one of the available days and times.');
  }
  if ((int)$row['taken'] >= (int)$row['capacity']) {
    throw new BookingError('Sorry, that session is full. Please pick another day or time.');
  }
  if ($userId > 0 && db_value("SELECT 1 FROM bookings WHERE user_id = ? AND session_id = ? AND status = 'enrolled'", [$userId, $sessionId])) {
    throw new BookingError('You are already enrolled in this session.');
  }
  $checkout = [
    'type'       => 'class',
    'class_id'   => (int)$row['class_id'],
    'session_id' => (int)$row['session_id'],
    'label'      => $row['name'] . ' — ' . $row['day'] . ' ' . format_time($row['time']),
    'amount'     => (float)$row['price'],
    'back'       => 'class_details.php?id=' . (int)$row['class_id'],
    'included'   => false,
  ];
  $m = membership_including_classes($userId);
  if ($m) {
    // Covered by a Silver/Gold membership: nothing to pay.
    $checkout['included'] = true;
    $checkout['amount'] = 0.0;
    $checkout['membership_label'] = $m['plan_type'];
  }
  $_SESSION['checkout'] = $checkout;
  return $checkout;
}

function start_membership_checkout(string $planKey, int $userId): array {
  if (!isset(GF_PLANS[$planKey])) {
    throw new BookingError('Unknown membership plan.');
  }
  if ($userId > 0 && current_membership($userId)) {
    throw new BookingError('You already have a membership. You can buy a new one after it ends.');
  }
  $plan = GF_PLANS[$planKey];
  $checkout = [
    'type'   => 'membership',
    'plan'   => $planKey,
    'label'  => $plan['label'],
    'amount' => (float)$plan['price'],
    'back'   => $plan['period'] === 'yearly' ? 'yearlyMembership.php' : 'monthlyMembership.php',
  ];
  $_SESSION['checkout'] = $checkout;
  return $checkout;
}

function pending_checkout(): ?array {
  $c = $_SESSION['checkout'] ?? null;
  return is_array($c) && isset($c['type'], $c['label'], $c['amount']) ? $c : null;
}

/* ------------------------------------------------------------------ */
/* Completing a payment                                                */
/* ------------------------------------------------------------------ */

/**
 * Charges the pending checkout and creates the booking or membership.
 * Prices are re-read from the database / plan list, never trusted from the session.
 * Returns the payment reference.
 */
function complete_checkout(int $userId, string $method, ?string $payerName, ?string $payerPhone): string {
  $checkout = pending_checkout();
  if (!$checkout) {
    throw new BookingError('There is nothing to pay for. Please choose a class or membership first.');
  }
  if (!isset(GF_PAYMENT_METHODS[$method]) && $method !== 'membership') {
    throw new BookingError('Unknown payment method.');
  }

  $pdo = db();
  $pdo->beginTransaction();
  try {
    $reference = 'GF-' . strtoupper(bin2hex(random_bytes(5)));

    if ($checkout['type'] === 'class') {
      // Lock the session row: concurrent bookings for it wait here.
      $s = db_one(
        "SELECT s.session_id, s.capacity, c.class_id, c.price
           FROM class_session s JOIN class c ON c.class_id = s.class_id
          WHERE s.session_id = ? AND c.class_id = ? AND s.is_active = 1 AND c.is_active = 1
          FOR UPDATE",
        [(int)$checkout['session_id'], (int)$checkout['class_id']]
      );
      if (!$s) {
        throw new BookingError('This session is no longer available.');
      }
      $taken = (int)db_value("SELECT COUNT(*) FROM bookings WHERE session_id = ? AND status = 'enrolled'", [$s['session_id']], 0);
      if ($taken >= (int)$s['capacity']) {
        throw new BookingError('Sorry, that session just became full. You have not been charged.');
      }
      if (db_value("SELECT 1 FROM bookings WHERE user_id = ? AND session_id = ? AND status = 'enrolled'", [$userId, $s['session_id']])) {
        throw new BookingError('You are already enrolled in this session. You have not been charged.');
      }

      // Re-check membership coverage inside the transaction (it may have been frozen meanwhile).
      $covered = membership_including_classes($userId) !== null;
      if ($covered) {
        $method = 'membership';
        $payerName = $payerName !== '' ? $payerName : null;
        $payerPhone = $payerPhone !== '' ? $payerPhone : null;
      } elseif ($method === 'membership') {
        throw new BookingError('Your membership does not include classes any more. Please choose a payment method.');
      }
      $amount = $covered ? 0 : $s['price'];

      db_run("INSERT INTO bookings (user_id, class_id, session_id, status) VALUES (?, ?, ?, 'enrolled')",
             [$userId, $s['class_id'], $s['session_id']]);
      $bookingId = (int)$pdo->lastInsertId();

      db_run("INSERT INTO payments (user_id, purpose, booking_id, amount, instructor_payout, method, payer_name, payer_phone, reference)
              VALUES (?, 'class', ?, ?, ?, ?, ?, ?, ?)",
             [$userId, $bookingId, $amount, instructor_payout_for($method, (float)$amount), $method, $payerName, $payerPhone, $reference]);

    } elseif ($checkout['type'] === 'membership') {
      $planKey = (string)($checkout['plan'] ?? '');
      if ($method === 'membership') {
        throw new BookingError('Please choose a payment method.');
      }
      if (!isset(GF_PLANS[$planKey])) {
        throw new BookingError('Unknown membership plan.');
      }
      $plan = GF_PLANS[$planKey];

      // Lock the member row so two tabs cannot buy two memberships at once.
      db_one('SELECT user_id FROM `user` WHERE user_id = ? FOR UPDATE', [$userId]);
      if (current_membership($userId)) {
        throw new BookingError('You already have a membership. You have not been charged.');
      }

      $start = new DateTime('now');
      $end = (clone $start)->modify($plan['period'] === 'yearly' ? '+1 year' : '+1 month');
      db_run("INSERT INTO memberships (user_id, plan_type, price, period, starts_at, ends_at, status)
              VALUES (?, ?, ?, ?, ?, ?, 'active')",
             [$userId, $plan['label'], $plan['price'], $plan['period'], $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')]);
      $membershipId = (int)$pdo->lastInsertId();

      db_run("INSERT INTO payments (user_id, purpose, membership_id, amount, method, payer_name, payer_phone, reference)
              VALUES (?, 'membership', ?, ?, ?, ?, ?, ?)",
             [$userId, $membershipId, $plan['price'], $method, $payerName, $payerPhone, $reference]);
    } else {
      throw new BookingError('Unknown purchase.');
    }

    $pdo->commit();
    unset($_SESSION['checkout']);
    return $reference;
  } catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
  }
}

/* ------------------------------------------------------------------ */
/* Unenrolling                                                         */
/* ------------------------------------------------------------------ */

/** Cancels one of the member's own active bookings and frees the seat. */
function unenroll(int $userId, int $bookingId): array {
  $b = db_one(
    "SELECT b.booking_id, c.name, s.day, s.time
       FROM bookings b
       JOIN class c ON c.class_id = b.class_id
       LEFT JOIN class_session s ON s.session_id = b.session_id
      WHERE b.booking_id = ? AND b.user_id = ? AND b.status = 'enrolled'",
    [$bookingId, $userId]
  );
  if (!$b) {
    throw new BookingError('That enrollment was not found or is already cancelled.');
  }
  db_run("UPDATE bookings SET status = 'cancelled', cancelled_at = NOW() WHERE booking_id = ? AND user_id = ?", [$bookingId, $userId]);
  return $b;
}

/* ------------------------------------------------------------------ */
/* Payment form handling (shared by whish_pay / omt_pay / bob_pay)     */
/* ------------------------------------------------------------------ */

/**
 * Validates the payment form. On success: charges, redirects to success.php.
 * On failure: returns an error message for the page to show.
 */
function handle_payment_post(string $method): string {
  csrf_verify();
  $name  = post_str('full_name', 120);
  $phone = preg_replace('/\D/', '', post_str('phone', 20));
  $acct  = preg_replace('/\s/', '', post_str('account_number', 40));

  if ($name === '' || $phone === '' || $acct === '') {
    return 'Please fill in all fields.';
  }
  if (!preg_match("/^[\p{L}][\p{L} '\-]{1,119}$/u", $name)) {
    return 'Please enter the full name on the account.';
  }
  if (!preg_match('/^(03|70|71|76|78|79|81)\d{6}$/', $phone)) {
    return 'Please enter a valid 8-digit Lebanese mobile number.';
  }
  if (!preg_match('/^\d{6,20}$/', $acct)) {
    return 'The account number must be 6–20 digits.';
  }

  try {
    // The account number is only checked, never stored.
    $ref = complete_checkout(current_user_id(), $method, $name, $phone);
  } catch (BookingError $e) {
    return $e->getMessage();
  }
  redirect('success.php?ref=' . urlencode($ref));
  return '';
}

/** "5 min ago", "3 h ago", "Nov 2" — short relative time for activity lists. */
function time_ago(?string $datetime): string {
  $ts = $datetime ? strtotime($datetime) : false;
  if (!$ts) return '';
  $d = time() - $ts;
  if ($d < 60) return 'just now';
  if ($d < 3600) return floor($d / 60) . ' min ago';
  if ($d < 86400) return floor($d / 3600) . ' h ago';
  if ($d < 7 * 86400) return floor($d / 86400) . ' d ago';
  return date('M j', $ts);
}

/**
 * Latest booking / payment events for the dashboards.
 * $instructorId = 0 → whole gym (admin); otherwise only that instructor's classes.
 */
function recent_activity(int $instructorId = 0, int $limit = 6): array {
  $classFilter = $instructorId > 0 ? ' AND c.instructor_id = ' . (int)$instructorId : '';
  $sql = "
    SELECT * FROM (
      SELECT 'enrolled' AS kind, b.created_at AS at, CONCAT(u.first_name, ' ', u.last_name) AS who, c.name AS item, s.day, NULL AS amount
        FROM bookings b JOIN `user` u ON u.user_id = b.user_id JOIN class c ON c.class_id = b.class_id
        LEFT JOIN class_session s ON s.session_id = b.session_id
       WHERE 1 = 1 $classFilter
      UNION ALL
      SELECT 'unenrolled', b.cancelled_at, CONCAT(u.first_name, ' ', u.last_name), c.name, s.day, NULL
        FROM bookings b JOIN `user` u ON u.user_id = b.user_id JOIN class c ON c.class_id = b.class_id
        LEFT JOIN class_session s ON s.session_id = b.session_id
       WHERE b.status = 'cancelled' AND b.cancelled_at IS NOT NULL $classFilter";
  if ($instructorId === 0) {
    $sql .= "
      UNION ALL
      SELECT 'membership', p.created_at, CONCAT(u.first_name, ' ', u.last_name), m.plan_type, NULL, p.amount
        FROM payments p JOIN `user` u ON u.user_id = p.user_id JOIN memberships m ON m.membership_id = p.membership_id
       WHERE p.purpose = 'membership' AND p.method <> 'legacy'";
  }
  $sql .= ") t WHERE at IS NOT NULL ORDER BY at DESC LIMIT " . (int)$limit;
  return db_all($sql);
}

/** Renders the dashboard "Recent activity" card. */
function render_recent_activity(array $rows): void {
  echo '<div class="card recent-card"><div class="classes-header"><h2>Recent Activity</h2></div>';
  if (!$rows) {
    echo '<p class="recent-empty">No bookings yet. New enrollments will show up here.</p></div>';
    return;
  }
  echo '<ul class="recent-list">';
  foreach ($rows as $r) {
    $slot = $r['day'] ? ' (' . $r['day'] . ')' : '';
    switch ($r['kind']) {
      case 'enrolled':   $text = $r['who'] . ' joined ' . $r['item'] . $slot; $dot = 'ok'; break;
      case 'unenrolled': $text = $r['who'] . ' left ' . $r['item'] . $slot; $dot = 'warn'; break;
      default:           $text = $r['who'] . ' bought ' . $r['item']; $dot = 'money';
    }
    echo '<li><span class="recent-dot recent-' . $dot . '"></span><span class="recent-what">' . e($text)
       . '</span><span class="recent-when">' . e(time_ago($r['at'])) . '</span></li>';
  }
  echo '</ul></div>';
}
