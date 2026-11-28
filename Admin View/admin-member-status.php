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
function hasColumn(mysqli $con, string $table, string $column): bool {
  $dbRow = mysqli_fetch_assoc(mysqli_query($con, "SELECT DATABASE() AS db"));
  $db = $dbRow ? (string)$dbRow["db"] : "";
  if ($db === "") return false;

  $sql = "
    SELECT 1
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = ?
      AND TABLE_NAME = ?
      AND COLUMN_NAME = ?
    LIMIT 1
  ";
  $st = mysqli_prepare($con, $sql);
  if (!$st) return false;

  mysqli_stmt_bind_param($st, "sss", $db, $table, $column);
  mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  $ok = $res && mysqli_num_rows($res) > 0;
  mysqli_stmt_close($st);
  return $ok;
}


$userId = isset($_GET["user_id"]) ? (int)$_GET["user_id"] : 0;
$action = isset($_GET["action"]) ? strtolower(trim((string)$_GET["action"])) : "";
if ($userId <= 0 || !in_array($action, ["freeze", "cancel"], true)) {
  header("Location: admin-members.php");
  exit();
}

$err = "";
$member = null;
$latestMembershipId = 0;

$stmtV = mysqli_prepare($con, "
  SELECT u.user_id, CONCAT(u.first_name,' ',u.last_name) AS full_name, u.email,
         m.membership_id, m.status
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
  mysqli_stmt_bind_param($stmtV, "i", $userId);
  mysqli_stmt_execute($stmtV);
  $r = mysqli_stmt_get_result($stmtV);
  $member = $r ? mysqli_fetch_assoc($r) : null;
  mysqli_stmt_close($stmtV);
}

if (!$member) {
  header("Location: admin-members.php");
  exit();
}

$latestMembershipId = isset($member["membership_id"]) ? (int)$member["membership_id"] : 0;
if ($latestMembershipId <= 0) {
  $err = "No membership found for this member.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $token = isset($_POST["csrf_token"]) ? (string)$_POST["csrf_token"] : "";
  if (!hash_equals($csrf, $token)) {
    $err = "Invalid request.";
  } elseif ($latestMembershipId <= 0) {
    $err = "No membership found for this member.";
  } else {
    $wantsFreeze = ($action === "freeze");
    $statusToSet = $wantsFreeze ? "frozen" : "cancelled";

    $hasActiveUserId = hasColumn($con, "memberships", "active_user_id");
    $sql = $hasActiveUserId
      ? "UPDATE memberships SET status = ?, active_user_id = NULL WHERE membership_id = ?"
      : "UPDATE memberships SET status = ? WHERE membership_id = ?";

    $stmtUpd = mysqli_prepare($con, $sql);
    if (!$stmtUpd) {
      $err = "Database error: " . mysqli_error($con);
    } else {
      mysqli_stmt_bind_param($stmtUpd, "si", $statusToSet, $latestMembershipId);
      $okExec = mysqli_stmt_execute($stmtUpd);
      $dbErr = mysqli_stmt_error($stmtUpd);
      mysqli_stmt_close($stmtUpd);

      if (!$okExec) {
        if (!$wantsFreeze) {
          $alt = "canceled";
          $stmtAlt = mysqli_prepare($con, $sql);
          if ($stmtAlt) {
            mysqli_stmt_bind_param($stmtAlt, "si", $alt, $latestMembershipId);
            $okAlt = mysqli_stmt_execute($stmtAlt);
            $dbErr = mysqli_stmt_error($stmtAlt);
            mysqli_stmt_close($stmtAlt);

            if ($okAlt) {
              header("Location: admin-members.php?view=" . $userId . "&updated=1");
              exit();
            }
          }
        }
        $err = "Update failed. " . ($dbErr !== "" ? $dbErr : "");
      } else {
        header("Location: admin-members.php?view=" . $userId . "&updated=1");
        exit();
      }
    }
  }
}

$gid = gymIdFromUserId((int)$member["user_id"]);
$title = $action === "freeze" ? "Freeze Membership" : "Cancel Membership";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GlamFit - <?= h($title) ?></title>
  <link rel="preconnect" href="https:
  <link rel="preconnect" href="https:
  <link href="https:
  <link rel="stylesheet" href="admin_members.css"/>
</head>
<body class="admin-members-body">
  <main class="main" style="margin-left:100px;">
    <header class="topbar">
      <h1 class="page-title"><?= h($title) ?></h1>
      
    </header>

    <?php if ($err !== ""): ?>
      <div class="flash flash-error"><?= h($err) ?></div>
    <?php endif; ?>

    <section class="table-wrap">
      <div class="table-card" style="padding:18px;">
        <div style="display:flex;flex-direction:column;gap:10px;">
          <div><strong>Member:</strong> <?= h((string)$member["full_name"]) ?></div>
          <div><strong>Gym ID:</strong> <?= h($gid) ?></div>
          <div><strong>Email:</strong> <?= h((string)$member["email"]) ?></div>
          <div><strong>Current Status:</strong> <?= h((string)($member["status"] ?? "-")) ?></div>

          <div style="margin-top:10px;">
            Are you sure you want to <strong><?= h($action) ?></strong> the latest membership for this member?
          </div>

          <div class="modal-actions" style="justify-content:flex-start;">
            <form method="post" class="action-form">
              <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
              <button type="submit" class="btn <?= $action === "freeze" ? "btn-freeze" : "btn-cancel" ?>">
                Confirm <?= h(ucfirst($action)) ?>
              </button>
            </form>

            <a class="btn btn-back" href="admin-members.php?view=<?= (int)$member["user_id"] ?>">
              Back
            </a>
          </div>

        </div>
      </div>
    </section>
  </main>
</body>
</html>
