<?php
/**
 * Upgrades an existing GlamFit database in place. Safe to run more than once:
 * every step is recorded in `schema_migrations` and skipped next time.
 *
 * Run from the project folder:
 *   C:\xampp\php\php.exe database\migrate.php
 *
 * Fresh install: import database/glamfit.sql first, then run this script.
 */
if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit('Run this script from the command line.');
}

require_once __DIR__ . '/../includes/core/db.php';
require_once __DIR__ . '/../includes/services/payouts.php';
date_default_timezone_set('Asia/Beirut');

$pdo = db();

function column_exists(PDO $pdo, string $table, string $column): bool {
  $st = $pdo->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
  $st->execute([$table, $column]);
  return (bool)$st->fetchColumn();
}

function index_exists(PDO $pdo, string $table, string $index): bool {
  $st = $pdo->prepare('SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
  $st->execute([$table, $index]);
  return (bool)$st->fetchColumn();
}

function constraint_exists(PDO $pdo, string $table, string $name): bool {
  $st = $pdo->prepare('SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?');
  $st->execute([$table, $name]);
  return (bool)$st->fetchColumn();
}

/** "monday, Wednesday" -> ['Monday', 'Wednesday'] (valid weekdays only, in week order). */
function parse_days(?string $raw): array {
  $week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
  $found = [];
  foreach (preg_split('/[,;\/]+/', (string)$raw) as $part) {
    $d = ucfirst(strtolower(trim($part)));
    if (in_array($d, $week, true)) $found[$d] = true;
  }
  return array_values(array_filter($week, fn($d) => isset($found[$d])));
}

$migrations = [

  '001_remember_tokens' => function (PDO $pdo) {
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS remember_tokens (
        token_id   INT AUTO_INCREMENT PRIMARY KEY,
        user_id    INT NOT NULL,
        selector   CHAR(24) NOT NULL,
        token_hash CHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_selector (selector),
        KEY idx_user (user_id),
        CONSTRAINT fk_remember_user FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE CASCADE
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
  },

  '002_hash_staff_passwords' => function (PDO $pdo) {
    // Admin/instructor passwords stored as plain text get hashed in place.
    foreach (['admin' => 'admin_id', 'instructor' => 'instructor_id'] as $table => $pk) {
      $rows = $pdo->query("SELECT $pk AS id, password FROM `$table`")->fetchAll();
      $upd = $pdo->prepare("UPDATE `$table` SET password = ? WHERE $pk = ?");
      foreach ($rows as $r) {
        $info = password_get_info((string)$r['password']);
        if (empty($info['algo'])) {
          $upd->execute([password_hash((string)$r['password'], PASSWORD_DEFAULT), $r['id']]);
          echo "   hashed plain-text password for $table #{$r['id']}\n";
        }
      }
    }
  },

  '003_membership_status' => function (PDO $pdo) {
    $pdo->exec("UPDATE memberships SET status = 'cancelled' WHERE status NOT IN ('active','expired','cancelled')");
    $pdo->exec("ALTER TABLE memberships MODIFY status ENUM('active','frozen','expired','cancelled') NOT NULL DEFAULT 'active'");
    if (!column_exists($pdo, 'memberships', 'cancelled_at')) {
      $pdo->exec("ALTER TABLE memberships ADD COLUMN cancelled_at DATETIME NULL AFTER status");
    }
    $pdo->exec("UPDATE memberships SET status = 'expired' WHERE status = 'active' AND ends_at IS NOT NULL AND ends_at < NOW()");
    if (!index_exists($pdo, 'memberships', 'idx_memberships_user_status')) {
      $pdo->exec("ALTER TABLE memberships ADD INDEX idx_memberships_user_status (user_id, status, ends_at)");
    }
  },

  '004_sessions_from_class_days' => function (PDO $pdo) {
    // Every class gets one weekly session per selected day, so members can pick a day/time.
    $classes = $pdo->query("SELECT class_id, day, time, duration, capacity FROM class")->fetchAll();
    $has = $pdo->prepare("SELECT COUNT(*) FROM class_session WHERE class_id = ? AND day = ?");
    $ins = $pdo->prepare("INSERT INTO class_session (class_id, day, time, duration, capacity, booked_count, is_active) VALUES (?, ?, ?, ?, ?, 0, 1)");
    foreach ($classes as $c) {
      foreach (parse_days($c['day']) as $d) {
        $has->execute([$c['class_id'], $d]);
        if ((int)$has->fetchColumn() === 0) {
          $ins->execute([
            $c['class_id'], $d,
            substr((string)($c['time'] ?: '09:00'), 0, 5),
            (string)($c['duration'] ?: '60 minutes'),
            max(1, (int)$c['capacity']),
          ]);
        }
      }
    }
    if (!index_exists($pdo, 'class_session', 'idx_session_class_active')) {
      $pdo->exec("ALTER TABLE class_session ADD INDEX idx_session_class_active (class_id, is_active)");
    }
  },

  '005_unify_bookings' => function (PDO $pdo) {
    // `bookings` becomes the single source of truth for enrollments.
    $pdo->exec("ALTER TABLE bookings MODIFY status ENUM('pending','paid','enrolled','cancelled') NOT NULL DEFAULT 'pending'");
    $pdo->exec("UPDATE bookings SET status = 'enrolled' WHERE status = 'paid'");
    $pdo->exec("ALTER TABLE bookings MODIFY status ENUM('pending','enrolled','cancelled') NOT NULL DEFAULT 'pending'");
    if (!column_exists($pdo, 'bookings', 'cancelled_at')) {
      $pdo->exec("ALTER TABLE bookings ADD COLUMN cancelled_at DATETIME NULL AFTER created_at");
    }
    // Copy rows that only exist in the two older booking tables.
    $pdo->exec("
      INSERT INTO bookings (user_id, class_id, session_id, status, created_at)
      SELECT csb.user_id, cs.class_id, csb.session_id, 'enrolled', csb.created_at
        FROM class_session_booking csb
        JOIN class_session cs ON cs.session_id = csb.session_id
       WHERE NOT EXISTS (SELECT 1 FROM bookings b
                          WHERE b.user_id = csb.user_id AND b.session_id = csb.session_id AND b.status = 'enrolled')
    ");
    $pdo->exec("
      INSERT INTO bookings (user_id, class_id, session_id, status, created_at)
      SELECT cb.user_id, cb.class_id, NULL, 'enrolled', cb.created_at
        FROM class_booking cb
       WHERE NOT EXISTS (SELECT 1 FROM bookings b
                          WHERE b.user_id = cb.user_id AND b.class_id = cb.class_id AND b.status = 'enrolled')
    ");
    if (!index_exists($pdo, 'bookings', 'idx_bookings_session_status')) {
      $pdo->exec("ALTER TABLE bookings ADD INDEX idx_bookings_session_status (session_id, status)");
    }
    if (!index_exists($pdo, 'bookings', 'idx_bookings_user_status')) {
      $pdo->exec("ALTER TABLE bookings ADD INDEX idx_bookings_user_status (user_id, status)");
    }
    if (!index_exists($pdo, 'bookings', 'idx_bookings_created')) {
      $pdo->exec("ALTER TABLE bookings ADD INDEX idx_bookings_created (created_at)");
    }
  },

  '006_payments' => function (PDO $pdo) {
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS payments (
        payment_id    INT AUTO_INCREMENT PRIMARY KEY,
        user_id       INT NULL,
        purpose       ENUM('class','membership') NOT NULL,
        booking_id    INT NULL,
        membership_id INT NULL,
        amount        DECIMAL(10,2) NOT NULL,
        method        ENUM('whish','omt','bob','legacy') NOT NULL,
        payer_name    VARCHAR(120) NULL,
        payer_phone   VARCHAR(20) NULL,
        reference     VARCHAR(40) NOT NULL,
        status        ENUM('paid','refunded') NOT NULL DEFAULT 'paid',
        created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_reference (reference),
        KEY idx_payments_user (user_id, created_at),
        KEY idx_payments_created (created_at),
        CONSTRAINT fk_payments_user FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE SET NULL, -- keep revenue history if a member is deleted
        CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE SET NULL,
        CONSTRAINT fk_payments_membership FOREIGN KEY (membership_id) REFERENCES memberships(membership_id) ON DELETE SET NULL,
        CONSTRAINT chk_payments_amount CHECK (amount >= 0)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    // Backfill a payment row for history created before payments were recorded.
    $pdo->exec("
      INSERT INTO payments (user_id, purpose, membership_id, amount, method, reference, created_at)
      SELECT m.user_id, 'membership', m.membership_id, m.price, 'legacy', CONCAT('LEGACY-M', m.membership_id), m.starts_at
        FROM memberships m
       WHERE NOT EXISTS (SELECT 1 FROM payments p WHERE p.membership_id = m.membership_id)
    ");
    $pdo->exec("
      INSERT INTO payments (user_id, purpose, booking_id, amount, method, reference, created_at)
      SELECT b.user_id, 'class', b.booking_id, c.price, 'legacy', CONCAT('LEGACY-B', b.booking_id), b.created_at
        FROM bookings b JOIN class c ON c.class_id = b.class_id
       WHERE NOT EXISTS (SELECT 1 FROM payments p WHERE p.booking_id = b.booking_id)
    ");
  },

  '007_expenses' => function (PDO $pdo) {
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS expenses (
        expense_id   INT AUTO_INCREMENT PRIMARY KEY,
        title        VARCHAR(120) NOT NULL,
        category     VARCHAR(60) NOT NULL,
        amount       DECIMAL(10,2) NOT NULL,
        expense_date DATE NOT NULL,
        notes        TEXT NULL,
        created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_expenses_date (expense_date),
        CONSTRAINT chk_expenses_amount CHECK (amount >= 0)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
  },

  '008_constraints' => function (PDO $pdo) {
    $pdo->exec("UPDATE class SET capacity = 1 WHERE capacity < 1");
    $pdo->exec("UPDATE class_session SET capacity = 1 WHERE capacity < 1");
    if (!constraint_exists($pdo, 'class', 'chk_class_capacity')) {
      $pdo->exec("ALTER TABLE class ADD CONSTRAINT chk_class_capacity CHECK (capacity > 0)");
    }
    if (!constraint_exists($pdo, 'class_session', 'chk_session_capacity')) {
      $pdo->exec("ALTER TABLE class_session ADD CONSTRAINT chk_session_capacity CHECK (capacity > 0)");
    }
    if (!index_exists($pdo, 'class', 'idx_class_active_instructor')) {
      $pdo->exec("ALTER TABLE class ADD INDEX idx_class_active_instructor (is_active, instructor_id)");
    }
  },

  '009_login_attempts' => function (PDO $pdo) {
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS login_attempts (
        attempt_id   INT AUTO_INCREMENT PRIMARY KEY,
        scope        VARCHAR(20) NOT NULL,
        email        VARCHAR(255) NOT NULL,
        ip           VARCHAR(45) NOT NULL,
        attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_attempts_email (email, attempted_at),
        KEY idx_attempts_ip (ip, attempted_at)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
  },

  '010_membership_included_classes' => function (PDO $pdo) {
    // Silver/Gold members book classes for free; those bookings are recorded as $0 'membership' payments.
    $pdo->exec("ALTER TABLE payments MODIFY method ENUM('whish','omt','bob','membership','legacy') NOT NULL");
  },

  '011_instructor_payouts' => function (PDO $pdo) {
    // What the instructor earns per class booking, fixed at booking time:
    // a share of paid bookings, or a flat fee for bookings included in a membership.
    if (!column_exists($pdo, 'payments', 'instructor_payout')) {
      $pdo->exec("ALTER TABLE payments ADD COLUMN instructor_payout DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER amount");
    }
    $upd = $pdo->prepare("UPDATE payments SET instructor_payout = ? WHERE payment_id = ?");
    foreach ($pdo->query("SELECT payment_id, method, amount FROM payments WHERE purpose = 'class'")->fetchAll() as $p) {
      $upd->execute([instructor_payout_for((string)$p['method'], (float)$p['amount']), $p['payment_id']]);
    }
  },

  '012_password_resets' => function (PDO $pdo) {
    // One-time, expiring links for members who forgot their password (only a hash is stored).
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS password_resets (
        reset_id   INT AUTO_INCREMENT PRIMARY KEY,
        user_id    INT NOT NULL,
        token_hash CHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        used_at    DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_reset_token (token_hash),
        KEY idx_reset_user (user_id),
        CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE CASCADE
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
  },
];

$pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
  id VARCHAR(80) PRIMARY KEY,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$done = $pdo->query("SELECT id FROM schema_migrations")->fetchAll(PDO::FETCH_COLUMN);
$mark = $pdo->prepare("INSERT INTO schema_migrations (id) VALUES (?)");

foreach ($migrations as $id => $fn) {
  if (in_array($id, $done, true)) {
    echo "skip  $id\n";
    continue;
  }
  echo "run   $id\n";
  $fn($pdo);
  $mark->execute([$id]);
}
echo "Database is up to date.\n";
