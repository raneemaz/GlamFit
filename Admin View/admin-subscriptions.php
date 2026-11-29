<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$thisYear = (int)date("Y");
$currentYear = get_int('year', $thisYear);
if ($currentYear < 2000 || $currentYear > $thisYear) $currentYear = $thisYear;
$currentMonth = date("F");

$sum = subscription_summary($currentYear);
$totalSubscriptions    = $sum['total'];
$activeSubscriptions   = $sum['active'];
$frozenSubscriptions   = $sum['frozen'];
$expiredSubscriptions  = $sum['expired'];
$canceledSubscriptions = $sum['cancelled'];
$renewedSubscriptions  = $sum['renewed'];
$monthRevenue = $sum['revenue_month'];
$todayRevenue = $sum['revenue_today'];
$yearRevenue  = $sum['revenue_year'];
$totalInstructors = $sum['instructors'];

$months = GF_MONTHS;
$monthlyHistory = subscription_history($currentYear);
$t = subscription_history_totals($monthlyHistory);
$totalRevenue               = $t['total_revenue'];
$totalMembers               = $t['total_members'];
$totalMoneySpent            = $t['money_spent'];
$totalClasses               = $t['total_classes'];
$totalCanceledBookings      = $t['canceled_bookings'];
$totalActiveSubscriptions   = $t['active_subscriptions'];
$totalExpiredSubscriptions  = $t['expired_subscriptions'];
$totalFrozenSubscriptions   = $t['frozen_subscriptions'];
$totalCanceledSubscriptions = $t['canceled_subscriptions'];
$totalMostBookedRevenue     = $t['most_booked_revenue'];

$mainWebsiteHref = "../index.php";
$yearOptions = [$thisYear, $thisYear - 1, $thisYear - 2];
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
  <title>GlamFit - Subscription & Payment Management</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="<?= asset('../assets/css/staff/admin-subscriptions.css') ?>" />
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
        <div class="topbar-actions">
        <a class="main-website-btn" href="<?php echo htmlspecialchars($mainWebsiteHref, ENT_QUOTES, 'UTF-8'); ?>">
          <span class="btn-text">Main Website</span>
          <span class="arrow">
            <img src="ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" />
          </span>
        </a>
        <a class="main-website-btn logout-btn" href="../logout.php"><span class="btn-text">Logout</span></a>
      </div>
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
                  <td><?php echo number_format((int)$data['most_booked_members']); ?></td>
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
