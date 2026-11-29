<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/booking.php';

$instructor_id = require_instructor();
$instructor = db_one('SELECT instructor_id, first_name, last_name FROM instructor WHERE instructor_id = ?', [$instructor_id]);

$selected_month = get_int('month', (int)date('n'));
$selected_year  = get_int('year', (int)date('Y'));
if ($selected_month < 1 || $selected_month > 12) $selected_month = (int)date('n');
if ($selected_year < 2000 || $selected_year > 2100) $selected_year = (int)date('Y');

$month_names = [
  1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
  5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
  9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];
$current_month_name = $month_names[$selected_month];

// What members actually paid that month for each of my classes (all sessions).
$classes_earnings = db_all(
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
  [$selected_month, $selected_year, $instructor_id]
);

$total_price = $total_members = $total_earnings = 0;
foreach ($classes_earnings as &$row) {
  $row['price'] = (int)$row['price'];
  $row['members_booked'] = (int)$row['members_booked'];
  $row['total_earnings'] = (int)round((float)$row['total_earnings']);
  $total_price    += $row['price'];
  $total_members  += $row['members_booked'];
  $total_earnings += $row['total_earnings'];
}
unset($row);

$instructor_share   = GF_INSTRUCTOR_SHARE;
// "Total Earnings" per class is already the instructor's own payout:
// a share of paid bookings + a flat fee for bookings included in a membership.
$estimated_earnings = $total_earnings;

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
  <link rel="stylesheet" href="<?= asset('../theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('../staff-responsive.css') ?>">
  <script src="<?= asset('../staff.js') ?>" defer></script>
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

                    <div class="topbar-actions">
        <a class="main-website-btn" href="<?php echo htmlspecialchars($mainWebsiteHref); ?>">
                        <span class="btn-text">Main Website</span>
                        <span class="main-icon"><img src="../Admin View/ad-icons/arrow-circle-right.svg" alt=""></span>
                    </a>
        <a class="main-website-btn logout-btn" href="../logout.php"><span class="btn-text">Logout</span></a>
      </div>
                </div>

                <div class="earnings-stats">
                    <div class="earning-stat-card">
                        <div class="earning-stat-label">Your Earnings</div>
                        <div class="earning-stat-value">$<?php echo number_format($estimated_earnings); ?></div>
                    </div>

                    <div class="earning-stat-card">
                        <div class="earning-stat-label">Total from Classes/Member</div>
                        <div class="earning-stat-value">$<?php echo number_format($avg_price_per_class); ?></div>
                    </div>

                    <div class="earning-stat-card">
                        <div class="earning-stat-label">Per Paid Booking (<?php echo (int)round(GF_INSTRUCTOR_SHARE * 100); ?>%) · $<?php echo e(rtrim(rtrim(number_format(instructor_fee_per_included_booking(), 2), '0'), '.')); ?> per Included Booking</div>
                        <div class="earning-stat-value">$<?php echo number_format($earnings_per_class); ?></div>
                    </div>
                </div>

                <div class="expenses-section">
                    <div class="expenses-header">
                        <h2>Earnings by Class</h2>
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
                                        <th>Your Earnings</th>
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
