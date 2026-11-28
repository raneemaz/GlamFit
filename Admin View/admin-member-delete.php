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

$userId = isset($_GET["user_id"]) ? (int)$_GET["user_id"] : 0;
if ($userId <= 0) {
  header("Location: admin-members.php");
  exit();
}

$err = "";
$member = null;

$stmt = mysqli_prepare($con, "SELECT user_id, CONCAT(first_name,' ',last_name) AS full_name, email FROM `user` WHERE user_id = ? LIMIT 1");
if ($stmt) {
  mysqli_stmt_bind_param($stmt, "i", $userId);
  mysqli_stmt_execute($stmt);
  $r = mysqli_stmt_get_result($stmt);
  $member = $r ? mysqli_fetch_assoc($r) : null;
  mysqli_stmt_close($stmt);
}

if (!$member) {
  header("Location: admin-members.php");
  exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $token = isset($_POST["csrf_token"]) ? (string)$_POST["csrf_token"] : "";
  if (!hash_equals($csrf, $token)) {
    $err = "Invalid request.";
  } else {
    mysqli_begin_transaction($con);
    try {
      $q1 = mysqli_prepare($con, "DELETE FROM class_booking WHERE user_id = ?");
      if ($q1) { mysqli_stmt_bind_param($q1, "i", $userId); mysqli_stmt_execute($q1); mysqli_stmt_close($q1); }

      $q2 = mysqli_prepare($con, "DELETE FROM class_session_booking WHERE user_id = ?");
      if ($q2) { mysqli_stmt_bind_param($q2, "i", $userId); mysqli_stmt_execute($q2); mysqli_stmt_close($q2); }

      $q3 = mysqli_prepare($con, "DELETE FROM memberships WHERE user_id = ?");
      if ($q3) { mysqli_stmt_bind_param($q3, "i", $userId); mysqli_stmt_execute($q3); mysqli_stmt_close($q3); }

      $q4 = mysqli_prepare($con, "DELETE FROM `user` WHERE user_id = ? LIMIT 1");
      if (!$q4) throw new Exception("Delete failed");
      mysqli_stmt_bind_param($q4, "i", $userId);
      if (!mysqli_stmt_execute($q4)) throw new Exception(mysqli_stmt_error($q4));
      mysqli_stmt_close($q4);

      mysqli_commit($con);
      header("Location: admin-members.php?deleted=1");
      exit();
    } catch (Throwable $e) {
      mysqli_rollback($con);
      $err = "Delete failed. " . $e->getMessage();
    }
  }
}

$gid = gymIdFromUserId((int)$member["user_id"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GlamFit - Delete Member</title>
  <link rel="preconnect" href="https:
  <link rel="preconnect" href="https:
  <link href="https:
  <link rel="stylesheet" href="admin_members.css"/>
</head>
<body class="admin-members-body">
  <main class="main" style="margin-left:100px;">
    <header class="topbar">
      <h1 class="page-title">Delete Member</h1>
      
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

          <div style="margin-top:10px;">
            This will permanently delete the member and related bookings/memberships. Continue?
          </div>

          <div class="modal-actions" style="justify-content:flex-start;">
            <form method="post" class="action-form" onsubmit="return confirm('Delete this member permanently?');">
              <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
              <button type="submit" class="btn btn-delete">Confirm Delete</button>
            </form>

            <a class="btn btn-back" href="admin-members.php?view=<?= (int)$member["user_id"] ?>" style="text-decoration:none;">
              Back
            </a>
          </div>
        </div>
      </div>
    </section>
  </main>
</body>
</html>
