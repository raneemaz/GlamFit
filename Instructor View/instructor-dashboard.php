<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . "/../glamfit_connection.php";


$instructor_id = (int)$_SESSION['instructor_id'];

date_default_timezone_set("Asia/Beirut");

$todayDayName  = date("l");
$todayDateText = date("l d, Y");
$todayN        = (int)date("N");


$instructor_query = "SELECT * FROM instructor WHERE instructor_id = ? AND is_active = 1";
$stmt_instructor = mysqli_prepare($con, $instructor_query);
mysqli_stmt_bind_param($stmt_instructor, "i", $instructor_id);
mysqli_stmt_execute($stmt_instructor);
$instructor_result = mysqli_stmt_get_result($stmt_instructor);
$instructor = mysqli_fetch_assoc($instructor_result);


$instructor_name = $instructor['first_name'] . ' ' . $instructor['last_name'];
mysqli_stmt_close($stmt_instructor);


function gfCount(mysqli $con, string $sql, array $params = []): int {
    if (empty($params)) {
        $res = mysqli_query($con, $sql);
        if (!$res) return 0;
        $row = mysqli_fetch_row($res);
        return isset($row[0]) ? (int)$row[0] : 0;
    }
    
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) return 0;
    
    $types = str_repeat('i', count($params));
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_row($res);
    mysqli_stmt_close($stmt);
    
    return isset($row[0]) ? (int)$row[0] : 0;
}


$total_members = gfCount(
    $con,
    "SELECT COUNT(DISTINCT cb.user_id)
     FROM class_booking cb
     INNER JOIN class c ON cb.class_id = c.class_id
     WHERE c.instructor_id = ?",
    [$instructor_id]
);


$active_members = gfCount(
    $con,
    "SELECT COUNT(DISTINCT cb.user_id)
     FROM class_booking cb
     INNER JOIN class c ON cb.class_id = c.class_id
     WHERE c.instructor_id = ?
     AND cb.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
    [$instructor_id]
);


$weekly_query = "SELECT 
                    DAYOFWEEK(cb.created_at) as day_num,
                    COUNT(*) as booking_count
                 FROM class_booking cb
                 INNER JOIN class c ON cb.class_id = c.class_id
                 WHERE c.instructor_id = ?
                 AND cb.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                 GROUP BY DAYOFWEEK(cb.created_at)";

$stmt_weekly = mysqli_prepare($con, $weekly_query);
mysqli_stmt_bind_param($stmt_weekly, "i", $instructor_id);
mysqli_stmt_execute($stmt_weekly);
$weekly_result = mysqli_stmt_get_result($stmt_weekly);


$weekly_data = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 0, 7 => 0];

while ($row = mysqli_fetch_assoc($weekly_result)) {
    $weekly_data[(int)$row['day_num']] = (int)$row['booking_count'];
}
mysqli_stmt_close($stmt_weekly);


$ordered_weekly = [
    $weekly_data[2], 
    $weekly_data[3], 
    $weekly_data[4], 
    $weekly_data[5], 
    $weekly_data[6], 
    $weekly_data[7], 
    $weekly_data[1]  
];


$todayClasses = [];

$sqlToday = "
  SELECT
    c.class_id,
    c.name AS class_name,
    c.time AS default_time,
    c.duration,
    c.day,
    COALESCE(cb.nb_members, 0) AS nb_members
  FROM class c
  LEFT JOIN (
    SELECT class_id, COUNT(*) AS nb_members
    FROM class_booking
    GROUP BY class_id
  ) cb ON cb.class_id = c.class_id
  WHERE c.is_active = 1
    AND c.instructor_id = ?
    AND (
      LOWER(c.day) LIKE CONCAT('%', LOWER(?), '%')
    )
  ORDER BY c.time
";

$stmt = mysqli_prepare($con, $sqlToday);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "is", $instructor_id, $todayDayName);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $todayClasses[] = $row;
    }
    mysqli_stmt_close($stmt);
}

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
                <a class="main-website-btn" href="<?php echo htmlspecialchars($mainWebsiteHref); ?>">
                    <span class="btn-text">Main Website</span>
                    <span class="main-icon">
                        <img src="../Admin View/ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" />
                    </span>
                </a>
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
mysqli_close($con);
?>