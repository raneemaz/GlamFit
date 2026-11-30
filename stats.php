<?php
/**
 * Private visitor statistics for the site owner. Unlocked with the stats key
 * (STATS_KEY in .env or storage/stats.key). Opening it also stops counting this browser.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (!stats_enabled()) {
  http_response_code(404);
  exit('Not found.');
}
header('X-Robots-Tag: noindex, nofollow');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  if (input_text($_POST, 'action') === 'lock') {
    unset($_SESSION['stats_ok']);
    redirect('stats.php');
  }
  if (hash_equals(stats_key(), input_text($_POST, 'key'))) {
    $_SESSION['stats_ok'] = true;
    redirect('stats.php');
  }
  sleep(2); // slows down guessing
  $error = 'That key is not correct.';
}

$unlocked = !empty($_SESSION['stats_ok']);
if ($unlocked) {
  // Don't count the owner's own visits from this browser.
  setcookie('gf_nostat', '1', ['expires' => time() + 2 * 365 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
  stats_ensure_tables();

  $sumVisitors = fn(int $days) => (int)db_value('SELECT COUNT(*) FROM stat_visitors WHERE day > CURDATE() - INTERVAL ? DAY', [$days], 0);
  $cards = [
    'Today'        => (int)db_value('SELECT COUNT(*) FROM stat_visitors WHERE day = CURDATE()', [], 0),
    'Last 7 days'  => $sumVisitors(7),
    'Last 30 days' => $sumVisitors(30),
    'All time'     => (int)db_value('SELECT COUNT(*) FROM stat_visitors', [], 0),
  ];
  $views30 = (int)db_value('SELECT COALESCE(SUM(views),0) FROM stat_pageviews WHERE day > CURDATE() - INTERVAL 30 DAY', [], 0);
  $firstDay = db_value('SELECT MIN(day) FROM stat_visitors');

  $eventLabels = [
    'login_member' => 'Member logins', 'login_instructor' => 'Instructor logins', 'login_admin' => 'Admin logins',
    'register' => 'New sign-ups', 'booking' => 'Classes booked', 'membership' => 'Memberships bought',
  ];
  $events = [];
  foreach ($eventLabels as $key => $label) {
    $events[$key] = [
      'label' => $label,
      'd30'   => (int)db_value('SELECT COALESCE(SUM(count),0) FROM stat_events WHERE event = ? AND day > CURDATE() - INTERVAL 30 DAY', [$key], 0),
      'all'   => (int)db_value('SELECT COALESCE(SUM(count),0) FROM stat_events WHERE event = ?', [$key], 0),
    ];
  }

  // Last 30 days, one point per day (days with no visits show 0).
  $byDay = [];
  foreach (db_all('SELECT day, COUNT(*) AS n FROM stat_visitors WHERE day > CURDATE() - INTERVAL 30 DAY GROUP BY day') as $r) $byDay[$r['day']] = (int)$r['n'];
  $loginsByDay = [];
  foreach (db_all("SELECT day, SUM(count) AS n FROM stat_events WHERE event LIKE 'login\\_%' AND day > CURDATE() - INTERVAL 30 DAY GROUP BY day") as $r) $loginsByDay[$r['day']] = (int)$r['n'];
  $labels = $visitorSeries = $loginSeries = [];
  for ($i = 29; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('M j', strtotime($d));
    $visitorSeries[] = $byDay[$d] ?? 0;
    $loginSeries[] = $loginsByDay[$d] ?? 0;
  }

  $pageNames = [
    'index.php' => 'Home', 'classes.php' => 'Classes', 'class_details.php' => 'Class page', 'learn_more.php' => 'About / Learn more',
    'team.php' => 'Our team', 'joinas.php' => 'Join as', 'login.php' => 'Member login', 'registration.php' => 'Register',
    'IALogin.php' => 'Staff login', 'my_activity.php' => 'My classes', 'monthlyMembership.php' => 'Monthly plans',
    'yearlyMembership.php' => 'Yearly plans', 'choose_payment.php' => 'Choose payment', 'success.php' => 'Payment receipt',
    'terms.php' => 'Terms', 'Admin View/admin-dashboard.php' => 'Admin dashboard', 'Instructor View/instructor-dashboard.php' => 'Instructor dashboard',
  ];
  $topPages = db_all('SELECT path, SUM(views) AS views FROM stat_pageviews WHERE day > CURDATE() - INTERVAL 30 DAY GROUP BY path ORDER BY views DESC LIMIT 10');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <script src="<?= asset('assets/js/theme-init.js') ?>"></script>
  <link rel="icon" href="<?= asset('favicon.ico') ?>" sizes="16x16 32x32 48x48">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Visitor stats | GlamFit</title>
  <link rel="stylesheet" href="<?= asset('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/ui.css') ?>">
  <style>
    body { margin: 0; background: var(--bg); color: var(--text); font-family: var(--gf-font); }
    .demo-badge { display: none !important; } /* private page: no portfolio note */
    .st-wrap { max-width: 1080px; margin: 0 auto; padding: 32px 20px 60px; }
    .st-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 24px; }
    .st-head h1 { font-size: 28px; margin: 0; }
    .st-head p { margin: 4px 0 0; color: var(--text-muted); font-size: 14px; }
    .st-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
    .st-card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 18px 20px; }
    .st-card .k { color: var(--text-muted); font-size: 13px; }
    .st-card .v { font-size: 34px; font-weight: 700; margin-top: 6px; }
    .st-card .s { color: var(--text-muted); font-size: 12px; margin-top: 2px; }
    .st-two { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 16px; margin-top: 16px; }
    .st-card h2 { font-size: 17px; margin: 0 0 12px; }
    table.st { width: 100%; border-collapse: collapse; font-size: 14px; }
    table.st td, table.st th { padding: 9px 4px; border-bottom: 1px solid var(--border); text-align: left; }
    table.st th { color: var(--text-muted); font-weight: 500; font-size: 12px; }
    table.st td.n { text-align: right; font-weight: 600; }
    .st-note { color: var(--text-muted); font-size: 12px; margin-top: 18px; line-height: 1.5; }
    .st-btn { background: transparent; color: var(--text); border: 1px solid var(--border); border-radius: 999px; padding: 8px 16px; cursor: pointer; }
    .st-lock { max-width: 380px; margin: 12vh auto 0; }
    .st-lock input { width: 100%; box-sizing: border-box; height: 44px; padding: 0 14px; margin: 8px 0 14px; color: var(--text);
                     background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.14); border-radius: 12px; }
    .st-lock button { width: 100%; height: 46px; border: 0; border-radius: 999px; background: var(--accent); color: #fff; font-weight: 600; cursor: pointer; }
    .st-err { color: var(--accent-text); margin-bottom: 10px; font-size: 14px; }
    .chart-box { height: 260px; position: relative; }
    @media (max-width: 800px) { .st-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .st-two { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
<div class="st-wrap">
<?php if (!$unlocked): ?>
  <div class="st-card st-lock">
    <h2>Visitor stats</h2>
    <p class="st-note" style="margin-top:0">Private page for the site owner. Enter your stats key.</p>
    <?php if ($error !== ''): ?><div class="st-err" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="stats.php" autocomplete="off">
      <?= csrf_field() ?>
      <label for="key">Stats key</label>
      <input type="password" id="key" name="key" required autocomplete="off">
      <button type="submit">Open stats</button>
    </form>
  </div>
<?php else: ?>
  <div class="st-head">
    <div>
      <h1>Visitor stats</h1>
      <p>glamfit.42web.io<?= $firstDay ? ' · counting since ' . e(date('M j, Y', strtotime((string)$firstDay))) : '' ?></p>
    </div>
    <form method="post" action="stats.php"><?= csrf_field() ?><input type="hidden" name="action" value="lock"><button class="st-btn" type="submit">Lock</button></form>
  </div>

  <div class="st-grid">
    <?php foreach ($cards as $label => $n): ?>
      <div class="st-card"><div class="k">Visitors · <?= e($label) ?></div><div class="v"><?= number_format($n) ?></div>
        <?php if ($label === 'Last 30 days'): ?><div class="s"><?= number_format($views30) ?> page views</div><?php endif; ?></div>
    <?php endforeach; ?>
  </div>

  <div class="st-grid">
    <?php foreach (['login_member', 'login_instructor', 'login_admin', 'register'] as $k): ?>
      <div class="st-card"><div class="k"><?= e($events[$k]['label']) ?></div><div class="v"><?= number_format($events[$k]['all']) ?></div>
        <div class="s"><?= number_format($events[$k]['d30']) ?> in the last 30 days</div></div>
    <?php endforeach; ?>
  </div>

  <div class="st-two">
    <div class="st-card">
      <h2>Last 30 days</h2>
      <div class="chart-box"><canvas id="st-chart"></canvas></div>
    </div>
    <div class="st-card">
      <h2>Most viewed pages (30 days)</h2>
      <?php if (!$topPages): ?>
        <p class="st-note">No visits yet.</p>
      <?php else: ?>
        <table class="st"><tr><th>Page</th><th style="text-align:right">Views</th></tr>
          <?php foreach ($topPages as $p): ?>
            <tr><td><?= e($pageNames[$p['path']] ?? $p['path']) ?></td><td class="n"><?= number_format((int)$p['views']) ?></td></tr>
          <?php endforeach; ?>
        </table>
      <?php endif; ?>
      <p class="st-note">Classes booked: <?= number_format($events['booking']['all']) ?> · Memberships bought: <?= number_format($events['membership']['all']) ?></p>
    </div>
  </div>

  <p class="st-note">A "visitor" is one browser on one day: the same person on two days counts twice. No IP addresses or personal data are stored, only a daily-changing anonymous code. Bots are not counted, and your own visits from this browser are no longer counted either.</p>

  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
  <script>
    (function () {
      if (typeof Chart === 'undefined') return;
      var css = function (n) { return getComputedStyle(document.documentElement).getPropertyValue(n).trim(); };
      new Chart(document.getElementById('st-chart'), {
        type: 'line',
        data: {
          labels: <?= json_encode($labels) ?>,
          datasets: [
            { label: 'Visitors', data: <?= json_encode($visitorSeries) ?>, borderColor: css('--accent') || '#e60000', backgroundColor: 'rgba(230,0,0,.12)', fill: true, tension: .35, pointRadius: 2 },
            { label: 'Demo logins', data: <?= json_encode($loginSeries) ?>, borderColor: '#3b82f6', tension: .35, pointRadius: 2 }
          ]
        },
        options: {
          responsive: true, maintainAspectRatio: false,
          plugins: { legend: { labels: { color: css('--text-muted') || '#bbb' } } },
          scales: {
            x: { ticks: { color: css('--text-muted') || '#bbb', maxTicksLimit: 8 }, grid: { display: false } },
            y: { beginAtZero: true, ticks: { color: css('--text-muted') || '#bbb', precision: 0 }, grid: { color: css('--border') || '#333' } }
          }
        }
      });
    })();
  </script>
<?php endif; ?>
</div>
</body>
</html>
