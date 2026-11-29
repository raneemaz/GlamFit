<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$todayDayName  = date("l");
$todayDateText = date("l, F j, Y");
$todayN        = (int)date("N");

$counters = gym_counters();
$totalMembers = $counters['members'];
$activeSubscriptions = $counters['subscriptions'];
$todayClasses = todays_sessions();
$mainWebsiteHref = "../index.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <script src="<?= asset('../assets/js/theme-init.js') ?>"></script>
  <link rel="icon" href="<?= asset('../favicon.ico') ?>" sizes="16x16 32x32 48x48">
  <link rel="icon" type="image/png" sizes="256x256" href="<?= asset('../assets/img/favicon.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset('../assets/img/favicon.png') ?>">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GlamFit Admin Dashboard</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

  <link rel="stylesheet" href="<?= asset('../assets/css/staff/admin-dashboard.css') ?>" />
  <link rel="stylesheet" href="<?= asset('../assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('../assets/css/ui.css') ?>">
  <script src="<?= asset('../assets/js/ui.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= asset('../assets/css/staff/staff-responsive.css') ?>">
  <script src="<?= asset('../assets/js/staff.js') ?>" defer></script>
</head>

<body>
  <div class="dashboard-layout">

    <aside class="sidebar">
      <div class="sidebar-logo">
        <img src="../Icons/Logo-dbg.png" alt="GlamFit Logo" class="sidebar-logo-img" />
        <div class="sidebar-logo-line"></div>
      </div>

      <nav class="sidebar-nav">
        <ul class="nav-list">
          <li class="nav-item active">
            <a class="nav-icon" href="admin-dashboard.php" title="Home">
              <img src="ad-icons/house-fill.svg" width="30" height="30" alt="homepage">
            </a>
          </li>

          <li class="nav-item">
            <a class="nav-icon" href="admin-classes.php" title="Classes">
              <img src="ad-icons/barbell-fill.svg" width="30" height="30" alt="classes">
            </a>
          </li>

          <li class="nav-item">
            <a class="nav-icon" href="admin-instructors.php" title="Instructors">
              <img src="ad-icons/notebook-fill.svg" width="35" height="35" alt="instructor">
            </a>
          </li>

          <li class="nav-item">
            <a class="nav-icon" href="admin-members.php" title="Members">
              <img src="ad-icons/user-fill.svg" width="35" height="35" alt="members">
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-icon" href="admin-subscriptions.php" title="Subscriptions">
              <img src="ad-icons/credit-card-fill.svg" width="30" height="30" alt="subscriptions">
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-icon" href="admin-earnings.php" title="earnings">
              <img src="ad-icons/wallet-fill.svg" width="30" height="30" alt="earnings">
            </a>
          </li>
        </ul>
      </nav>
    </aside>

    
    <section class="main-area">

      <div class="main-topbar">
        <div class="topbar-actions">
        <a class="main-website-btn" href="<?php echo htmlspecialchars($mainWebsiteHref); ?>">
          <span class="btn-text">Main Website</span>
          <span class="main-icon">
            <img src="ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" />
          </span>
        </a>
        <a class="main-website-btn logout-btn" href="../logout.php"><span class="btn-text">Logout</span></a>
      </div>
      </div>

      <div class="main-content">

        
        <div class="top-row">

          
          <div class="card hero-card">
            <div class="hero-inner">
              <div class="hero-text">
                <div class="hero-greeting">Hello!</div>
                <div class="hero-message">Time to<br>power up the<br>gym experience.</div>
              </div>

              <div class="hero-meta">
                <div class="hero-date"><?php echo htmlspecialchars($todayDateText); ?></div>

                <div class="hero-week">
                  <div class="week-bars">
                    <?php

                      for ($i=1; $i<=7; $i++) {
                        $cls = ($i === $todayN) ? "active" : "";
                        echo "<span class=\"$cls\"></span>";
                      }
                    ?>
                  </div>

                  <div class="week-labels">
                    <span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span><span>S</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          
          <div class="card stats-card">
            <div class="stats-icon"><a href="admin-members.php"><img src="ad-icons/user-duotone.svg" width="36" height="36" alt="members"></a></div>
            <div class="stats-label">Total Members</div>
            <div class="stats-number"><?php echo number_format($totalMembers); ?></div>
          </div>

          
          <div class="card stats-card">
            <div class="stats-icon"><a href="admin-subscriptions.php"><img src="ad-icons/credit-card-duotone.svg" width="36" height="36" alt="subscriptions"></a></div>
            <div class="stats-label">Active Subscriptions</div>
            <div class="stats-number"><?php echo number_format($activeSubscriptions); ?></div>
          </div>

        </div>

        
        <div class="bottom-row">

          
          <div class="card classes-card">
            <div class="classes-header">
              <h2>Today Classes</h2>
            </div>

            <div class="table-wrapper">
              <table class="classes-table">
                <thead>
                  <tr>
                    <th>Nb</th>
                    <th>Class Name</th>
                    <th>Instructor</th>
                    <th>Time</th>
                    <th>Duration</th>
                    <th>Nb of Members</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($todayClasses) === 0): ?>
                    <tr>
                      <td colspan="6">No classes for <?php echo htmlspecialchars($todayDayName); ?>.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($todayClasses as $idx => $row): ?>
                      <tr>
                        <td><?php echo (int)($idx + 1); ?></td>
                        <td><?php echo htmlspecialchars($row["class_name"]); ?></td>
                        <td><?php echo htmlspecialchars($row["instructor_name"] ?? "—"); ?></td>
                        <td><?php echo htmlspecialchars($row["default_time"]); ?></td>
                        <td><?php echo htmlspecialchars($row["duration"]); ?></td>
                        <td><?php echo (int)$row["nb_members"]; ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          
          <?php render_recent_activity(recent_activity(0)); ?>

        </div>

        <div class="charts-row" id="dashboard-charts" data-dashboard-api="../api/admin/dashboard.php">
          <div class="chart-card">
            <h2>Revenue</h2>
            <p class="chart-sub">All payments, last 6 months</p>
            <div class="chart-box"><div class="skeleton skeleton-chart"></div><canvas id="chart-revenue" aria-label="Revenue for the last 6 months" role="img" hidden></canvas></div>
          </div>
          <div class="chart-card">
            <h2>Enrollments by day</h2>
            <p class="chart-sub">Members enrolled in each weekday</p>
            <div class="chart-box"><div class="skeleton skeleton-chart"></div><canvas id="chart-weekdays" aria-label="Enrollments per weekday" role="img" hidden></canvas></div>
          </div>
          <div class="chart-card">
            <h2>Memberships</h2>
            <p class="chart-sub">By status</p>
            <div class="chart-box"><div class="skeleton skeleton-chart"></div><canvas id="chart-membership" aria-label="Memberships by status" role="img" hidden></canvas></div>
          </div>
        </div>


      </div>
    </section>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js" defer></script>
  <script src="<?= asset('../assets/js/dashboard.js') ?>" defer></script>
</body>
</html>
