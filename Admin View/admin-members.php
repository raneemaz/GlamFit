<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/booking.php';

require_admin();

function h($v): string {
  return e($v);
}

function gymIdFromUserId(int $userId): string {
  return "GF-A" . str_pad((string)$userId, 4, "0", STR_PAD_LEFT);
}

function statusLabel(string $status): string {
  $s = strtolower(trim($status));
  $labels = ['active' => 'Active', 'expired' => 'Expired', 'cancelled' => 'Cancelled', 'frozen' => 'Frozen'];
  return $labels[$s] ?? ($status !== '' ? ucfirst($status) : '-');
}

function statusClass(string $status): string {
  $s = strtolower(trim($status));
  return in_array($s, ['active', 'expired', 'cancelled', 'frozen'], true) ? 'status-' . $s : 'status-default';
}

function fmtDate(?string $dt): string {
  if (!$dt) return "-";
  $ts = strtotime($dt);
  return $ts ? date("F j, Y", $ts) : "-";
}

function planTypeShort(string $planType): string {
  $t = preg_replace('/\b(monthly|yearly|membership)\b/i', '', trim($planType));
  $t = trim(preg_replace('/\s+/', ' ', (string)$t));
  return $t !== "" ? $t : "-";
}

function planPretty(string $period): string {
  $p = strtolower(trim($period));
  if ($p === "monthly") return "Monthly";
  if ($p === "yearly") return "Yearly";
  return $period !== "" ? ucfirst($period) : "-";
}

// Keep statuses truthful before counting.
db_run("UPDATE memberships SET status = 'expired' WHERE status = 'active' AND ends_at IS NOT NULL AND ends_at < NOW()");

$err = "";
$ok = "";
$viewUserId = get_int('view');

// Each member's most recent membership.
$latestJoin = "LEFT JOIN memberships m ON m.membership_id = (
    SELECT m2.membership_id FROM memberships m2
     WHERE m2.user_id = u.user_id
     ORDER BY m2.starts_at DESC, m2.membership_id DESC LIMIT 1)";

$statsTotal  = (int)db_value('SELECT COUNT(*) FROM `user`', [], 0);
$statsActive = (int)db_value("SELECT COUNT(*) FROM `user` u $latestJoin WHERE m.status = 'active'", [], 0);
$statsMostPlan = planPretty((string)db_value(
  "SELECT m.period FROM `user` u $latestJoin WHERE m.membership_id IS NOT NULL GROUP BY m.period ORDER BY COUNT(*) DESC LIMIT 1",
  [], ''
));

$tableRes = db_all(
  "SELECT u.user_id, CONCAT(u.first_name, ' ', u.last_name) AS full_name, u.age, u.gender, u.email,
          m.period, m.plan_type, m.status
     FROM `user` u $latestJoin
    ORDER BY u.user_id ASC"
);

$member = null;
if ($viewUserId > 0) {
  $member = db_one(
    "SELECT u.user_id, CONCAT(u.first_name, ' ', u.last_name) AS full_name, u.age, u.gender, u.email,
            m.period, m.plan_type, m.status, m.starts_at, m.ends_at
       FROM `user` u $latestJoin
      WHERE u.user_id = ? LIMIT 1",
    [$viewUserId]
  );
  if ($member) {
    $member["gym_id"] = gymIdFromUserId((int)$member["user_id"]);
    $member["classes_booked"] = (string)db_value(
      "SELECT GROUP_CONCAT(DISTINCT CONCAT(c.name, IFNULL(CONCAT(' (', s.day, ')'), '')) ORDER BY c.name SEPARATOR ', ')
         FROM bookings b
         JOIN class c ON c.class_id = b.class_id
         LEFT JOIN class_session s ON s.session_id = b.session_id
        WHERE b.user_id = ? AND b.status = 'enrolled'",
      [(int)$member["user_id"]], '-'
    ) ?: '-';
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GlamFit - Member Management</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="admin_members.css"/>
  <link rel="stylesheet" href="<?= asset('../theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('../staff-responsive.css') ?>">
  <script src="<?= asset('../staff.js') ?>" defer></script>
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
      <div class="flash flash-ok">Member updated successfully.</div>
    <?php endif; ?>
    <?php if (isset($_GET["deleted"])): ?>
      <div class="flash flash-ok">Member deleted successfully.</div>
    <?php endif; ?>
    <?php if ($err !== ""): ?>
      <div class="flash flash-error"><?= h($err) ?></div>
    <?php endif; ?>
    <?php if ($ok !== ""): ?>
      <div class="flash flash-ok"><?= h($ok) ?></div>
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
