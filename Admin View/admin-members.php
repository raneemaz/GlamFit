<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$err = "";
$ok = "";
$viewUserId = get_int('view');

$stats = member_stats();
$statsTotal    = $stats['total'];
$statsActive   = $stats['active'];
$statsMostPlan = planPretty($stats['top_period']);

$tableRes = member_list();

$member = null;
if ($viewUserId > 0) {
  $member = member_detail($viewUserId);
  if ($member) {
    $member["gym_id"] = gymIdFromUserId((int)$member["user_id"]);
  }
}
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
  <title>GlamFit - Member Management</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('../assets/css/staff/admin-members.css') ?>"/>
  <link rel="stylesheet" href="<?= asset('../assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('../assets/css/ui.css') ?>">
  <script src="<?= asset('../assets/js/ui.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= asset('../assets/css/staff/staff-responsive.css') ?>">
  <script src="<?= asset('../assets/js/staff.js') ?>" defer></script>
</head>
<body class="admin-members-body">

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

        <li class="nav-item ">
          <a class="nav-icon" href="admin-instructors.php" title="Instructors">
            <img src="ad-icons/notebook-fill.svg" width="35" height="35" alt="instructor">
          </a>
        </li>

        <li class="nav-item active">
          <a class="nav-icon" href="admin-members.php" title="Members">
            <img src="ad-icons/user-fill.svg" width="35" height="35" alt="members">
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-icon" href="admin-subscriptions.php" title="Subscriptions">
            <img src="ad-icons/credit-card-fill.svg" width="30" height="30" alt="subscriptions">
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-icon" href="admin-earnings.php" title="Earnings">
            <img src="ad-icons/wallet-fill.svg" width="30" height="30" alt="earnings">
          </a>
        </li>
      </ul>
    </nav>
  </aside>

  <main class="main">
    <header class="topbar">
      <h1 class="page-title">Member Management</h1>
      <div class="topbar-actions">
        <a class="main-website-btn" href="../index.php">
        Main Website <span class="arrow"><img src="ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" /></span>
      </a>
        <a class="main-website-btn logout-btn" href="../logout.php"><span class="btn-text">Logout</span></a>
      </div>
    </header>

    <?php if (isset($_GET["updated"])): ?>
      <div class="flash flash-ok" data-toast="success">Member updated successfully.</div>
    <?php endif; ?>
    <?php if (isset($_GET["deleted"])): ?>
      <div class="flash flash-ok" data-toast="success">Member deleted successfully.</div>
    <?php endif; ?>
    <?php if ($err !== ""): ?>
      <div class="flash flash-error" data-toast="error"><?= h($err) ?></div>
    <?php endif; ?>
    <?php if ($ok !== ""): ?>
      <div class="flash flash-ok" data-toast="success"><?= h($ok) ?></div>
    <?php endif; ?>

    <section class="stats">
      <div class="stat-card">
        <div class="stat-icon"><img src="../Admin View/ad-icons/user-duotone.svg"></div>
        <div class="stat-label">Total Members</div>
        <div class="stat-value"><?= (int)$statsTotal ?></div>
      </div>

      <div class="stat-card">
        <div class="stat-icon"><img src="../Admin View/ad-icons/user-duotone.svg"></div>
        <div class="stat-label">Active Members</div>
        <div class="stat-value"><?= (int)$statsActive ?></div>
      </div>

      <div class="stat-card">
        <div class="stat-icon"><img src="../Admin View/ad-icons/user-duotone.svg"></div>
        <div class="stat-label">Most Chosen Plan</div>
        <div class="stat-value big"><?= h($statsMostPlan) ?></div>
      </div>
    </section>

    <section class="table-wrap">
      <div class="table-card">
        <table class="members-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Age</th>
              <th>Gender</th>
              <th>Email</th>
              <th>Plan</th>
              <th>Plan Type</th>
              <th>Subscription Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($tableRes): ?>
              <?php foreach ($tableRes as $r): ?>
                <?php
                  $uid = (int)$r["user_id"];
                  $gid = gymIdFromUserId($uid);
                  $period = (string)($r["period"] ?? "");
                  $ptype = (string)($r["plan_type"] ?? "");
                  $status = (string)($r["status"] ?? "-");
                ?>
                <tr>
                  <td><?= h($gid) ?></td>
                  <td>
                    <a class="member-link" href="admin-members.php?view=<?= $uid ?>">
                      <?= h((string)$r["full_name"]) ?>
                    </a>
                  </td>
                  <td><?= h((string)$r["age"]) ?></td>
                  <td><?= h((string)$r["gender"]) ?></td>
                  <td><?= h((string)$r["email"]) ?></td>
                  <td><?= h(planPretty($period)) ?></td>
                  <td><?= h(planTypeShort($ptype)) ?></td>
                  <td>
                    <span class="status-badge <?= h(statusClass($status)) ?>">
                      <?= h(statusLabel($status)) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="8" class="empty">No members found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <div class="member-modal-backdrop <?= $member ? "is-open" : "" ?>">
      <div class="member-modal">
        <div class="member-modal-top">
          <a class="modal-close" href="admin-members.php" aria-label="Close">✕</a>
        </div>

        <?php if ($member): ?>
          <?php
            $status = (string)($member["status"] ?? "-");
            $period = (string)($member["period"] ?? "");
            $ptype = (string)($member["plan_type"] ?? "");
          ?>
          <div class="member-info">
            <div class="info-row"><span class="k">Full Name:</span> <span class="v"><?= h((string)$member["full_name"]) ?></span></div>
            <div class="info-row"><span class="k">Gym ID:</span> <span class="v"><?= h((string)$member["gym_id"]) ?></span></div>
            <div class="info-row"><span class="k">Age:</span> <span class="v"><?= h((string)$member["age"]) ?></span></div>
            <div class="info-row"><span class="k">Gender:</span> <span class="v"><?= h((string)$member["gender"]) ?></span></div>
            <div class="info-row"><span class="k">Email:</span> <span class="v"><?= h((string)$member["email"]) ?></span></div>
            <div class="info-row"><span class="k">Plan:</span> <span class="v"><?= h(planPretty($period)) ?></span></div>
            <div class="info-row"><span class="k">Plan Type:</span> <span class="v"><?= h(planTypeShort($ptype)) ?></span></div>
            <div class="info-row">
              <span class="k">Subscription Status:</span>
              <span class="v status-text <?= h(statusClass($status)) ?>"><?= h(statusLabel($status)) ?></span>
            </div>
            <div class="info-row"><span class="k">Subscription Start Date:</span> <span class="v"><?= h(fmtDate((string)($member["starts_at"] ?? ""))) ?></span></div>
            <div class="info-row"><span class="k">Subscription End Date:</span> <span class="v"><?= h(fmtDate((string)($member["ends_at"] ?? ""))) ?></span></div>
            <div class="info-row"><span class="k">Classes Booked:</span> <span class="v"><?= h((string)($member["classes_booked"] ?? "-")) ?></span></div>
          </div>

          <div class="modal-actions">
            <?php if ($status === "active"): ?>
              <a class="btn btn-freeze" href="admin-member-status.php?action=freeze&user_id=<?= (int)$member["user_id"] ?>">Freeze</a>
            <?php elseif ($status === "frozen"): ?>
              <a class="btn btn-freeze" href="admin-member-status.php?action=unfreeze&user_id=<?= (int)$member["user_id"] ?>">Unfreeze</a>
            <?php endif; ?>
            <?php if ($status === "active" || $status === "frozen"): ?>
              <a class="btn btn-cancel" href="admin-member-status.php?action=cancel&user_id=<?= (int)$member["user_id"] ?>">Cancel Membership</a>
            <?php endif; ?>
            <a class="btn btn-delete" href="admin-member-delete.php?user_id=<?= (int)$member["user_id"] ?>">Delete</a>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </main>

</body>
</html>
