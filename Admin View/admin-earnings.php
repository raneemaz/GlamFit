<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/booking.php';

require_admin();

$month = get_int('month', (int)date('n'));
$year  = get_int('year', (int)date('Y'));
if ($month < 1 || $month > 12) $month = (int)date('n');
if ($year < 2000 || $year > 2100) $year = (int)date('Y');

$months = [
  1 => 'January', 2 => 'February', 3 => 'March',
  4 => 'April', 5 => 'May', 6 => 'June',
  7 => 'July', 8 => 'August', 9 => 'September',
  10 => 'October', 11 => 'November', 12 => 'December'
];

// Revenue = everything actually paid that month (memberships + class bookings).
$rev = db_one(
  "SELECT COALESCE(SUM(amount), 0) AS total,
          COALESCE(SUM(CASE WHEN purpose = 'class' THEN instructor_payout END), 0) AS payouts
     FROM payments
    WHERE status = 'paid' AND MONTH(created_at) = ? AND YEAR(created_at) = ?",
  [$month, $year]
);
$monthlyRevenue     = (float)$rev['total'];
// Instructors earn a share of paid bookings plus a flat fee per membership-included booking
// (stored on each payment when it was made); the gym keeps the rest.
$instructorEarnings = (float)$rev['payouts'];
$adminEarnings      = $monthlyRevenue - $instructorEarnings;

$totalExpenses = (float)db_value(
  'SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ?',
  [$month, $year], 0
);

$expensesRows = db_all(
  "SELECT title, category, amount, DATE_FORMAT(expense_date, '%Y-%m-%d') AS formatted_date, notes
     FROM expenses
    WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ?
    ORDER BY expense_date DESC",
  [$month, $year]
);

$netProfit = $adminEarnings - $totalExpenses;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin | Earnings</title>
  <?php $cssVer = file_exists(__DIR__ . '/admin-earnings.css') ? filemtime(__DIR__ . '/admin-earnings.css') : time(); ?>
  <link rel="stylesheet" href="admin-earnings.css?v=<?= (int)$cssVer ?>">
  <link rel="stylesheet" href="<?= asset('../theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('../staff-responsive.css') ?>">
  <script src="<?= asset('../staff.js') ?>" defer></script>
</head>
<body>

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
      <li class="nav-item">
        <a class="nav-icon" href="admin-subscriptions.php" title="Subscriptions">
          <img src="ad-icons/credit-card-fill.svg" width="30" height="30" alt="subscriptions">
        </a>
      </li>
      <li class="nav-item active">
        <a class="nav-icon" href="admin-earnings.php" title="Earnings">
          <img src="ad-icons/wallet-fill.svg" width="30" height="30" alt="earnings">
        </a>
      </li>
    </ul>
  </nav>
</aside>

<div class="container">
  <main class="main-panel">
    <div class="panel-card">
      <div class="header">
        <h1>Financial Management</h1>
        <div class="topbar-actions">
        <a class="main-website-btn" href="../index.php">
          <span class="btn-text">Main Website</span>
          <span class="main-icon">
            <img src="ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" />
          </span>
        </a>
        <a class="main-website-btn logout-btn" href="../logout.php"><span class="btn-text">Logout</span></a>
      </div>
      </div>

      <div class="cards">
        <div class="stat-card">
          <span>Monthly Revenue</span>
          <h2>$<?= number_format($monthlyRevenue, 0) ?></h2>
        </div>
        <div class="stat-card">
          <span>Gym Earnings (after instructor payouts)</span>
          <h2>$<?= number_format($adminEarnings, 0) ?></h2>
        </div>
        <div class="stat-card">
          <span>Instructor Payouts (<?= (int)round(GF_INSTRUCTOR_SHARE * 100) ?>% of paid classes + $<?= e(rtrim(rtrim(number_format(instructor_fee_per_included_booking(), 2), '0'), '.')) ?> per included booking)</span>
          <h2>$<?= number_format($instructorEarnings, 0) ?></h2>
        </div>
        <div class="stat-card">
          <span>Expenses</span>
          <h2>$<?= number_format($totalExpenses, 0) ?></h2>
        </div>
        <div class="stat-card">
          <span>Net Profit</span>
          <h2>$<?= number_format($netProfit, 0) ?></h2>
        </div>
      </div>

      <section class="expenses-section">
                <h3 class="expenses-header">
        <span class="expenses-title">Expenses</span>

        <div class="filters-inline">
            <div class="month-selector" id="monthDropdown">
            <button type="button"
                    class="filter-btn"
                    id="monthTrigger"
                    data-month="<?= (int)$month ?>"
                    aria-haspopup="listbox"
                    aria-expanded="false">
                <?= htmlspecialchars($months[$month]) ?>
                <span class="filter-caret">▼</span>
            </button>

            <div class="month-menu" id="monthMenu" role="listbox" aria-label="Select month">
                <?php foreach ($months as $num => $name): ?>
                <a class="filter-option<?= ((int)$num === (int)$month) ? ' is-selected' : '' ?>"
                    href="?month=<?= (int)$num ?>&year=<?= (int)$year ?>"
                    data-month="<?= (int)$num ?>"
                    role="option"
                    aria-selected="<?= ((int)$num === (int)$month) ? 'true' : 'false' ?>">
                    <?= htmlspecialchars($name) ?>
                </a>
                <?php endforeach; ?>
            </div>
            </div>

            <?php
            $yearOptions = [];
            $thisYear = (int)date('Y');
            for ($i = 0; $i < 6; $i++) $yearOptions[] = $thisYear - $i;
            ?>

            <div class="year-selector" id="yearDropdown">
            <button type="button"
                    class="filter-btn"
                    id="yearTrigger"
                    data-year="<?= (int)$year ?>"
                    aria-haspopup="listbox"
                    aria-expanded="false">
                <?= (int)$year ?>
                <span class="filter-caret">▼</span>
            </button>

            <div class="year-menu" id="yearMenu" role="listbox" aria-label="Select year">
                <?php foreach ($yearOptions as $yy): ?>
                <a class="filter-option<?= ((int)$yy === (int)$year) ? ' is-selected' : '' ?>"
                    href="?month=<?= (int)$month ?>&year=<?= (int)$yy ?>"
                    data-year="<?= (int)$yy ?>"
                    role="option"
                    aria-selected="<?= ((int)$yy === (int)$year) ? 'true' : 'false' ?>">
                    <?= (int)$yy ?>
                </a>
                <?php endforeach; ?>
            </div>
            </div>
        </div>
        </h3>


        <div class="expenses-body">
          <table class="expenses-table">
            <thead>
              <tr>
                <th>Expense</th>
                <th>Category</th>
                <th>Amount</th>
                <th>Date</th>
                <th>Notes</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($expensesRows)): ?>
                <tr>
                  <td colspan="5" style="text-align:center; opacity:.7;">No expenses for this month.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($expensesRows as $row): ?>
                  <tr>
                    <td><?= htmlspecialchars((string)$row['title']) ?></td>
                    <td><?= htmlspecialchars((string)$row['category']) ?></td>
                    <td>$<?= number_format((float)$row['amount'], 0) ?></td>
                    <td><?= htmlspecialchars((string)$row['formatted_date']) ?></td>
                    <td><?= htmlspecialchars((string)$row['notes']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>

  

  <script>
  document.addEventListener('DOMContentLoaded', function () {
    function setupDropdown(rootId, triggerId, menuId, optionSelector, dataKey) {
      const root = document.getElementById(rootId);
      const trigger = document.getElementById(triggerId);
      const menu = document.getElementById(menuId);
      if (!root || !trigger || !menu) return;

      const close = () => {
        root.classList.remove('open');
        trigger.setAttribute('aria-expanded', 'false');
      };

      const open = () => {
        root.classList.add('open');
        trigger.setAttribute('aria-expanded', 'true');
        const val = String(trigger.dataset[dataKey] || '');
        const active = menu.querySelector(optionSelector + '[data-' + dataKey + '="' + val + '"]');
        if (active) active.scrollIntoView({ block: 'center' });
      };

      trigger.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (root.classList.contains('open')) close();
        else {
          document.querySelectorAll('.month-selector.open, .year-selector.open').forEach(el => {
            if (el !== root) el.classList.remove('open');
          });
          open();
        }
      });

      document.addEventListener('click', (e) => {
        if (!root.classList.contains('open')) return;
        if (e.target.closest('#' + rootId)) return;
        close();
      });

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') close();
      });
    }

    setupDropdown('monthDropdown','monthTrigger','monthMenu','.filter-option','month');
    setupDropdown('yearDropdown','yearTrigger','yearMenu','.filter-option','year');
  });
</script>

</div>

</body>
</html>
