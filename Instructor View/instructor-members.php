<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$instructor_id = require_instructor();

$counts = instructor_counters($instructor_id);
$total_members  = $counts['members'];
$active_members = $counts['recent_members'];
$classes_with_members = instructor_class_members($instructor_id);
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
    <title>Member Management - GlamFit</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

    <link rel="stylesheet" href="<?= asset('../assets/css/staff/instructor-members.css') ?>" />
    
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

                    <li class="nav-item active">
                        <a class="nav-icon" href="instructor-members.php" title="Members">
                            <img src="../Admin View/ad-icons/user-fill.svg" width="35" height="35" alt="members">
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-icon" href="instructor-earnings.php" title="Earnings">
                            <img src="../Admin View/ad-icons/wallet-fill.svg" width="30" height="30" alt="earnings">
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

   
     
        <section class="main-area">
  <div class="main-content">

    <div class="header">
      <h1>Member Management</h1>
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

    <div class="members-stats">
      <div class="stat-box">
        <div class="stat-icon">
          <img src="../Admin View/ad-icons/user-duotone.svg" width="48" height="48" alt="active members">
        </div>
        <div class="stat-label">Active Members</div>
        <div class="stat-number"><?php echo number_format($active_members); ?></div>
      </div>

      <div class="stat-box">
        <div class="stat-icon">
          <img src="../Admin View/ad-icons/credit-card-duotone.svg" width="48" height="48" alt="total members">
        </div>
        <div class="stat-label">Total Members</div>
        <div class="stat-number"><?php echo number_format($total_members); ?></div>
      </div>
    </div>

    <div class="class-sections">
    <?php if (empty($classes_with_members)): ?>
      <div class="card">
        <div class="no-members">No classes or members found.</div>
      </div>
    <?php else: ?>
      <?php foreach ($classes_with_members as $class_id => $class_data): ?>
        <div class="class-section">
          <h2 class="class-section-header"><?php echo htmlspecialchars($class_data['name']); ?></h2>

          <div class="card">
            <div class="table-wrapper">
              <table class="classes-table">
                <thead>
                  <tr>
                    <th>Name</th>
                    <th>Age</th>
                    <th>Gender</th>
                    <th>Email</th>
                    <th>Subscription Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($class_data['members'])): ?>
                    <tr>
                      <td colspan="5" class="no-members">No members enrolled in this class yet.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($class_data['members'] as $member): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($member['name']); ?></td>
                        <td><?php echo (int)$member['age']; ?></td>
                        <td><?php echo htmlspecialchars($member['gender']); ?></td>
                        <td><?php echo htmlspecialchars($member['email']); ?></td>
                        <td>
                          <span class="status-badge status-<?php echo strtolower($member['subscription_status']); ?>">
                            <?php echo htmlspecialchars($member['subscription_status']); ?>
                          </span>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
    </div>

  </div>
</section>

</body>
</html>

<?php
?>