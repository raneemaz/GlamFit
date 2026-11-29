<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$userId = get_int('user_id');
$action = strtolower(trim(input_text($_GET, 'action')));
if ($userId <= 0 || !isset(GF_MEMBERSHIP_TRANSITIONS[$action])) {
  redirect_local('admin-members.php');
}

$member = member_detail($userId);
if (!$member) {
  redirect_local('admin-members.php');
}

$err = (string)membership_change_problem($member, $action);

if ($_SERVER["REQUEST_METHOD"] === "POST" && $err === "") {
  csrf_verify();
  try {
    change_membership_status($userId, $action);
    redirect_local("admin-members.php?view=" . $userId . "&updated=1");
  } catch (AppError $e) {
    $err = $e->getMessage();
  }
}

$csrf = csrf_token();
$gid = gymIdFromUserId((int)$member["user_id"]);
$titles = ['freeze' => 'Freeze Membership', 'unfreeze' => 'Unfreeze Membership', 'cancel' => 'Cancel Membership'];
$title = $titles[$action];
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
  <title>GlamFit - <?= h($title) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= asset('../assets/css/staff/admin-members.css') ?>"/>
  <link rel="stylesheet" href="<?= asset('../assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('../assets/css/ui.css') ?>">
  <script src="<?= asset('../assets/js/ui.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= asset('../assets/css/staff/staff-responsive.css') ?>">
  <script src="<?= asset('../assets/js/staff.js') ?>" defer></script>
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
