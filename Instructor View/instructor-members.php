<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . "/../glamfit_connection.php";

$instructor_id = (int)$_SESSION['instructor_id'];


$instructor_query = "SELECT * FROM instructor WHERE instructor_id = ? AND is_active = 1";
$stmt_instructor = mysqli_prepare($con, $instructor_query);
mysqli_stmt_bind_param($stmt_instructor, "i", $instructor_id);
mysqli_stmt_execute($stmt_instructor);
$instructor_result = mysqli_stmt_get_result($stmt_instructor);
$instructor = mysqli_fetch_assoc($instructor_result);

if (!$instructor) {
    session_destroy();
    header("Location: instructor-login.php");
    exit();
}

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


$classes_query = "
    SELECT 
        c.class_id,
        c.name AS class_name,
        c.category,
        u.user_id,
        u.first_name,
        u.last_name,
        u.email,
        u.age,
        u.gender,
        m.status AS subscription_status,
        cb.created_at AS booking_date
    FROM class c
    LEFT JOIN class_booking cb ON c.class_id = cb.class_id
    LEFT JOIN user u ON cb.user_id = u.user_id
    LEFT JOIN (
        SELECT user_id, status, ends_at
        FROM memberships
        WHERE (status = 'active' OR status = 'expired' OR status = 'cancelled')
        ORDER BY membership_id DESC
    ) m ON u.user_id = m.user_id
    WHERE c.instructor_id = ? AND c.is_active = 1
    ORDER BY c.name, u.last_name, u.first_name
";

$stmt = mysqli_prepare($con, $classes_query);
mysqli_stmt_bind_param($stmt, "i", $instructor_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$classes_with_members = [];
while ($row = mysqli_fetch_assoc($result)) {
    $class_id = $row['class_id'];
    $class_name = $row['class_name'];
    
    if (!isset($classes_with_members[$class_id])) {
        $classes_with_members[$class_id] = [
            'name' => $class_name,
            'category' => $row['category'],
            'members' => []
        ];
    }
    
    if ($row['user_id']) {
        $status_display = 'Active';
        if ($row['subscription_status']) {
            $status_display = ucfirst($row['subscription_status']);
        }
        
        $classes_with_members[$class_id]['members'][] = [
            'name' => $row['first_name'] . ' ' . $row['last_name'],
            'age' => $row['age'],
            'gender' => $row['gender'],
            'email' => $row['email'],
            'subscription_status' => $status_display
        ];
    }
}

mysqli_stmt_close($stmt);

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
      <a class="main-website-btn" href="<?php echo htmlspecialchars($mainWebsiteHref); ?>">
        <span class="btn-text">Main Website</span>
        <span class="main-icon">
          <img src="../Admin View/ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" />
        </span>
      </a>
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
</section>

</body>
</html>

<?php
mysqli_close($con);
?>