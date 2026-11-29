<?php
/**
 * Reports for the Admin and Instructor dashboards: counters, today's sessions, earnings,
 * the yearly subscription history, recent activity and chart series.
 * $instructorId = 0 means "the whole gym" (admin); otherwise only that instructor's classes.
 */

const GF_MONTHS = [
  1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
  7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
];

/** A valid [month, year] from user input, defaulting to the current month. */
function report_period(?int $month, ?int $year): array {
  $m = ($month !== null && $month >= 1 && $month <= 12) ? $month : (int)date('n');
  $y = ($year !== null && $year >= 2000 && $year <= 2100) ? $year : (int)date('Y');
  return [$m, $y];
}

/* ------------------------------------------------------------------ */
/* Dashboards                                                          */
/* ------------------------------------------------------------------ */

/** Admin dashboard counters. */
function gym_counters(): array {
  expire_memberships();
  return [
    'members'       => (int)db_value('SELECT COUNT(*) FROM `user`', [], 0),
    'subscriptions' => (int)db_value("SELECT COUNT(*) FROM memberships WHERE status = 'active' AND (ends_at IS NULL OR ends_at >= NOW())", [], 0),
    'classes'       => (int)db_value('SELECT COUNT(*) FROM class WHERE is_active = 1', [], 0),
    'revenue_month' => (float)db_value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'paid' AND YEAR(created_at) = YEAR(NOW()) AND MONTH(created_at) = MONTH(NOW())", [], 0),
  ];
}

/** Members enrolled in an instructor's classes: total now, and joined in the last 30 days. */
function instructor_counters(int $instructorId): array {
  return [
    'members' => (int)db_value(
      "SELECT COUNT(DISTINCT b.user_id) FROM bookings b JOIN class c ON c.class_id = b.class_id
        WHERE c.instructor_id = ? AND b.status = 'enrolled'",
      [$instructorId], 0
    ),
    'recent_members' => (int)db_value(
      "SELECT COUNT(DISTINCT b.user_id) FROM bookings b JOIN class c ON c.class_id = b.class_id
        WHERE c.instructor_id = ? AND b.status = 'enrolled' AND b.created_at >= (NOW() - INTERVAL 30 DAY)",
      [$instructorId], 0
    ),
  ];
}

/** Sessions scheduled today, with how many members are enrolled in each. */
function todays_sessions(int $instructorId = 0): array {
  $rows = db_all(
    "SELECT c.class_id, c.name AS class_name,
            CONCAT_WS(' ', i.first_name, i.last_name) AS instructor_name,
            s.time AS default_time, s.duration,
            (SELECT COUNT(*) FROM bookings b WHERE b.session_id = s.session_id AND b.status = 'enrolled') AS nb_members
       FROM class_session s
       JOIN class c ON c.class_id = s.class_id
       LEFT JOIN instructor i ON i.instructor_id = c.instructor_id
      WHERE c.is_active = 1 AND s.is_active = 1 AND s.day = ?" . ($instructorId ? ' AND c.instructor_id = ?' : '') . "
      ORDER BY s.time",
    $instructorId ? [date('l'), $instructorId] : [date('l')]
  );
  foreach ($rows as &$r) {
    $r['default_time'] = format_time($r['default_time']);
  }
  return $rows;
}

/** Counters for the Classes pages. */
function class_page_stats(int $instructorId = 0): array {
  $own = $instructorId ? ' AND c.instructor_id = ' . (int)$instructorId : '';
  return [
    'total' => (int)db_value("SELECT COUNT(*) FROM class c WHERE c.is_active = 1$own", [], 0),
    'bookings_today' => (int)db_value(
      "SELECT COUNT(*) FROM bookings b JOIN class c ON c.class_id = b.class_id
        WHERE b.status = 'enrolled' AND DATE(b.created_at) = CURDATE()$own", [], 0),
    'sessions_today' => (int)db_value(
      "SELECT COUNT(*) FROM class_session s JOIN class c ON c.class_id = s.class_id
        WHERE c.is_active = 1 AND s.is_active = 1 AND s.day = ?$own", [date('l')], 0),
    'most_booked' => (string)db_value(
      "SELECT c.name FROM class c JOIN bookings b ON b.class_id = c.class_id AND b.status = 'enrolled'
        WHERE c.is_active = 1$own GROUP BY c.class_id, c.name ORDER BY COUNT(*) DESC LIMIT 1", [], 'N/A'),
  ];
}

/** Members enrolled in each of an instructor's classes (one row per member per class). */
function instructor_class_members(int $instructorId): array {
  $rows = db_all(
    "SELECT c.class_id, c.name AS class_name, c.category,
            u.user_id, u.first_name, u.last_name, u.email, u.age, u.gender,
            s.day, m.status AS subscription_status
       FROM class c
       LEFT JOIN bookings b ON b.class_id = c.class_id AND b.status = 'enrolled'
       LEFT JOIN class_session s ON s.session_id = b.session_id
       LEFT JOIN `user` u ON u.user_id = b.user_id
       LEFT JOIN memberships m ON m.membership_id = (
         SELECT m2.membership_id FROM memberships m2 WHERE m2.user_id = u.user_id
          ORDER BY m2.starts_at DESC, m2.membership_id DESC LIMIT 1)
      WHERE c.instructor_id = ? AND c.is_active = 1
      ORDER BY c.name, u.last_name, u.first_name",
    [$instructorId]
  );
  $byClass = [];
  foreach ($rows as $row) {
    $cid = (int)$row['class_id'];
    if (!isset($byClass[$cid])) {
      $byClass[$cid] = ['name' => $row['class_name'], 'category' => $row['category'], 'members' => []];
    }
    if ($row['user_id']) {
      $byClass[$cid]['members'][] = [
        'name'   => $row['first_name'] . ' ' . $row['last_name'] . ($row['day'] ? ' (' . $row['day'] . ')' : ''),
        'age'    => $row['age'],
        'gender' => $row['gender'],
        'email'  => $row['email'],
        'subscription_status' => $row['subscription_status'] ? ucfirst($row['subscription_status']) : 'No membership',
      ];
    }
  }
  return $byClass;
}

/* ------------------------------------------------------------------ */
/* Money                                                               */
/* ------------------------------------------------------------------ */

/**
 * Gym finances for one month: revenue (all payments), instructor payouts (stored per payment),
 * gym earnings, expenses and net profit, plus the expense rows.
 */
function gym_earnings(int $month, int $year): array {
  $rev = db_one(
    "SELECT COALESCE(SUM(amount), 0) AS total,
            COALESCE(SUM(CASE WHEN purpose = 'class' THEN instructor_payout END), 0) AS payouts
       FROM payments
      WHERE status = 'paid' AND MONTH(created_at) = ? AND YEAR(created_at) = ?",
    [$month, $year]
  );
  $expenses = (float)db_value(
    'SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ?',
    [$month, $year], 0
  );
  $revenue = (float)$rev['total'];
  $payouts = (float)$rev['payouts'];
  return [
    'revenue'  => $revenue,
    'payouts'  => $payouts,
    'gym'      => $revenue - $payouts,
    'expenses' => $expenses,
    'net'      => $revenue - $payouts - $expenses,
    'expense_rows' => db_all(
      "SELECT title, category, amount, DATE_FORMAT(expense_date, '%Y-%m-%d') AS formatted_date, notes
         FROM expenses
        WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ?
        ORDER BY expense_date DESC",
      [$month, $year]
    ),
  ];
}

/** One instructor's earnings per class for a month (paid share + included-booking fees). */
function instructor_earnings(int $instructorId, int $month, int $year): array {
  $rows = db_all(
    "SELECT c.class_id, c.name AS class_name, c.price,
            COUNT(p.payment_id) AS members_booked,
            COALESCE(SUM(p.amount), 0) AS revenue,
            COALESCE(SUM(p.instructor_payout), 0) AS total_earnings
       FROM class c
       LEFT JOIN bookings b ON b.class_id = c.class_id
       LEFT JOIN payments p ON p.booking_id = b.booking_id AND p.status = 'paid'
            AND MONTH(p.created_at) = ? AND YEAR(p.created_at) = ?
      WHERE c.instructor_id = ? AND c.is_active = 1
      GROUP BY c.class_id, c.name, c.price
      ORDER BY c.name",
    [$month, $year, $instructorId]
  );
  $totals = ['price' => 0, 'members' => 0, 'earnings' => 0];
  foreach ($rows as &$row) {
    $row['price'] = (int)$row['price'];
    $row['members_booked'] = (int)$row['members_booked'];
    $row['total_earnings'] = (int)round((float)$row['total_earnings']);
    $totals['price']    += $row['price'];
    $totals['members']  += $row['members_booked'];
    $totals['earnings'] += $row['total_earnings'];
  }
  unset($row);
  $n = count($rows);
  $avgPrice = $n > 0 ? (int)round($totals['price'] / $n) : 0;
  return [
    'classes' => $rows,
    'totals'  => $totals,
    'avg_price' => $avgPrice,
    'per_paid_booking' => (int)round($avgPrice * GF_INSTRUCTOR_SHARE),
  ];
}

/** Membership counts by status, renewals and revenue figures for the Subscriptions page. */
function subscription_summary(int $year): array {
  expire_memberships();
  $c = db_one(
    "SELECT COUNT(*) AS total, SUM(status = 'active') AS active, SUM(status = 'frozen') AS frozen,
            SUM(status = 'expired') AS expired, SUM(status = 'cancelled') AS cancelled
       FROM memberships"
  );
  return [
    'total'     => (int)$c['total'],
    'active'    => (int)$c['active'],
    'frozen'    => (int)$c['frozen'],
    'expired'   => (int)$c['expired'],
    'cancelled' => (int)$c['cancelled'],
    // Members who bought more than one membership over time.
    'renewed'   => (int)db_value('SELECT COUNT(*) FROM (SELECT user_id FROM memberships GROUP BY user_id HAVING COUNT(*) > 1) t', [], 0),
    'revenue_month' => (float)db_value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'paid' AND YEAR(created_at) = YEAR(NOW()) AND MONTH(created_at) = MONTH(NOW())", [], 0),
    'revenue_today' => (float)db_value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'paid' AND DATE(created_at) = CURDATE()", [], 0),
    'revenue_year'  => (float)db_value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'paid' AND YEAR(created_at) = ?", [$year], 0),
    'instructors'   => (int)db_value('SELECT COUNT(*) FROM instructor WHERE is_active = 1', [], 0),
  ];
}

/** "month => row" for a query whose first column is the month number (m). */
function rows_by_month(string $sql, int $year): array {
  $out = [];
  foreach (db_all($sql, [$year]) as $r) {
    $out[(int)$r['m']] = $r;
  }
  return $out;
}

/**
 * The 12-month history table. Each figure is grouped by month on its own query,
 * so joins can't multiply totals.
 */
function subscription_history(int $year): array {
  $rev      = rows_by_month("SELECT MONTH(created_at) m, SUM(amount) v FROM payments WHERE status = 'paid' AND YEAR(created_at) = ? GROUP BY m", $year);
  $members  = rows_by_month("SELECT MONTH(starts_at) m, COUNT(DISTINCT user_id) v FROM memberships WHERE YEAR(starts_at) = ? GROUP BY m", $year);
  $spent    = rows_by_month("SELECT MONTH(expense_date) m, SUM(amount) v FROM expenses WHERE YEAR(expense_date) = ? GROUP BY m", $year);
  $classes  = rows_by_month("SELECT MONTH(created_at) m, COUNT(DISTINCT class_id) v FROM bookings WHERE YEAR(created_at) = ? GROUP BY m", $year);
  $canceled = rows_by_month("SELECT MONTH(cancelled_at) m, COUNT(*) v FROM bookings WHERE status = 'cancelled' AND YEAR(cancelled_at) = ? GROUP BY m", $year);
  $subs     = rows_by_month(
    "SELECT MONTH(starts_at) m, SUM(status = 'active') a, SUM(status = 'expired') x, SUM(status = 'frozen') f, SUM(status = 'cancelled') c
       FROM memberships WHERE YEAR(starts_at) = ? GROUP BY m", $year);
  // Most booked class per month, with its member count and revenue that month.
  $top = [];
  foreach (db_all(
    "SELECT MONTH(b.created_at) m, c.class_id, c.name, COUNT(*) n, COALESCE(SUM(p.amount), 0) revenue
       FROM bookings b
       JOIN class c ON c.class_id = b.class_id
       LEFT JOIN payments p ON p.booking_id = b.booking_id AND p.status = 'paid'
      WHERE YEAR(b.created_at) = ?
      GROUP BY m, c.class_id, c.name
      ORDER BY m, n DESC, revenue DESC",
    [$year]
  ) as $r) {
    if (!isset($top[(int)$r['m']])) $top[(int)$r['m']] = $r;
  }

  $history = [];
  foreach (GF_MONTHS as $num => $name) {
    $history[$num] = [
      'month_name'             => $name,
      'total_revenue'          => (float)($rev[$num]['v'] ?? 0),
      'total_members'          => (int)($members[$num]['v'] ?? 0),
      'money_spent'            => (float)($spent[$num]['v'] ?? 0),
      'total_classes'          => (int)($classes[$num]['v'] ?? 0),
      'canceled_bookings'      => (int)($canceled[$num]['v'] ?? 0),
      'active_subscriptions'   => (int)($subs[$num]['a'] ?? 0),
      'expired_subscriptions'  => (int)($subs[$num]['x'] ?? 0),
      'frozen_subscriptions'   => (int)($subs[$num]['f'] ?? 0),
      'canceled_subscriptions' => (int)($subs[$num]['c'] ?? 0),
      'most_booked_class'      => (string)($top[$num]['name'] ?? '-'),
      'most_booked_members'    => (int)($top[$num]['n'] ?? 0),
      'most_booked_revenue'    => (float)($top[$num]['revenue'] ?? 0),
    ];
  }
  return $history;
}

/** Column totals of subscription_history(). */
function subscription_history_totals(array $history): array {
  $keys = ['total_revenue', 'total_members', 'money_spent', 'total_classes', 'canceled_bookings',
           'active_subscriptions', 'expired_subscriptions', 'frozen_subscriptions', 'canceled_subscriptions', 'most_booked_revenue'];
  $t = array_fill_keys($keys, 0);
  foreach ($history as $row) {
    foreach ($keys as $k) $t[$k] += $row[$k];
  }
  return $t;
}

/* ------------------------------------------------------------------ */
/* Charts                                                              */
/* ------------------------------------------------------------------ */

/** Revenue per month for the last $n months (oldest first): ['labels' => [...], 'values' => [...]]. */
function revenue_series(int $n = 6, int $instructorId = 0): array {
  $labels = [];
  $values = [];
  for ($i = $n - 1; $i >= 0; $i--) {
    $ts = strtotime(date('Y-m-01') . " -$i month");
    $labels[] = date('M', $ts);
    if ($instructorId) {
      $values[] = (float)db_value(
        "SELECT COALESCE(SUM(p.instructor_payout),0) FROM payments p
           JOIN bookings b ON b.booking_id = p.booking_id JOIN class c ON c.class_id = b.class_id
          WHERE p.status = 'paid' AND c.instructor_id = ? AND YEAR(p.created_at) = ? AND MONTH(p.created_at) = ?",
        [$instructorId, (int)date('Y', $ts), (int)date('n', $ts)], 0
      );
    } else {
      $values[] = (float)db_value(
        "SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'paid' AND YEAR(created_at) = ? AND MONTH(created_at) = ?",
        [(int)date('Y', $ts), (int)date('n', $ts)], 0
      );
    }
  }
  return ['labels' => $labels, 'values' => $values];
}

/** Current enrollments per weekday (Mon..Sun). */
function enrollments_by_weekday(int $instructorId = 0): array {
  $rows = db_all(
    "SELECT s.day, COUNT(*) n
       FROM bookings b JOIN class_session s ON s.session_id = b.session_id JOIN class c ON c.class_id = b.class_id
      WHERE b.status = 'enrolled'" . ($instructorId ? ' AND c.instructor_id = ?' : '') . "
      GROUP BY s.day",
    $instructorId ? [$instructorId] : []
  );
  $map = array_column($rows, 'n', 'day');
  $values = [];
  foreach (GF_WEEKDAYS as $d) {
    $values[] = (int)($map[$d] ?? 0);
  }
  return ['labels' => array_map(fn($d) => substr($d, 0, 3), GF_WEEKDAYS), 'values' => $values];
}

/** Active / frozen / expired / cancelled membership counts, for a doughnut chart. */
function membership_mix(): array {
  $s = subscription_summary((int)date('Y'));
  return ['labels' => ['Active', 'Frozen', 'Expired', 'Cancelled'], 'values' => [$s['active'], $s['frozen'], $s['expired'], $s['cancelled']]];
}

/* ------------------------------------------------------------------ */
/* Recent activity                                                     */
/* ------------------------------------------------------------------ */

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

/** Latest booking / payment events (whole gym, or one instructor's classes). */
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

  $rows = db_all($sql);
  foreach ($rows as &$r) {
    $slot = $r['day'] ? ' (' . $r['day'] . ')' : '';
    switch ($r['kind']) {
      case 'enrolled':   $r['text'] = $r['who'] . ' joined ' . $r['item'] . $slot; break;
      case 'unenrolled': $r['text'] = $r['who'] . ' left ' . $r['item'] . $slot; break;
      default:           $r['text'] = $r['who'] . ' bought ' . $r['item'];
    }
    $r['ago'] = time_ago($r['at']);
  }
  return $rows;
}
