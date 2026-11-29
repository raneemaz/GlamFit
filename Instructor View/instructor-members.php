<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/booking.php';

$instructor_id = require_instructor();
$instructor = db_one('SELECT instructor_id, first_name, last_name FROM instructor WHERE instructor_id = ?', [$instructor_id]);

$total_members = (int)db_value(
  "SELECT COUNT(DISTINCT b.user_id) FROM bookings b JOIN class c ON c.class_id = b.class_id
    WHERE c.instructor_id = ? AND b.status = 'enrolled'",
  [$instructor_id], 0
);
$active_members = (int)db_value(
  "SELECT COUNT(DISTINCT b.user_id) FROM bookings b JOIN class c ON c.class_id = b.class_id
    WHERE c.instructor_id = ? AND b.status = 'enrolled' AND b.created_at >= (NOW() - INTERVAL 30 DAY)",
  [$instructor_id], 0
);

// One row per enrolled member per class; membership = that member's latest one (no duplicates).
$rows = db_all(
  "SELECT c.class_id, c.name AS class_name, c.category,
          u.user_id, u.first_name, u.last_name, u.email, u.age, u.gender,
          s.day, m.status AS subscription_status
     FROM class c
     LEFT JOIN bookings b ON b.class_id = c.class_id AND b.status = 'enrolled'
     LEFT JOIN class_session s ON s.session_id = b.session_id
     LEFT JOIN `user` u ON u.user_id = b.user_id
     LEFT JOIN memberships m ON m.membership_id = (
       SELECT m2.membership_id FROM memberships m2 WHERE m2.user_id = u.user_id
        ORDER BY m2.starts_at DESC, m2.membership_id DESC LIMIT 1)
    WHERE c.instructor_id = ? AND c.is_active = 1
    ORDER BY c.name, u.last_name, u.first_name",
  [$instructor_id]
);

$classes_with_members = [];
foreach ($rows as $row) {
  $cid = (int)$row['class_id'];
  if (!isset($classes_with_members[$cid])) {
    $classes_with_members[$cid] = ['name' => $row['class_name'], 'category' => $row['category'], 'members' => []];
  }
  if ($row['user_id']) {
    $classes_with_members[$cid]['members'][] = [
      'name'  => $row['first_name'] . ' ' . $row['last_name'] . ($row['day'] ? ' (' . $row['day'] . ')' : ''),
      'age'   => $row['age'],
      'gender' => $row['gender'],
      'email' => $row['email'],
      'subscription_status' => $row['subscription_status'] ? ucfirst($row['subscription_status']) : 'No membership',
    ];
  }
}

$mainWebsiteHref = "../index.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Member Management - GlamFit</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

    <link rel="stylesheet" href="instructor_members.css" />
    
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