<?php
/**
 * Builds database/demo_seed.sql: the portfolio demo data, restored once a day in DEMO_MODE.
 *   C:\xampp\php\php.exe database\make_demo_seed.php
 *
 * - Coaches, classes and weekly sessions come from your local database (columns in schema.sql only).
 * - Members, memberships, bookings, payments and expenses are generated (fixed random seed, so the
 *   output is the same every run). Every date is written relative to NOW(), so after each reset
 *   the charts, "today's classes" and "recent activity" look current.
 * - Every demo login (member, all coaches, admin) uses DEMO_PASSWORD (default demo1234).
 */
if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit('Run this script from the command line.');
}
require_once __DIR__ . '/../includes/core/config.php';

$out = __DIR__ . '/demo_seed.sql';
$demoPass = (string)gf_env('DEMO_PASSWORD', 'demo1234');
$hash = password_hash($demoPass, PASSWORD_DEFAULT);
mt_srand(20261129);

$pdo = new PDO(
  sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', gf_env('DB_HOST', 'localhost'), gf_env('DB_PORT', '3306'), gf_env('DB_NAME', 'glamfit')),
  (string)gf_env('DB_USER', 'root'), (string)gf_env('DB_PASS', ''),
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
$q = fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v);
$ago = fn(int $minutes) => $minutes >= 0 ? "NOW() - INTERVAL $minutes MINUTE" : 'NOW() + INTERVAL ' . (-$minutes) . ' MINUTE';
$DAY = 1440;
$sql = [];
$insert = function (string $table, array $row) use (&$sql, $q) {
  $cols = []; $vals = [];
  foreach ($row as $c => $v) {
    $cols[] = "`$c`";
    $vals[] = is_array($v) ? $v[0] : $q($v); // [expr] = raw SQL expression (relative dates)
  }
  $sql[] = "INSERT INTO `$table` (" . implode(',', $cols) . ') VALUES (' . implode(',', $vals) . ');';
};

/* ---------- Catalog from the local database ---------- */
$schema = file_get_contents(__DIR__ . '/schema.sql');
$schemaCols = function (string $t) use ($schema): array {
  preg_match('/CREATE TABLE `?' . $t . '`?\s*\((.*?)\n\)\s*ENGINE/s', $schema, $m);
  preg_match_all('/^\s*`?([a-z_]+)`?\s+(?:INT|TINYINT|VARCHAR|TEXT|DECIMAL|DATETIME|TIMESTAMP|ENUM|DATE)/mi', $m[1] ?? '', $cm);
  return $cm[1];
};
$catalog = [];
foreach (['instructor', 'class', 'class_session'] as $t) {
  $cols = array_values(array_intersect($pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_COLUMN), $schemaCols($t)));
  $catalog[$t] = $pdo->query('SELECT `' . implode('`,`', $cols) . "` FROM `$t` ORDER BY 1")->fetchAll();
}
// Categories must be one of the app's list; repair odd local values (e.g. "0") from the class name.
$validCategories = ['HIIT', 'Cardio', 'Strength', 'Yoga', 'Pilates', 'Dance'];
foreach ($catalog['class'] as &$c) {
  if (!in_array($c['category'], $validCategories, true)) {
    $name = strtolower((string)$c['name']);
    $c['category'] = 'Strength';
    foreach (['hiit' => 'HIIT', 'cardio' => 'Cardio', 'yoga' => 'Yoga', 'pilates' => 'Pilates', 'dance' => 'Dance'] as $kw => $cat) {
      if (strpos($name, $kw) !== false) { $c['category'] = $cat; break; }
    }
    echo "class {$c['class_id']} ({$c['name']}): category set to {$c['category']}\n";
  }
}
unset($c);
$classes = []; foreach ($catalog['class'] as $c) $classes[(int)$c['class_id']] = $c;
$sessions = array_values(array_filter($catalog['class_session'], fn($s) => (int)$s['is_active'] === 1 && (int)$classes[(int)$s['class_id']]['is_active'] === 1));

/* ---------- People ---------- */
$first = [['Maya','Female'],['Lara','Female'],['Nour','Female'],['Sara','Female'],['Yara','Female'],['Lina','Female'],['Rita','Female'],['Dana','Female'],['Hala','Female'],['Jana','Female'],['Mira','Female'],['Tala','Female'],['Emma','Female'],['Olivia','Female'],['Sofia','Female'],['Chloe','Female'],['Grace','Female'],['Zeina','Female'],['Rima','Female'],['Leila','Female'],
          ['Karim','Male'],['Omar','Male'],['Ali','Male'],['Hadi','Male'],['Rami','Male'],['Fadi','Male'],['Tarek','Male'],['Jad','Male'],['Ziad','Male'],['Marc','Male'],['Elie','Male'],['Nadim','Male'],['Adam','Male'],['Lucas','Male'],['Noah','Male'],['Daniel','Male'],['Samir','Male'],['Bilal','Male'],['Georges','Male'],['Walid','Male']];
$last = ['Haddad','Khoury','Nassar','Saab','Fares','Azar','Mansour','Haddad','Rizk','Daher','Karam','Aoun','Salameh','Hayek','Najjar','Chamoun','Matar','Bou Nader','Sleiman','Ghanem','Taylor','Martin','Moreau','Rossi','Silva'];
$users = [1 => ['first_name' => 'Maya', 'last_name' => 'Haddad', 'email' => 'member@glamfit.com', 'age' => 26, 'gender' => 'Female']];
$used = ['member@glamfit.com' => true];
for ($id = 2; count($users) < 46; $id++) {
  [$fn, $g] = $first[mt_rand(0, count($first) - 1)];
  $ln = $last[mt_rand(0, count($last) - 1)];
  $email = strtolower(str_replace(' ', '', $fn . '.' . $ln)) . '@example.com';
  if (isset($used[$email])) continue;
  $used[$email] = true;
  $users[count($users) + 1] = ['first_name' => $fn, 'last_name' => $ln, 'email' => $email, 'age' => mt_rand(18, 58), 'gender' => $g];
}
$phone = fn() => ['70', '71', '76', '78', '79', '81', '03'][mt_rand(0, 6)] . str_pad((string)mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
$refs = [];
$ref = function () use (&$refs) {
  do { $r = 'GF-' . strtoupper(substr(md5((string)mt_rand()), 0, 10)); } while (isset($refs[$r]));
  return $refs[$r] = $r;
};
$methods = ['whish', 'omt', 'bob'];

/* ---------- Memberships ---------- */
$plans = [
  'monthly_basic'  => ['Monthly Basic Membership', 39, 'monthly', 25], 'monthly_silver' => ['Monthly Silver Membership', 59, 'monthly', 20],
  'monthly_gold'   => ['Monthly Gold Membership', 89, 'monthly', 15],   'yearly_basic'   => ['Yearly Basic Membership', 150, 'yearly', 12],
  'yearly_silver'  => ['Yearly Silver Membership', 300, 'yearly', 15],  'yearly_gold'    => ['Yearly Gold Membership', 500, 'yearly', 13],
];
$pickPlan = function () use ($plans) {
  $r = mt_rand(1, array_sum(array_column($plans, 3)));
  foreach ($plans as $k => $p) { if (($r -= $p[3]) <= 0) return $k; }
  return 'monthly_basic';
};
$memberships = []; // [id, user, planKey, startMin, endMin, status, cancelledMin]
$addMembership = function (int $uid, string $pk, int $startMin, string $status = '', ?int $cancelMin = null) use (&$memberships, $plans, $DAY) {
  $len = ($plans[$pk][2] === 'yearly' ? 365 : 30) * $DAY;
  $endMin = $startMin - $len;
  $status = $status ?: ($endMin > 0 ? 'expired' : 'active');
  $memberships[] = ['id' => count($memberships) + 1, 'user' => $uid, 'plan' => $pk, 'start' => $startMin, 'end' => $endMin, 'status' => $status, 'cancelled' => $cancelMin];
  return $endMin;
};
// The demo member: an expired Basic month, then a current Basic month (Basic does not include classes,
// so booking shows the payment step).
$addMembership(1, 'monthly_basic', 42 * $DAY + 300);
$addMembership(1, 'monthly_basic', 12 * $DAY + 300);
foreach ($users as $uid => $u) {
  if ($uid === 1 || mt_rand(1, 100) > 72) continue;
  $pk = $pickPlan();
  $start = mt_rand(3, 230) * $DAY + mt_rand(0, 1400);
  while (true) {
    $end = $addMembership($uid, $pk, $start);
    if ($end > 0 && mt_rand(1, 100) <= 55) { $start = $end - mt_rand(0, 2) * $DAY; continue; } // renewed
    break;
  }
  $lastM = &$memberships[count($memberships) - 1];
  if ($lastM['status'] === 'active') {
    $r = mt_rand(1, 100);
    if ($r <= 9)       { $lastM['status'] = 'frozen';    $lastM['cancelled'] = max(60, $lastM['start'] - mt_rand(2, 20) * $DAY); }
    elseif ($r <= 15)  { $lastM['status'] = 'cancelled'; $lastM['cancelled'] = max(60, $lastM['start'] - mt_rand(2, 25) * $DAY); }
  }
  unset($lastM);
}
$covers = function (int $uid, int $atMin) use (&$memberships) {
  foreach ($memberships as $m) {
    if ($m['user'] !== $uid || !preg_match('/silver|gold/', $m['plan'])) continue;
    $until = $m['cancelled'] !== null ? $m['cancelled'] : $m['end'];
    if ($atMin <= $m['start'] && $atMin >= $until) return true;
  }
  return false;
};

/* ---------- Bookings ---------- */
$bookings = []; // [id, user, class, session, status, createdMin, cancelledMin]
$enrolled = []; // session => count
$mine = [];     // "user:session" => true for enrolled
$addBooking = function (int $uid, array $s, int $createdMin, bool $wantEnrolled) use (&$bookings, &$enrolled, &$mine, $DAY) {
  $sid = (int)$s['session_id'];
  $key = "$uid:$sid";
  $room = ($enrolled[$sid] ?? 0) < (int)floor((int)$s['capacity'] * 0.7);
  $status = $wantEnrolled && $room && !isset($mine[$key]) ? 'enrolled' : 'cancelled';
  $cancelled = null;
  if ($status === 'enrolled') { $enrolled[$sid] = ($enrolled[$sid] ?? 0) + 1; $mine[$key] = true; }
  else { $cancelled = max(30, $createdMin - mt_rand(1, max(1, min(30, intdiv($createdMin, $DAY)))) * $DAY); }
  $bookings[] = ['id' => count($bookings) + 1, 'user' => $uid, 'class' => (int)$s['class_id'], 'session' => $sid, 'status' => $status, 'created' => $createdMin, 'cancelled' => $cancelled];
};
$byId = []; foreach ($sessions as $s) $byId[(int)$s['session_id']] = $s;
// Demo member: four current classes with Ethan (instructor 5) plus one earlier unenrollment.
$ethan = array_values(array_filter($sessions, fn($s) => (int)$classes[(int)$s['class_id']]['instructor_id'] === 5));
foreach (array_slice($ethan, 0, 4) as $i => $s) $addBooking(1, $s, (3 + $i * 5) * $DAY + 200, true);
if (isset($ethan[4])) $addBooking(1, $ethan[4], 26 * $DAY, false);
// Everyone else: a few bookings each over the last six months; recent ones tend to stay enrolled.
foreach ($users as $uid => $u) {
  if ($uid === 1) continue;
  $n = mt_rand(1, 9);
  for ($i = 0; $i < $n; $i++) {
    $s = $sessions[mt_rand(0, count($sessions) - 1)];
    $created = mt_rand(0, 180) * $DAY + mt_rand(30, 1400);
    $addBooking($uid, $s, $created, $created < 60 * $DAY && mt_rand(1, 100) <= 80);
  }
}
// Fresh activity for the dashboards: a handful of bookings in the last hours.
foreach ([18, 47, 95, 160, 290, 520, 840, 1300] as $min) {
  $uid = mt_rand(2, count($users));
  $addBooking($uid, $sessions[mt_rand(0, count($sessions) - 1)], $min, true);
}

/* ---------- SQL ---------- */
$sql[] = '-- GlamFit portfolio demo data. Generated by database/make_demo_seed.php; restored daily in DEMO_MODE.';
$sql[] = 'SET FOREIGN_KEY_CHECKS=0;';
foreach (['password_resets', 'remember_tokens', 'login_attempts', 'payments', 'bookings', 'memberships', 'expenses', 'user', 'admin', 'class_session', 'class', 'instructor'] as $t) {
  $sql[] = "DELETE FROM `$t`;";
}
foreach ($catalog['instructor'] as $r) { $r['password'] = $hash; $insert('instructor', $r); }
foreach ($catalog['class'] as $r) $insert('class', $r);
foreach ($catalog['class_session'] as $r) $insert('class_session', $r);
$insert('admin', ['admin_id' => 1, 'name' => 'Demo Admin', 'email' => 'admin@glamfit.com', 'password' => $hash]);
foreach ($users as $uid => $u) $insert('user', ['user_id' => $uid] + $u + ['password' => $hash]);

$payments = 0;
foreach ($memberships as $m) {
  $p = $plans[$m['plan']];
  $insert('memberships', [
    'membership_id' => $m['id'], 'user_id' => $m['user'], 'plan_type' => $p[0], 'price' => $p[1], 'period' => $p[2],
    'starts_at' => [$ago($m['start'])], 'ends_at' => [$ago($m['end'])], 'status' => $m['status'],
    'cancelled_at' => $m['cancelled'] === null ? null : [$ago($m['cancelled'])],
  ]);
  $u = $users[$m['user']];
  $insert('payments', [
    'payment_id' => ++$payments, 'user_id' => $m['user'], 'purpose' => 'membership', 'membership_id' => $m['id'],
    'amount' => $p[1], 'instructor_payout' => 0, 'method' => $methods[mt_rand(0, 2)],
    'payer_name' => $u['first_name'] . ' ' . $u['last_name'], 'payer_phone' => $phone(), 'reference' => $ref(),
    'status' => 'paid', 'created_at' => [$ago($m['start'])],
  ]);
}
$fee = (float)gf_env('INSTRUCTOR_FEE_INCLUDED_BOOKING', '10');
foreach ($bookings as $b) {
  $insert('bookings', [
    'booking_id' => $b['id'], 'user_id' => $b['user'], 'class_id' => $b['class'], 'session_id' => $b['session'], 'status' => $b['status'],
    'created_at' => [$ago($b['created'])], 'cancelled_at' => $b['cancelled'] === null ? null : [$ago($b['cancelled'])],
  ]);
  $price = (float)$classes[$b['class']]['price'];
  $covered = $covers($b['user'], $b['created']);
  $u = $users[$b['user']];
  $insert('payments', [
    'payment_id' => ++$payments, 'user_id' => $b['user'], 'purpose' => 'class', 'booking_id' => $b['id'],
    'amount' => $covered ? 0 : $price, 'instructor_payout' => $covered ? $fee : round($price * 0.80, 2),
    'method' => $covered ? 'membership' : $methods[mt_rand(0, 2)],
    'payer_name' => $covered ? null : $u['first_name'] . ' ' . $u['last_name'], 'payer_phone' => $covered ? null : $phone(),
    'reference' => $ref(), 'status' => 'paid', 'created_at' => [$ago($b['created'])],
  ]);
}

// Running costs for the earnings page, this month and the five before it.
$expenseId = 0;
for ($k = 0; $k <= 5; $k++) {
  $month = "DATE_FORMAT(CURDATE() - INTERVAL $k MONTH, '%Y-%m-01')";
  $rows = [['Studio rent', 'Rent', 650, 1], ['Electricity & water', 'Utilities', mt_rand(120, 190), 8], ['Cleaning service', 'Services', 90, 15]];
  if ($k % 2 === 0) $rows[] = ['Equipment maintenance', 'Equipment', mt_rand(60, 180), 20];
  if ($k % 3 === 1) $rows[] = ['Instagram ads', 'Marketing', mt_rand(50, 120), 12];
  foreach ($rows as [$title, $cat, $amount, $day]) {
    $date = "LEAST($month + INTERVAL " . ($day - 1) . " DAY, CURDATE())";
    $insert('expenses', ['expense_id' => ++$expenseId, 'title' => $title, 'category' => $cat, 'amount' => $amount, 'expense_date' => [$date], 'notes' => null]);
  }
}
$sql[] = 'SET FOREIGN_KEY_CHECKS=1;';

file_put_contents($out, implode("\n", $sql) . "\n");
$enrolledCount = count(array_filter($bookings, fn($b) => $b['status'] === 'enrolled'));
printf("demo_seed.sql: %d members, %d memberships, %d bookings (%d enrolled), %d payments, %d expenses\n",
  count($users), count($memberships), count($bookings), $enrolledCount, $payments, $expenseId);
