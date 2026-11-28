<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . "/../glamfit_connection.php";

if (!isset($_SESSION['instructor_id'])) {
    header("Location: instructor-login.php");
    exit();
}

$instructor_id = (int)$_SESSION['instructor_id'];

$instructor_query = "SELECT * FROM instructor WHERE instructor_id = ? AND is_active = 1";
$stmt_instructor = mysqli_prepare($con, $instructor_query);
mysqli_stmt_bind_param($stmt_instructor, "i", $instructor_id);
mysqli_stmt_execute($stmt_instructor);
$instructor_result = mysqli_stmt_get_result($stmt_instructor);
$instructor = mysqli_fetch_assoc($instructor_result);

mysqli_stmt_close($stmt_instructor);

if (!$instructor) {
    session_destroy();
    header("Location: instructor-login.php");
    exit();
}

$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$selected_year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

if ($selected_month < 1 || $selected_month > 12) {
    $selected_month = (int)date('n');
}
if ($selected_year < 2000 || $selected_year > 2100) {
    $selected_year = (int)date('Y');
}

$month_names = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];

$current_month_name = $month_names[$selected_month];

$earnings_query = "
    SELECT 
        c.class_id,
        c.name AS class_name,
        c.price,
        COUNT(cb.booking_id) AS members_booked,
        (c.price * COUNT(cb.booking_id)) AS total_earnings
    FROM class c
    LEFT JOIN class_booking cb ON c.class_id = cb.class_id
        AND MONTH(cb.created_at) = ?
        AND YEAR(cb.created_at) = ?
    WHERE c.instructor_id = ? AND c.is_active = 1
    GROUP BY c.class_id, c.name, c.price
    ORDER BY c.name
";

$stmt = mysqli_prepare($con, $earnings_query);
mysqli_stmt_bind_param($stmt, "iii", $selected_month, $selected_year, $instructor_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$classes_earnings = [];
$total_price = 0;
$total_members = 0;
$total_earnings = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $row['price'] = (int)$row['price'];
    $row['members_booked'] = (int)$row['members_booked'];
    $row['total_earnings'] = (int)$row['total_earnings'];

    $classes_earnings[] = $row;
    $total_price += $row['price'];
    $total_members += $row['members_booked'];
    $total_earnings += $row['total_earnings'];
}

mysqli_stmt_close($stmt);

$instructor_share = 0.80;
$estimated_earnings = (int)round($total_earnings * $instructor_share);

$num_classes = count($classes_earnings);
$avg_price_per_class = $num_classes > 0 ? (int)round($total_price / $num_classes) : 0;

$earnings_per_class = (int)round($avg_price_per_class * $instructor_share);

$mainWebsiteHref = "../index.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Financial Management - GlamFit</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

    <link rel="stylesheet" href="instructor_earnings.css" />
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
                    <li class="nav-item">
                        <a class="nav-icon" href="instructor-dashboard.php" title="Home">
                            <img src="../Admin View/ad-icons/house-fill.svg" width="30" height="30" alt="homepage">
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-icon" href="instructor-classes.php" title="My Classes">
                            <img src="../Admin View/ad-icons/barbell-fill.svg" width="30" height="30" alt="classes">
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-icon" href="instructor-members.php" title="Members">
                            <img src="../Admin View/ad-icons/user-fill.svg" width="35" height="35" alt="members">
                        </a>
                    </li>

                    <li class="nav-item active">
                        <a class="nav-icon" href="instructor-earnings.php" title="Earnings">
                            <img src="../Admin View/ad-icons/wallet-fill.svg" width="30" height="30" alt="earnings">
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <section class="main-area">
            <div class="main-content">
                <div class="earnings-header-row">
                    <h1 class="earnings-title">Earnings</h1>

                    <a class="main-website-btn" href="<?php echo htmlspecialchars($mainWebsiteHref); ?>">
                        <span class="btn-text">Main Website</span>
                        <span class="main-icon"><img src="../Admin View/ad-icons/arrow-circle-right.svg" alt=""></span>
                    </a>
                </div>

                <div class="earnings-stats">
                    <div class="earning-stat-card">
                        <div class="earning-stat-label">Estimated Earnings</div>
                        <div class="earning-stat-value">$<?php echo number_format($estimated_earnings); ?></div>
                    </div>

                    <div class="earning-stat-card">
                        <div class="earning-stat-label">Total from Classes/Member</div>
                        <div class="earning-stat-value">$<?php echo number_format($avg_price_per_class); ?></div>
                    </div>

                    <div class="earning-stat-card">
                        <div class="earning-stat-label">Earnings per Class (80%)</div>
                        <div class="earning-stat-value">$<?php echo number_format($earnings_per_class); ?></div>
                    </div>
                </div>

                <div class="expenses-section">
                    <div class="expenses-header">
                        <h2>Expenses</h2>
                        <span style="color: rgba(255, 255, 255, 0.5); font-size: 1.5rem; margin: 0 10px;">•</span>

                        <div class="month-selector">
                            <button type="button" class="month-button" id="monthButton">
                                <?php echo htmlspecialchars($current_month_name); ?>
                            </button>

                            <div class="month-dropdown" id="monthDropdown">
                                <?php foreach ($month_names as $month_num => $month_name): ?>
                                    <a href="?month=<?php echo (int)$month_num; ?>&year=<?php echo (int)$selected_year; ?>"
                                       class="month-option <?php echo ($month_num === $selected_month) ? 'selected' : ''; ?>">
                                        <?php echo htmlspecialchars($month_name); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="earnings-table-card">
                        <?php if (empty($classes_earnings)): ?>
                            <div class="no-data">
                                No earnings data available for <?php echo htmlspecialchars($current_month_name); ?> <?php echo (int)$selected_year; ?>.
                            </div>
                        <?php else: ?>
                            <table class="earnings-table">
                                <thead>
                                    <tr>
                                        <th>Class</th>
                                        <th>Price</th>
                                        <th>Members(booked)</th>
                                        <th>Total Earnings</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($classes_earnings as $class): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                            <td>$<?php echo number_format((int)$class['price']); ?></td>
                                            <td><?php echo number_format((int)$class['members_booked']); ?></td>
                                            <td>$<?php echo number_format((int)$class['total_earnings']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td><strong>Total</strong></td>
                                        <td>$<?php echo number_format((int)$total_price); ?></td>
                                        <td><?php echo number_format((int)$total_members); ?></td>
                                        <td>$<?php echo number_format((int)$total_earnings); ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const monthButton = document.getElementById('monthButton');
            const monthDropdown = document.getElementById('monthDropdown');

            if (!monthButton || !monthDropdown) return;

            monthButton.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                monthDropdown.classList.toggle('show');
            });

            document.addEventListener('click', function(e) {
                if (!monthButton.contains(e.target) && !monthDropdown.contains(e.target)) {
                    monthDropdown.classList.remove('show');
                }
            });
        });
    </script>
</body>
</html>
<?php mysqli_close($con); ?>
