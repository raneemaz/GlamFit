<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . "/../glamfit_connection.php";

$admin_id = isset($_SESSION["admin_id"]) ? (int)$_SESSION["admin_id"] : 0;
if ($admin_id <= 0) {
  header("Location: ../IALogin.php");
  exit();
}

if (empty($_SESSION["csrf_token"])) {
  $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION["csrf_token"];

function h(string $v): string {
  return htmlspecialchars($v, ENT_QUOTES, "UTF-8");
}

function gymIdFromUserId(int $userId): string {
  return "GF-A" . str_pad((string)$userId, 4, "0", STR_PAD_LEFT);
}

function statusLabel(string $status): string {
  $s = strtolower(trim($status));
  if ($s === "active") return "Active";
  if ($s === "expired") return "Expired";
  if ($s === "cancelled" || $s === "canceled") return "Cancelled";
  if ($s === "frozen" || $s === "frozen") return "Frozen";
  return $status !== "" ? ucfirst($status) : "-";
}

function statusClass(string $status): string {
  $s = strtolower(trim($status));
  if ($s === "active") return "status-active";
  if ($s === "expired") return "status-expired";
  if ($s === "cancelled" || $s === "canceled") return "status-cancelled";
  if ($s === "frozen" || $s === "frozen") return "status-frozen";
  return "status-default";
}

function fmtDate(?string $dt): string {
  if (!$dt) return "-";
  $ts = strtotime($dt);
  if (!$ts) return "-";
  return date("F j, Y", $ts);
}

function planTypeShort(string $planType): string {
  $t = trim($planType);
  $t = preg_replace('/\bmonthly\b/i', '', $t);
  $t = preg_replace('/\byearly\b/i', '', $t);
  $t = preg_replace('/\bmembership\b/i', '', $t);
  $t = trim(preg_replace('/\s+/', ' ', (string)$t));
  return $t !== "" ? $t : "-";
}

function planPretty(string $period): string {
  $p = strtolower(trim($period));
  if ($p === "monthly") return "Monthly";
  if ($p === "yearly") return "Yearly";
  return $period !== "" ? ucfirst($period) : "-";
}

$err = "";
$ok = "";

$viewUserId = isset($_GET["view"]) ? (int)$_GET["view"] : 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $token = isset($_POST["csrf_token"]) ? (string)$_POST["csrf_token"] : "";
  if (!hash_equals($csrf, $token)) {
    $err = "Invalid request.";
  } else {
    $action = isset($_POST["action"]) ? (string)$_POST["action"] : "";
    $targetUserId = isset($_POST["user_id"]) ? (int)$_POST["user_id"] : 0;

    if ($targetUserId <= 0) {
      $err = "Member not found.";
    } else {
      $stmtU = mysqli_prepare($con, "SELECT user_id FROM `user` WHERE user_id = ? LIMIT 1");
      if (!$stmtU) {
        $err = "Database error.";
      } else {
        mysqli_stmt_bind_param($stmtU, "i", $targetUserId);
        mysqli_stmt_execute($stmtU);
        $resU = mysqli_stmt_get_result($stmtU);
        $u = $resU ? mysqli_fetch_assoc($resU) : null;
        mysqli_stmt_close($stmtU);

        if (!$u) {
          $err = "Member not found.";
        } else {
          $stmtM = mysqli_prepare($con, "
            SELECT membership_id
            FROM memberships
            WHERE user_id = ?
            ORDER BY starts_at DESC, membership_id DESC
            LIMIT 1
          ");
          if (!$stmtM) {
            $err = "Database error.";
          } else {
            mysqli_stmt_bind_param($stmtM, "i", $targetUserId);
            mysqli_stmt_execute($stmtM);
            $resM = mysqli_stmt_get_result($stmtM);
            $mrow = $resM ? mysqli_fetch_assoc($resM) : null;
            mysqli_stmt_close($stmtM);

            if (!$mrow) {
              $err = "No membership found for this member.";
            } else {
              $latestMembershipId = (int)$mrow["membership_id"];

              if ($action === "freeze" || $action === "cancel") {
                $newStatus = ($action === "freeze") ? "frozen" : "cancelled";

                $stmtUpd = mysqli_prepare($con, "
                  UPDATE memberships
                  SET status = ?, active_user_id = NULL
                  WHERE membership_id = ?
                ");
                if (!$stmtUpd) {
                  $err = "Database error.";
                } else {
                  mysqli_stmt_bind_param($stmtUpd, "si", $newStatus, $latestMembershipId);
                  if (mysqli_stmt_execute($stmtUpd)) {
                    header("Location: admin-members.php?view=" . $targetUserId . "&updated=1");
                    exit();
                  } else {
                    $err = "Update failed.";
                  }
                  mysqli_stmt_close($stmtUpd);
                }
              } elseif ($action === "delete") {
                mysqli_begin_transaction($con);
                try {
                  $stmt1 = mysqli_prepare($con, "DELETE FROM class_booking WHERE user_id = ?");
                  if ($stmt1) {
                    mysqli_stmt_bind_param($stmt1, "i", $targetUserId);
                    mysqli_stmt_execute($stmt1);
                    mysqli_stmt_close($stmt1);
                  }

                  $stmt2 = mysqli_prepare($con, "DELETE FROM class_session_booking WHERE user_id = ?");
                  if ($stmt2) {
                    mysqli_stmt_bind_param($stmt2, "i", $targetUserId);
                    mysqli_stmt_execute($stmt2);
                    mysqli_stmt_close($stmt2);
                  }

                  $stmt3 = mysqli_prepare($con, "DELETE FROM memberships WHERE user_id = ?");
                  if ($stmt3) {
                    mysqli_stmt_bind_param($stmt3, "i", $targetUserId);
                    mysqli_stmt_execute($stmt3);
                    mysqli_stmt_close($stmt3);
                  }

                  $stmt4 = mysqli_prepare($con, "DELETE FROM `user` WHERE user_id = ?");
                  if (!$stmt4) throw new Exception("Delete failed");
                  mysqli_stmt_bind_param($stmt4, "i", $targetUserId);
                  mysqli_stmt_execute($stmt4);
                  mysqli_stmt_close($stmt4);

                  mysqli_commit($con);
                  header("Location: admin-members.php?deleted=1");
                  exit();
                } catch (Throwable $e) {
                  mysqli_rollback($con);
                  $err = "Delete failed.";
                }
              } else {
                $err = "Invalid action.";
              }
            }
          }
        }
      }
    }
  }
}

$statsTotal = 0;
$statsActive = 0;
$statsMostPlan = "-";

$qTotal = mysqli_query($con, "SELECT COUNT(*) AS c FROM `user`");
if ($qTotal) {
  $row = mysqli_fetch_assoc($qTotal);
  $statsTotal = (int)($row["c"] ?? 0);
}

$sqlActive = "
  SELECT COUNT(*) AS c
  FROM `user` u
  JOIN memberships m ON m.membership_id = (
    SELECT m2.membership_id
    FROM memberships m2
    WHERE m2.user_id = u.user_id
    ORDER BY m2.starts_at DESC, m2.membership_id DESC
    LIMIT 1
  )
  WHERE LOWER(m.status) = 'active'
";
$qActive = mysqli_query($con, $sqlActive);
if ($qActive) {
  $row = mysqli_fetch_assoc($qActive);
  $statsActive = (int)($row["c"] ?? 0);
}

$sqlMost = "
  SELECT m.period, COUNT(*) AS c
  FROM `user` u
  JOIN memberships m ON m.membership_id = (
    SELECT m2.membership_id
    FROM memberships m2
    WHERE m2.user_id = u.user_id
    ORDER BY m2.starts_at DESC, m2.membership_id DESC
    LIMIT 1
  )
  GROUP BY m.period
  ORDER BY c DESC
  LIMIT 1
";
$qMost = mysqli_query($con, $sqlMost);
if ($qMost) {
  $row = mysqli_fetch_assoc($qMost);
  $statsMostPlan = planPretty((string)($row["period"] ?? ""));
}

$sqlTable = "
  SELECT
    u.user_id,
    CONCAT(u.first_name,' ',u.last_name) AS full_name,
    u.age,
    u.gender,
    u.email,
    m.period,
    m.plan_type,
    m.status
  FROM `user` u
  LEFT JOIN memberships m ON m.membership_id = (
    SELECT m2.membership_id
    FROM memberships m2
    WHERE m2.user_id = u.user_id
    ORDER BY m2.starts_at DESC, m2.membership_id DESC
    LIMIT 1
  )
  ORDER BY u.user_id ASC
";
$tableRes = mysqli_query($con, $sqlTable);

$member = null;
if ($viewUserId > 0) {
  $stmtV = mysqli_prepare($con, "
    SELECT
      u.user_id,
      CONCAT(u.first_name,' ',u.last_name) AS full_name,
      u.age,
      u.gender,
      u.email,
      m.period,
      m.plan_type,
      m.status,
      m.starts_at,
      m.ends_at
    FROM `user` u
    LEFT JOIN memberships m ON m.membership_id = (
      SELECT m2.membership_id
      FROM memberships m2
      WHERE m2.user_id = u.user_id
      ORDER BY m2.starts_at DESC, m2.membership_id DESC
      LIMIT 1
    )
    WHERE u.user_id = ?
    LIMIT 1
  ");
  if ($stmtV) {
    mysqli_stmt_bind_param($stmtV, "i", $viewUserId);
    mysqli_stmt_execute($stmtV);
    $r = mysqli_stmt_get_result($stmtV);
    $member = $r ? mysqli_fetch_assoc($r) : null;
    mysqli_stmt_close($stmtV);
  }

  if ($member) {
    $uid = (int)$member["user_id"];
    $member["gym_id"] = gymIdFromUserId($uid);

    $stmtC = mysqli_prepare($con, "
      SELECT GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ') AS classes_booked
      FROM class_booking cb
      JOIN `class` c ON c.class_id = cb.class_id
      WHERE cb.user_id = ?
    ");
    if ($stmtC) {
      mysqli_stmt_bind_param($stmtC, "i", $uid);
      mysqli_stmt_execute($stmtC);
      $rc = mysqli_stmt_get_result($stmtC);
      $crow = $rc ? mysqli_fetch_assoc($rc) : null;
      mysqli_stmt_close($stmtC);
      $member["classes_booked"] = $crow && !empty($crow["classes_booked"]) ? $crow["classes_booked"] : "-";
    } else {
      $member["classes_booked"] = "-";
    }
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
      <a class="main-website-btn" href="../index.php">
        Main Website <span class="arrow"><img src="ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" /></span>
      </a>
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
            <?php if ($tableRes && mysqli_num_rows($tableRes) > 0): ?>
              <?php while ($r = mysqli_fetch_assoc($tableRes)): ?>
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
              <?php endwhile; ?>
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
            <a class="btn btn-freeze" href="admin-member-status.php?action=freeze&user_id=<?= (int)$member["user_id"] ?>">Freeze</a>
            <a class="btn btn-cancel" href="admin-members.php">Cancel</a>
            <a class="btn btn-delete" href="admin-member-delete.php?user_id=<?= (int)$member["user_id"] ?>">Delete</a>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </main>

</body>
</html>
