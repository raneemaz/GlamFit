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

// freeze: active -> frozen, unfreeze: frozen -> active, cancel: active/frozen -> cancelled
$transitions = [
  'freeze'   => ['from' => ['active'], 'to' => 'frozen'],
  'unfreeze' => ['from' => ['frozen'], 'to' => 'active'],
  'cancel'   => ['from' => ['active', 'frozen'], 'to' => 'cancelled'],
];

$userId = get_int('user_id');
$action = strtolower(trim((string)($_GET['action'] ?? '')));
if ($userId <= 0 || !isset($transitions[$action])) {
  redirect_local('admin-members.php');
}

$member = db_one(
  "SELECT u.user_id, CONCAT(u.first_name, ' ', u.last_name) AS full_name, u.email, m.membership_id, m.status
     FROM `user` u
     LEFT JOIN memberships m ON m.membership_id = (
       SELECT m2.membership_id FROM memberships m2 WHERE m2.user_id = u.user_id
        ORDER BY m2.starts_at DESC, m2.membership_id DESC LIMIT 1)
    WHERE u.user_id = ? LIMIT 1",
  [$userId]
);
if (!$member) {
  redirect_local('admin-members.php');
}

$err = "";
$latestMembershipId = (int)($member['membership_id'] ?? 0);
$rule = $transitions[$action];
if ($latestMembershipId <= 0) {
  $err = "No membership found for this member.";
} elseif (!in_array($member['status'], $rule['from'], true)) {
  $err = "This membership is " . $member['status'] . ", so it can't be changed with '" . $action . "'.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $err === "") {
  csrf_verify();
  $setCancelled = $rule['to'] === 'active' ? ', cancelled_at = NULL' : ', cancelled_at = NOW()';
  db_run(
    "UPDATE memberships SET status = ? $setCancelled WHERE membership_id = ? AND status IN ('" . implode("','", $rule['from']) . "')",
    [$rule['to'], $latestMembershipId]
  );
  redirect_local("admin-members.php?view=" . $userId . "&updated=1");
}

$csrf = csrf_token();
$gid = gymIdFromUserId((int)$member["user_id"]);
$titles = ['freeze' => 'Freeze Membership', 'unfreeze' => 'Unfreeze Membership', 'cancel' => 'Cancel Membership'];
$title = $titles[$action];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GlamFit - <?= h($title) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="admin_members.css"/>
  <link rel="stylesheet" href="<?= asset('../theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('../staff-responsive.css') ?>">
  <script src="<?= asset('../staff.js') ?>" defer></script>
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
