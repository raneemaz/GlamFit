<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/booking.php';

$instructor_id = require_instructor();

$todayDayName  = date("l");
$todayDateText = date("l, F j, Y");
$todayN        = (int)date("N");

$instructor = db_one('SELECT instructor_id, first_name, last_name FROM instructor WHERE instructor_id = ?', [$instructor_id]);
$instructor_name = $instructor['first_name'] . ' ' . $instructor['last_name'];

// Members currently enrolled in any of my classes.
$total_members = (int)db_value(
  "SELECT COUNT(DISTINCT b.user_id) FROM bookings b JOIN class c ON c.class_id = b.class_id
    WHERE c.instructor_id = ? AND b.status = 'enrolled'",
  [$instructor_id], 0
);
// Members who joined one of my classes in the last 30 days.
$active_members = (int)db_value(
  "SELECT COUNT(DISTINCT b.user_id) FROM bookings b JOIN class c ON c.class_id = b.class_id
    WHERE c.instructor_id = ? AND b.status = 'enrolled' AND b.created_at >= (NOW() - INTERVAL 30 DAY)",
  [$instructor_id], 0
);

$todayClasses = db_all(
  "SELECT c.class_id, c.name AS class_name, s.time AS default_time, s.duration,
          (SELECT COUNT(*) FROM bookings b WHERE b.session_id = s.session_id AND b.status = 'enrolled') AS nb_members
     FROM class_session s JOIN class c ON c.class_id = s.class_id
    WHERE c.is_active = 1 AND s.is_active = 1 AND c.instructor_id = ? AND s.day = ?
    ORDER BY s.time",
  [$instructor_id, $todayDayName]
);
foreach ($todayClasses as &$tc) {
  $tc['default_time'] = format_time($tc['default_time']);
}
unset($tc);

$mainWebsiteHref = "../index.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Instructor Dashboard - GlamFit</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

    <link rel="stylesheet" href="../Admin View/admin_dashboard.css" />
  <link rel="stylesheet" href="<?= asset('../staff-responsive.css') ?>">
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

                  
                    <div class="card illustration-card">
                        <div class="runner-illustration">
                            <img src="../Admin View/ad-icons/Asset 1.svg" alt="Run" />
                        </div>
                    </div>

                </div>

            </div>
        </section>
    </div>
</body>
</html>

<?php
?>