<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . "/../glamfit_connection.php";

date_default_timezone_set("Asia/Beirut");

function gfCount(mysqli $con, string $sql): int {
  $res = mysqli_query($con, $sql);
  if (!$res) return 0;
  $row = mysqli_fetch_row($res);
  return isset($row[0]) ? (int)$row[0] : 0;
}

$currentYear = isset($_GET['year']) ? (int)$_GET['year'] : (int)date("Y");
$currentMonth = date("F");

$totalSubscriptions = gfCount($con, "SELECT COUNT(*) FROM `memberships`");

$activeSubscriptions = gfCount(
  $con,
  "SELECT COUNT(*) FROM `memberships` WHERE `status` = 'active' AND (`ends_at` IS NULL OR `ends_at` >= NOW())"
);

$frozenSubscriptions = gfCount(
  $con,
  "SELECT COUNT(*) FROM `memberships` WHERE `status` = 'frozen'"
);

$expiredSubscriptions = gfCount(
  $con,
  "SELECT COUNT(*) FROM `memberships` WHERE `status` = 'expired' OR (`ends_at` IS NOT NULL AND `ends_at` < NOW())"
);

$canceledSubscriptions = gfCount(
  $con,
  "SELECT COUNT(*) FROM `memberships` WHERE `status` = 'cancelled' OR `status` = 'canceled'"
);

$renewedSubscriptions = gfCount(
  $con,
  "SELECT COUNT(DISTINCT user_id) FROM `memberships` WHERE user_id IN (SELECT user_id FROM `memberships` GROUP BY user_id HAVING COUNT(*) > 1)"
);

$monthRevenue = 0.0;
$sqlMonthRevenue = "SELECT SUM(price) FROM `memberships` WHERE MONTH(starts_at) = MONTH(NOW()) AND YEAR(starts_at) = YEAR(NOW())";
$res = mysqli_query($con, $sqlMonthRevenue);
if ($res && $row = mysqli_fetch_row($res)) {
  $monthRevenue = $row[0] ? (float)$row[0] : 0.0;
}

$todayRevenue = 0.0;
$sqlTodayRevenue = "SELECT SUM(price) FROM `memberships` WHERE DATE(starts_at) = CURDATE()";
$res = mysqli_query($con, $sqlTodayRevenue);
if ($res && $row = mysqli_fetch_row($res)) {
  $todayRevenue = $row[0] ? (float)$row[0] : 0.0;
}

$yearRevenue = 0.0;
$sqlYearRevenue = "SELECT SUM(price) FROM `memberships` WHERE YEAR(starts_at) = ?";
$stmt = mysqli_prepare($con, $sqlYearRevenue);
if ($stmt) {
  mysqli_stmt_bind_param($stmt, "i", $currentYear);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);
  if ($row = mysqli_fetch_row($res)) {
    $yearRevenue = $row[0] ? (float)$row[0] : 0.0;
  }
  mysqli_stmt_close($stmt);
}

$totalInstructors = gfCount($con, "SELECT COUNT(*) FROM `instructor` WHERE `is_active` = 1");

$monthlyHistory = [];
$sqlHistory = "
  SELECT 
    MONTH(m.starts_at) as month_num,
    MONTHNAME(m.starts_at) as month_name,
    SUM(m.price) as total_revenue,
    COUNT(DISTINCT m.user_id) as total_members,
    COALESCE(money_spent_data.money_spent, 0) as money_spent,
    COALESCE(cb.total_classes, 0) as total_classes,
    COALESCE(canceled.canceled_bookings, 0) as canceled_bookings,
    COALESCE(active_subs.active_subscriptions, 0) as active_subscriptions,
    COALESCE(expired_subs.expired_subscriptions, 0) as expired_subscriptions,
    COALESCE(frozen_subs.frozen_subscriptions, 0) as frozen_subscriptions,
    COALESCE(canceled_subs.canceled_subscriptions, 0) as canceled_subscriptions,
    COALESCE(most_booked.most_booked_class, '-') as most_booked_class,
    COALESCE(most_revenue.most_booked_revenue, 0) as most_booked_revenue
  FROM memberships m
  LEFT JOIN (
  SELECT 
    MONTH(expense_date) as month_num,
    SUM(amount) as money_spent
  FROM expenses
  WHERE YEAR(expense_date) = ?
  GROUP BY MONTH(expense_date)
) money_spent_data ON money_spent_data.month_num = MONTH(m.starts_at)

  LEFT JOIN (
    SELECT MONTH(created_at) as month_num, COUNT(DISTINCT class_id) as total_classes
    FROM bookings
    WHERE YEAR(created_at) = ?
    GROUP BY MONTH(created_at)
  ) cb ON cb.month_num = MONTH(m.starts_at)
  LEFT JOIN (
    SELECT MONTH(created_at) as month_num, COUNT(*) as canceled_bookings
    FROM bookings
    WHERE status = 'cancelled' AND YEAR(created_at) = ?
    GROUP BY MONTH(created_at)
  ) canceled ON canceled.month_num = MONTH(m.starts_at)
  LEFT JOIN (
    SELECT MONTH(starts_at) as month_num, COUNT(*) as active_subscriptions
    FROM memberships
    WHERE status = 'active' AND YEAR(starts_at) = ?
    GROUP BY MONTH(starts_at)
  ) active_subs ON active_subs.month_num = MONTH(m.starts_at)
  LEFT JOIN (
    SELECT MONTH(starts_at) as month_num, COUNT(*) as expired_subscriptions
    FROM memberships
    WHERE status = 'expired' AND YEAR(starts_at) = ?
    GROUP BY MONTH(starts_at)
  ) expired_subs ON expired_subs.month_num = MONTH(m.starts_at)
  LEFT JOIN (
    SELECT MONTH(starts_at) as month_num, COUNT(*) as frozen_subscriptions
    FROM memberships
    WHERE status = 'frozen' AND YEAR(starts_at) = ?
    GROUP BY MONTH(starts_at)
  ) frozen_subs ON frozen_subs.month_num = MONTH(m.starts_at)
  LEFT JOIN (
    SELECT MONTH(starts_at) as month_num, COUNT(*) as canceled_subscriptions
    FROM memberships
    WHERE (status = 'cancelled' OR status = 'canceled') AND YEAR(starts_at) = ?
    GROUP BY MONTH(starts_at)
  ) canceled_subs ON canceled_subs.month_num = MONTH(m.starts_at)
  LEFT JOIN (
    SELECT 
      MONTH(bookings.created_at) as month_num, 
      class.name as most_booked_class,
      COUNT(*) as booking_count
    FROM bookings
    INNER JOIN class ON class.class_id = bookings.class_id
    WHERE YEAR(bookings.created_at) = ?
    GROUP BY MONTH(bookings.created_at), bookings.class_id, class.name
    ORDER BY booking_count DESC
  ) most_booked ON most_booked.month_num = MONTH(m.starts_at)
  LEFT JOIN (
    SELECT 
      MONTH(bookings.created_at) as month_num, 
      SUM(class.price) as most_booked_revenue
    FROM bookings
    INNER JOIN class ON class.class_id = bookings.class_id
    WHERE YEAR(bookings.created_at) = ? AND bookings.status = 'paid'
    GROUP BY MONTH(bookings.created_at)
  ) most_revenue ON most_revenue.month_num = MONTH(m.starts_at)
  WHERE YEAR(m.starts_at) = ?
  GROUP BY MONTH(m.starts_at)
  ORDER BY MONTH(m.starts_at)
";

$stmt = mysqli_prepare($con, $sqlHistory);
if ($stmt) {
  mysqli_stmt_bind_param(
    $stmt,
    "iiiiiiiiii",
    $currentYear,
    $currentYear,
    $currentYear,
    $currentYear,
    $currentYear,
    $currentYear,
    $currentYear,
    $currentYear,
    $currentYear,
    $currentYear
  );
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($res)) {
    $monthlyHistory[(int)$row['month_num']] = $row;
  }
  mysqli_stmt_close($stmt);
}

$months = [
  1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
  5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
  9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];

foreach ($months as $num => $name) {
  if (!isset($monthlyHistory[$num])) {
    $monthlyHistory[$num] = [
      'month_name' => $name,
      'total_revenue' => 0,
      'total_members' => 0,
      'money_spent' => 0,
      'total_classes' => 0,
      'canceled_bookings' => 0,
      'active_subscriptions' => 0,
      'expired_subscriptions' => 0,
      'frozen_subscriptions' => 0,
      'canceled_subscriptions' => 0,
      'most_booked_class' => '-',
      'most_booked_revenue' => 0
    ];
  }
}

$totalRevenue = 0.0;
$totalMembers = 0;
$totalMoneySpent = 0.0;
$totalClasses = 0;
$totalCanceledBookings = 0;
$totalActiveSubscriptions = 0;
$totalExpiredSubscriptions = 0;
$totalFrozenSubscriptions = 0;
$totalCanceledSubscriptions = 0;
$totalMostBookedRevenue = 0.0;

foreach ($monthlyHistory as $data) {
  $totalRevenue += (float)$data['total_revenue'];
  $totalMembers += (int)$data['total_members'];
  $totalMoneySpent += (float)$data['money_spent'];
  $totalClasses += (int)$data['total_classes'];
  $totalCanceledBookings += (int)$data['canceled_bookings'];
  $totalActiveSubscriptions += (int)$data['active_subscriptions'];
  $totalExpiredSubscriptions += (int)$data['expired_subscriptions'];
  $totalFrozenSubscriptions += (int)$data['frozen_subscriptions'];
  $totalCanceledSubscriptions += (int)$data['canceled_subscriptions'];
  $totalMostBookedRevenue += (float)$data['most_booked_revenue'];
}

$mainWebsiteHref = "../index.php";

$yearOptions = [];
$thisYear = (int)date("Y");
for ($i = 0; $i < 2; $i++) {
  $yearOptions[] = $thisYear - $i;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GlamFit - Subscription & Payment Management</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="admin_subscriptions.css" />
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
          <li class="nav-item">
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
          
          <li class="nav-item active">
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

    <section class="main">
      <div class="topbar">
        <h1 class="page-title">Subscription & Payment Management</h1>
        <a class="main-website-btn" href="<?php echo htmlspecialchars($mainWebsiteHref, ENT_QUOTES, 'UTF-8'); ?>">
          <span class="btn-text">Main Website</span>
          <span class="arrow">
            <img src="ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" />
          </span>
        </a>
      </div>

      <div class="stats">
        <div class="stat-card">
          <div class="stat-label">Total Subscriptions</div>
          <div class="stat-value"><?php echo number_format($totalSubscriptions); ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-label">Active Subscriptions</div>
          <div class="stat-value"><?php echo number_format($activeSubscriptions); ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-label">Frozen Subscriptions</div>
          <div class="stat-value"><?php echo number_format($frozenSubscriptions); ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-label">Expired Subscriptions</div>
          <div class="stat-value"><?php echo number_format($expiredSubscriptions); ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-label">Canceled Subscriptions</div>
          <div class="stat-value"><?php echo number_format($canceledSubscriptions); ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-label">Renewed Subscriptions</div>
          <div class="stat-value"><?php echo number_format($renewedSubscriptions); ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-label"><?php echo htmlspecialchars($currentMonth, ENT_QUOTES, 'UTF-8'); ?> Revenue</div>
          <div class="stat-value">$<?php echo number_format($monthRevenue); ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-label">Today Revenue</div>
          <div class="stat-value">$<?php echo number_format($todayRevenue); ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-label"><?php echo number_format($currentYear); ?> Revenue</div>
          <div class="stat-value">$<?php echo number_format($yearRevenue); ?></div>
        </div>
      </div>

      <div class="history-section">
        <div class="history-header">
          <h2 class="history-title">History</h2>

          <div style="display:flex; align-items:center; gap:15px;">
            <div class="year-selector" id="yearDropdown">
              <button type="button" class="year-trigger" id="yearTrigger" aria-haspopup="listbox" aria-expanded="false">
                <span class="year-value"><?php echo (int)$currentYear; ?></span>
                <span class="year-caret">▼</span>
              </button>

              <div class="year-menu" id="yearMenu" role="listbox" aria-label="Select year">
                <?php foreach ($yearOptions as $year): ?>
                  <button
                    type="button"
                    class="year-option <?php echo ((int)$year === (int)$currentYear) ? 'is-selected' : ''; ?>"
                    data-year="<?php echo (int)$year; ?>"
                    role="option"
                    aria-selected="<?php echo ((int)$year === (int)$currentYear) ? 'true' : 'false'; ?>"
                  >
                    <?php echo (int)$year; ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="scroll-arrows">
              <button class="scroll-btn" id="scrollLeft" title="Scroll Left" type="button">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
              </button>
              <button class="scroll-btn" id="scrollRight" title="Scroll Right" type="button">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
              </button>
            </div>
          </div>
        </div>

        <div class="table-scroll-wrapper view-1" id="tableWrapper">
          <table class="history-table">
            <thead>
              <tr>
                <th>Month</th>
                <th>Total Revenue</th>
                <th>Total Members</th>
                <th>Money Spent</th>
                <th>Total Classes/Week</th>
                <th>Canceled Bookings</th>
                <th>Total Instructors</th>
                <th>Total Active Subscriptions</th>
                <th>Total Expired Subscriptions</th>
                <th>Total Frozen Subscriptions</th>
                <th>Total Canceled Subscriptions</th>
                <th>Most Booked Class</th>
                <th>Total Members</th>
                <th>Most Booked Class Revenue</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($months as $num => $name): ?>
                <?php $data = $monthlyHistory[$num]; ?>
                <tr>
                  <td><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></td>
                  <td>$<?php echo number_format((float)$data['total_revenue']); ?></td>
                  <td><?php echo number_format((int)$data['total_members']); ?></td>
                  <td>$<?php echo number_format((float)$data['money_spent']); ?></td>
                  <td><?php echo number_format((int)$data['total_classes']); ?></td>
                  <td><?php echo number_format((int)$data['canceled_bookings']); ?></td>
                  <td><?php echo number_format($totalInstructors); ?></td>
                  <td><?php echo number_format((int)$data['active_subscriptions']); ?></td>
                  <td><?php echo number_format((int)$data['expired_subscriptions']); ?></td>
                  <td><?php echo number_format((int)$data['frozen_subscriptions']); ?></td>
                  <td><?php echo number_format((int)$data['canceled_subscriptions']); ?></td>
                  <td><?php echo htmlspecialchars((string)$data['most_booked_class'], ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo number_format((int)$data['total_members']); ?></td>
                  <td>$<?php echo number_format((float)$data['most_booked_revenue']); ?></td>
                </tr>
              <?php endforeach; ?>

              <tr>
                <td>Total</td>
                <td>$<?php echo number_format((float)$totalRevenue); ?></td>
                <td><?php echo number_format((int)$totalMembers); ?></td>
                <td>$<?php echo number_format((float)$totalMoneySpent); ?></td>
                <td><?php echo number_format((int)$totalClasses); ?></td>
                <td><?php echo number_format((int)$totalCanceledBookings); ?></td>
                <td><?php echo number_format($totalInstructors); ?></td>
                <td><?php echo number_format((int)$totalActiveSubscriptions); ?></td>
                <td><?php echo number_format((int)$totalExpiredSubscriptions); ?></td>
                <td><?php echo number_format((int)$totalFrozenSubscriptions); ?></td>
                <td><?php echo number_format((int)$totalCanceledSubscriptions); ?></td>

                <td>-</td>
                <td>-</td>
                <td>$<?php echo number_format((float)$totalMostBookedRevenue); ?></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </section>
  </div>

  <script>
    function changeYear(year) {
      window.location.href = '?year=' + year;
    }

    const yearDropdown = document.getElementById('yearDropdown');
    const yearTrigger = document.getElementById('yearTrigger');
    const yearMenu = document.getElementById('yearMenu');

    if (yearDropdown && yearTrigger && yearMenu) {
      const closeYear = () => {
        yearDropdown.classList.remove('open');
        yearTrigger.setAttribute('aria-expanded', 'false');
      };

      yearTrigger.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = yearDropdown.classList.toggle('open');
        yearTrigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });

      yearMenu.addEventListener('click', (e) => {
        const btn = e.target.closest('.year-option');
        if (!btn) return;
        changeYear(btn.dataset.year);
      });

      document.addEventListener('click', closeYear);

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeYear();
      });
    }

    const tableWrapper = document.getElementById('tableWrapper');
    const scrollLeftBtn = document.getElementById('scrollLeft');
    const scrollRightBtn = document.getElementById('scrollRight');

    let currentView = 1;

    if (scrollLeftBtn && scrollRightBtn && tableWrapper) {
      function updateButtonStates() {
        if (currentView === 1) {
          scrollLeftBtn.style.opacity = '0.3';
          scrollLeftBtn.style.cursor = 'not-allowed';
          scrollRightBtn.style.opacity = '1';
          scrollRightBtn.style.cursor = 'pointer';
        } else if (currentView === 2) {
          scrollLeftBtn.style.opacity = '1';
          scrollLeftBtn.style.cursor = 'pointer';
          scrollRightBtn.style.opacity = '1';
          scrollRightBtn.style.cursor = 'pointer';
        } else if (currentView === 3) {
          scrollLeftBtn.style.opacity = '1';
          scrollLeftBtn.style.cursor = 'pointer';
          scrollRightBtn.style.opacity = '0.3';
          scrollRightBtn.style.cursor = 'not-allowed';
        }
      }

      scrollLeftBtn.addEventListener('click', () => {
        if (currentView > 1) {
          currentView--;
          tableWrapper.classList.remove('view-1', 'view-2', 'view-3');
          tableWrapper.classList.add('view-' + currentView);
          updateButtonStates();
        }
      });

      scrollRightBtn.addEventListener('click', () => {
        if (currentView < 3) {
          currentView++;
          tableWrapper.classList.remove('view-1', 'view-2', 'view-3');
          tableWrapper.classList.add('view-' + currentView);
          updateButtonStates();
        }
      });

      updateButtonStates();
    }
  </script>
</body>
</html>
