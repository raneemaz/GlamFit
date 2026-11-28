<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

require_once 'auth_helpers.php';
require 'glamfit_connection.php';

$is_class_booking_success = false;
$class_id_success = 0;

$membership_inserted = false;
$membership_blocked  = false;
$membership_error    = '';

function has_column(mysqli $con, string $table, string $col): bool {
  $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
  $col   = preg_replace('/[^a-zA-Z0-9_]/', '', $col);
  $q = "SHOW COLUMNS FROM `$table` LIKE '$col'";
  $r = mysqli_query($con, $q);
  return ($r && mysqli_num_rows($r) > 0);
}

if (
  is_logged_in()
  && ($_SESSION['purchase_type'] ?? '') === 'membership'
  && isset($_SESSION['plan_type'], $_SESSION['plan_price'])
) {
  $user_id   = (int)$_SESSION['user_id'];
  $plan_type = trim((string)$_SESSION['plan_type']);
  $price     = (float)$_SESSION['plan_price'];
  $period    = (stripos($plan_type, 'Yearly') !== false) ? 'yearly' : 'monthly';

  $now = (new DateTime('now'))->format('Y-m-d H:i:s');

  $chk = mysqli_prepare($con, "SELECT membership_id, ends_at FROM memberships WHERE user_id=? AND status='active' LIMIT 1");
  mysqli_stmt_bind_param($chk, "i", $user_id);
  mysqli_stmt_execute($chk);
  $r = mysqli_stmt_get_result($chk);
  $active = $r ? mysqli_fetch_assoc($r) : null;
  mysqli_stmt_close($chk);

  if ($active) {
    $ends_at = $active['ends_at'] ?? null;
    if ($ends_at === null || $ends_at > $now) {
      $membership_blocked = true;
      $membership_error = "You already have an active membership.";
    }
  }

  if (!$membership_blocked) {
    $starts = new DateTime('now');
    $ends   = new DateTime('now');
    $ends->modify($period === 'yearly' ? '+1 year' : '+1 month');

    $starts_at = $starts->format('Y-m-d H:i:s');
    $ends_at   = $ends->format('Y-m-d H:i:s');

    $ins = mysqli_prepare($con, "
      INSERT INTO memberships (user_id, plan_type, price, period, starts_at, ends_at, status)
      VALUES (?, ?, ?, ?, ?, ?, 'active')
    ");
    mysqli_stmt_bind_param($ins, "isdsss", $user_id, $plan_type, $price, $period, $starts_at, $ends_at);
    $ok = mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);

    if ($ok) {
      $_SESSION['has_membership'] = 1;
      $membership_inserted = true;
    } else {
      $membership_error = "Membership could not be saved.";
    }
  }

  unset($_SESSION['purchase_type'], $_SESSION['plan_type'], $_SESSION['plan_price'], $_SESSION['payment_back']);
}

if (
  is_logged_in()
  && ($_SESSION['purchase_type'] ?? '') === 'class_booking'
) {
  $user_id    = (int)$_SESSION['user_id'];
  $class_id   = (int)($_SESSION['pending_class_id'] ?? 0);
  $session_id = null;

  if (isset($_SESSION['pending_session_id']) && $_SESSION['pending_session_id'] !== '' && $_SESSION['pending_session_id'] !== null) {
    $session_id = (int)$_SESSION['pending_session_id'];
  }

  if ($class_id > 0) {

    mysqli_begin_transaction($con);

    try {
      $exists = false;

      if ($session_id === null) {
        $chk = mysqli_prepare($con, "
          SELECT booking_id
          FROM bookings
          WHERE user_id=? AND class_id=? AND session_id IS NULL AND status='paid'
          LIMIT 1
        ");
        mysqli_stmt_bind_param($chk, "ii", $user_id, $class_id);
      } else {
        $chk = mysqli_prepare($con, "
          SELECT booking_id
          FROM bookings
          WHERE user_id=? AND class_id=? AND session_id=? AND status='paid'
          LIMIT 1
        ");
        mysqli_stmt_bind_param($chk, "iii", $user_id, $class_id, $session_id);
      }

      mysqli_stmt_execute($chk);
      $r = mysqli_stmt_get_result($chk);
      $exists = ($r && mysqli_fetch_assoc($r)) ? true : false;
      mysqli_stmt_close($chk);

      if (!$exists) {

        if ($session_id !== null) {
          $upd = mysqli_prepare($con, "
            UPDATE class_session
            SET booked_count = booked_count + 1
            WHERE session_id = ?
              AND is_active = 1
              AND booked_count < capacity
          ");
          mysqli_stmt_bind_param($upd, "i", $session_id);
          mysqli_stmt_execute($upd);
          $affected = mysqli_stmt_affected_rows($upd);
          mysqli_stmt_close($upd);

          if ($affected !== 1) {
            throw new Exception("FULL");
          }

          $ins1 = mysqli_prepare($con, "INSERT IGNORE INTO class_session_booking (session_id, user_id) VALUES (?, ?)");
          mysqli_stmt_bind_param($ins1, "ii", $session_id, $user_id);
          mysqli_stmt_execute($ins1);
          mysqli_stmt_close($ins1);

        } else {

          $can_update_class_counts = has_column($con, 'class', 'capacity') && has_column($con, 'class', 'booked_count');

          if ($can_update_class_counts) {
            $upd = mysqli_prepare($con, "
              UPDATE class
              SET booked_count = booked_count + 1
              WHERE class_id = ?
                AND is_active = 1
                AND booked_count < capacity
            ");
            mysqli_stmt_bind_param($upd, "i", $class_id);
            mysqli_stmt_execute($upd);
            $affected = mysqli_stmt_affected_rows($upd);
            mysqli_stmt_close($upd);

            if ($affected !== 1) {
              throw new Exception("FULL");
            }
          }

          $ins1 = mysqli_prepare($con, "INSERT IGNORE INTO class_booking (class_id, user_id) VALUES (?, ?)");
          mysqli_stmt_bind_param($ins1, "ii", $class_id, $user_id);
          mysqli_stmt_execute($ins1);
          mysqli_stmt_close($ins1);
        }

        if ($session_id === null) {
          $insB = mysqli_prepare($con, "INSERT INTO bookings (user_id, class_id, session_id, status) VALUES (?, ?, NULL, 'paid')");
          mysqli_stmt_bind_param($insB, "ii", $user_id, $class_id);
        } else {
          $insB = mysqli_prepare($con, "INSERT INTO bookings (user_id, class_id, session_id, status) VALUES (?, ?, ?, 'paid')");
          mysqli_stmt_bind_param($insB, "iii", $user_id, $class_id, $session_id);
        }

        mysqli_stmt_execute($insB);
        mysqli_stmt_close($insB);
      }

      mysqli_commit($con);

      $is_class_booking_success = true;
      $class_id_success = $class_id;

      unset($_SESSION['purchase_type'], $_SESSION['pending_class_id'], $_SESSION['pending_session_id']);
      unset($_SESSION['plan_type'], $_SESSION['plan_price'], $_SESSION['last_payment_method'], $_SESSION['payment_back']);

    } catch (Throwable $e) {
      mysqli_rollback($con);

      $cid = $class_id;
      unset($_SESSION['purchase_type'], $_SESSION['pending_class_id'], $_SESSION['pending_session_id']);
      unset($_SESSION['plan_type'], $_SESSION['plan_price'], $_SESSION['last_payment_method'], $_SESSION['payment_back']);

      header("Location: class_details.php?id=".$cid."&err=full");
      exit;
    }
  }
}

mysqli_close($con);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Successful</title>
  <link rel="stylesheet" href="success.css">
</head>
<body>

  <h1 class="logo">
    <img src="Icons/Logo-dbg.png" alt="GlamFit Logo">
  </h1>

  <div class="success-container">
    <h1>Payment Successful!</h1>
    <p>Thank you for your payment.</p>
    <p>Your transaction has been completed successfully.</p>

    <?php if ($membership_blocked): ?>
      <p style="color:#ff6b6b; margin-top:10px; text-align:center;"><?php echo htmlspecialchars($membership_error); ?></p>
      <a href="monthlyMembership.php">
        <button class="membership" style="margin-top:12px;">View Membership</button>
      </a>
      <a href="index.php">
        <button class="homepage" style="margin-top:10px;">Back to Home Page</button>
      </a>

    <?php elseif ($is_class_booking_success): ?>

      <p class="options" style="margin-top:14px;">Want unlimited access and better value?</p>

      <div class="btns">
        <a href="monthlyMembership.php">
          <button class="membership" style="margin-top:10px;">View Membership</button>
        </a>

        <a href="class_details.php?id=<?php echo (int)$class_id_success; ?>">
          <button class="homepage" style="margin-top:10px;">Back to Class</button>
        </a>
      </div>

    <?php else: ?>

      <a href="index.php">
        <button class="homepage">Back to Home Page</button>
      </a>

    <?php endif; ?>

  </div>

  <script src="glamfit.js"></script>
</body>
</html>