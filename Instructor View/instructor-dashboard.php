<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$instructor_id = require_instructor();

$todayDayName  = date("l");
$todayDateText = date("l, F j, Y");
$todayN        = (int)date("N");

$instructor_name = instructor_name($instructor_id);
$instructor = ['first_name' => explode(' ', $instructor_name)[0]];

$counts = instructor_counters($instructor_id);
$total_members  = $counts['members'];          // members currently enrolled in my classes
$active_members = $counts['recent_members'];   // ...who joined in the last 30 days
$todayClasses = todays_sessions($instructor_id);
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
    <title>Instructor Dashboard - GlamFit</title>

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
                <img src="../Admin View/Icons/Logo-dbg.png" alt="GlamFit Logo" class="sidebar-logo-img" />
                <div class="sidebar-logo-line"></div>
            </div>

            <nav class="sidebar-nav">
                <ul class="nav-list">
                    <li class="nav-item active">
                        <a class="nav-icon" href="instructor-dashboard.php" title="Home">
                            <img src="../Admin View/ad-icons/house-fill.svg" width="30" height="30" alt="homepage">
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-icon" href="instructor-classes.php" title="classes">
                            <img src="../Admin View/ad-icons/barbell-fill.svg" width="30" height="30" alt="classes">
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-icon" href="instructor-members.php" title="Profile">
                            <img src="../Admin View/ad-icons/user-fill.svg" width="35" height="35" alt="profile">
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-icon" href="instructor-earnings.php" title="earnings">
                            <img src="../Admin View/ad-icons/wallet-fill.svg" width="30" height="30" alt="earnings">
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
                        <img src="../Admin View/ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" />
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
                                <div class="hero-greeting">Hello, <?php echo htmlspecialchars($instructor['first_name']); ?>!</div>
                                <div class="hero-message">Train Hard.<br>Lead Strong.<br>Inspire Change.</div>
                            </div>

                            <div class="hero-meta">
                                <div class="hero-date"><?php echo htmlspecialchars($todayDateText); ?></div>

                                <div class="hero-week">
                                    <div class="week-bars">
                                        <?php
                                        for ($i = 1; $i <= 7; $i++) {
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
                        <div class="stats-icon">
                            <img src="../Admin View/ad-icons/user-duotone.svg" width="36" height="36" alt="members">
                        </div>
                        <div class="stats-label">Members Enrolled</div>
                        <div class="stats-number"><?php echo number_format($total_members); ?></div>
                    </div>

                    
                    <div class="card stats-card">
                        <div class="stats-icon">
                            <img src="../Admin View/ad-icons/credit-card-duotone.svg" width="36" height="36" alt="active">
                        </div>
                        <div class="stats-label">Active Members</div>
                        <div class="stats-number"><?php echo number_format($active_members); ?></div>
                    </div>

                </div>

                
                <div class="bottom-row">

                    
                    <div class="card classes-card">
                        <div class="classes-header">
                            <h2>Today's Classes | <?php echo htmlspecialchars($instructor_name); ?></h2>
                        </div>

                        <div class="table-wrapper">
                            <table class="classes-table">
                                <thead>
                                    <tr>
                                        <th>Nb</th>
                                        <th>Class Name</th>
                                        <th>Time</th>
                                        <th>Duration</th>
                                        <th>Nb of Members</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($todayClasses) === 0): ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; padding: 40px; color: #666;">
                                                No classes scheduled for <?php echo htmlspecialchars($todayDayName); ?>.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($todayClasses as $idx => $row): ?>
                                            <tr>
                                                <td><?php echo (int)($idx + 1); ?></td>
                                                <td><?php echo htmlspecialchars($row["class_name"]); ?></td>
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

                  
                    <?php render_recent_activity(recent_activity($instructor_id)); ?>

                </div>

                <div class="charts-row two" id="dashboard-charts" data-dashboard-api="../api/instructor/dashboard.php">
                  <div class="chart-card">
                    <h2>Your earnings</h2>
                    <p class="chart-sub">Payouts from your classes, last 6 months</p>
                    <div class="chart-box"><div class="skeleton skeleton-chart"></div><canvas id="chart-revenue" aria-label="Your earnings for the last 6 months" role="img" hidden></canvas></div>
                  </div>
                  <div class="chart-card">
                    <h2>Enrollments by day</h2>
                    <p class="chart-sub">Members in your sessions per weekday</p>
                    <div class="chart-box"><div class="skeleton skeleton-chart"></div><canvas id="chart-weekdays" aria-label="Enrollments per weekday" role="img" hidden></canvas></div>
                  </div>
                </div>


            </div>
        </section>
    </div>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js" defer></script>
  <script src="<?= asset('../assets/js/dashboard.js') ?>" defer></script>
</body>
</html>

<?php
?>