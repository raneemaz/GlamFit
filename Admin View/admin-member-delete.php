<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

function h($v): string {
  return e($v);
}
function gymIdFromUserId(int $userId): string {
  return "GF-A" . str_pad((string)$userId, 4, "0", STR_PAD_LEFT);
}

$userId = get_int('user_id');
if ($userId <= 0) {
  redirect_local('admin-members.php');
}

$member = db_one("SELECT user_id, CONCAT(first_name, ' ', last_name) AS full_name, email FROM `user` WHERE user_id = ? LIMIT 1", [$userId]);
if (!$member) {
  redirect_local('admin-members.php');
}

$err = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_verify();
  // Bookings, memberships and login tokens are removed by ON DELETE CASCADE;
  // payment rows are kept (user_id becomes NULL) so revenue history stays correct,
  // but the name and phone typed on the payment form are erased first.
  $pdo = db();
  $pdo->beginTransaction();
  db_run('UPDATE payments SET payer_name = NULL, payer_phone = NULL WHERE user_id = ?', [$userId]);
  db_run('DELETE FROM `user` WHERE user_id = ? LIMIT 1', [$userId]);
  $pdo->commit();
  redirect_local('admin-members.php?deleted=1');
}

$csrf = csrf_token();
$gid = gymIdFromUserId((int)$member["user_id"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GlamFit - Delete Member</title>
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
