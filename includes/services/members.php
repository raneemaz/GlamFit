<?php
/**
 * Members: a member's own history (My Classes), receipts, and the admin member management.
 */

/* ------------------------------------------------------------------ */
/* A member's own data                                                 */
/* ------------------------------------------------------------------ */

function member_enrollments(int $userId): array {
  return db_all(
    "SELECT b.booking_id, b.created_at, c.class_id, c.name, c.category,
            CONCAT_WS(' ', i.first_name, i.last_name) AS instructor_name,
            s.day, s.time, s.duration
       FROM bookings b
       JOIN class c ON c.class_id = b.class_id
       LEFT JOIN instructor i ON i.instructor_id = c.instructor_id
       LEFT JOIN class_session s ON s.session_id = b.session_id
      WHERE b.user_id = ? AND b.status = 'enrolled'
      ORDER BY FIELD(s.day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), s.time, c.name",
    [$userId]
  );
}

/** Current membership, or the most recent one if none is current. */
function member_latest_membership(int $userId): ?array {
  return current_membership($userId)
    ?? db_one('SELECT * FROM memberships WHERE user_id = ? ORDER BY starts_at DESC LIMIT 1', [$userId]);
}

function member_payments(int $userId): array {
  return db_all(
    "SELECT p.created_at, p.purpose, p.amount, p.method, p.reference, p.status,
            COALESCE(c.name, m.plan_type) AS item, s.day, s.time
       FROM payments p
       LEFT JOIN bookings b ON b.booking_id = p.booking_id
       LEFT JOIN class c ON c.class_id = b.class_id
       LEFT JOIN class_session s ON s.session_id = b.session_id
       LEFT JOIN memberships m ON m.membership_id = p.membership_id
      WHERE p.user_id = ?
      ORDER BY p.created_at DESC",
    [$userId]
  );
}

/** One timeline built from the real records (enrolled / unenrolled / paid / membership events). */
function member_activity(int $userId, int $limit = 100): array {
  return db_all(
    "SELECT * FROM (
        SELECT 'enrolled' AS kind, b.created_at AS at, c.name AS item, s.day, s.time, NULL AS amount, NULL AS method
          FROM bookings b JOIN class c ON c.class_id = b.class_id
          LEFT JOIN class_session s ON s.session_id = b.session_id
         WHERE b.user_id = ? AND b.status IN ('enrolled','cancelled')
        UNION ALL
        SELECT 'unenrolled', b.cancelled_at, c.name, s.day, s.time, NULL, NULL
          FROM bookings b JOIN class c ON c.class_id = b.class_id
          LEFT JOIN class_session s ON s.session_id = b.session_id
         WHERE b.user_id = ? AND b.status = 'cancelled' AND b.cancelled_at IS NOT NULL
        UNION ALL
        SELECT 'payment', p.created_at, COALESCE(c.name, m.plan_type), s.day, s.time, p.amount, p.method
          FROM payments p
          LEFT JOIN bookings b ON b.booking_id = p.booking_id
          LEFT JOIN class c ON c.class_id = b.class_id
          LEFT JOIN class_session s ON s.session_id = b.session_id
          LEFT JOIN memberships m ON m.membership_id = p.membership_id
         WHERE p.user_id = ?
        UNION ALL
        SELECT 'membership_started', m.starts_at, m.plan_type, NULL, NULL, NULL, NULL
          FROM memberships m WHERE m.user_id = ?
        UNION ALL
        SELECT CONCAT('membership_', m.status), m.cancelled_at, m.plan_type, NULL, NULL, NULL, NULL
          FROM memberships m WHERE m.user_id = ? AND m.cancelled_at IS NOT NULL
      ) t
      WHERE at IS NOT NULL
      ORDER BY at DESC
      LIMIT " . max(1, $limit),
    [$userId, $userId, $userId, $userId, $userId]
  );
}

/** Everything the My Classes page (and GET api/me/activity.php) shows. */
function member_overview(int $userId): array {
  return [
    'enrollments' => member_enrollments($userId),
    'membership'  => member_latest_membership($userId),
    'payments'    => member_payments($userId),
    'activity'    => member_activity($userId),
  ];
}

/** A payment receipt that belongs to the member, or null. */
function member_receipt(int $userId, string $reference): ?array {
  if (!preg_match('/^GF-[A-F0-9]{10}$/', $reference)) {
    return null;
  }
  return db_one(
    "SELECT p.reference, p.purpose, p.amount, p.method, p.created_at, p.booking_id,
            c.class_id, c.name AS class_name, s.day, s.time, m.plan_type, m.ends_at
       FROM payments p
       LEFT JOIN bookings b ON b.booking_id = p.booking_id
       LEFT JOIN class c ON c.class_id = b.class_id
       LEFT JOIN class_session s ON s.session_id = b.session_id
       LEFT JOIN memberships m ON m.membership_id = p.membership_id
      WHERE p.reference = ? AND p.user_id = ?",
    [$reference, $userId]
  );
}

/* ------------------------------------------------------------------ */
/* Admin: member management                                            */
/* ------------------------------------------------------------------ */

/** SQL join to each member's most recent membership (alias m). */
const GF_LATEST_MEMBERSHIP_JOIN = "LEFT JOIN memberships m ON m.membership_id = (
    SELECT m2.membership_id FROM memberships m2
     WHERE m2.user_id = u.user_id
     ORDER BY m2.starts_at DESC, m2.membership_id DESC LIMIT 1)";

/** Marks finished memberships as expired so every count is truthful. */
function expire_memberships(): void {
  db_run("UPDATE memberships SET status = 'expired' WHERE status = 'active' AND ends_at IS NOT NULL AND ends_at < NOW()");
}

/** Totals for the Members page: total, active, most chosen period. */
function member_stats(): array {
  expire_memberships();
  $join = GF_LATEST_MEMBERSHIP_JOIN;
  return [
    'total'      => (int)db_value('SELECT COUNT(*) FROM `user`', [], 0),
    'active'     => (int)db_value("SELECT COUNT(*) FROM `user` u $join WHERE m.status = 'active'", [], 0),
    'top_period' => (string)db_value(
      "SELECT m.period FROM `user` u $join WHERE m.membership_id IS NOT NULL GROUP BY m.period ORDER BY COUNT(*) DESC LIMIT 1",
      [], ''
    ),
  ];
}

function member_list(): array {
  $join = GF_LATEST_MEMBERSHIP_JOIN;
  return db_all(
    "SELECT u.user_id, CONCAT(u.first_name, ' ', u.last_name) AS full_name, u.age, u.gender, u.email,
            m.membership_id, m.period, m.plan_type, m.status
       FROM `user` u $join
      ORDER BY u.user_id ASC"
  );
}

/** One member with their latest membership and enrolled classes, or null. */
function member_detail(int $userId): ?array {
  $join = GF_LATEST_MEMBERSHIP_JOIN;
  $member = db_one(
    "SELECT u.user_id, CONCAT(u.first_name, ' ', u.last_name) AS full_name, u.age, u.gender, u.email,
            m.membership_id, m.period, m.plan_type, m.status, m.starts_at, m.ends_at
       FROM `user` u $join
      WHERE u.user_id = ? LIMIT 1",
    [$userId]
  );
  if (!$member) {
    return null;
  }
  $member['classes_booked'] = (string)db_value(
    "SELECT GROUP_CONCAT(DISTINCT CONCAT(c.name, IFNULL(CONCAT(' (', s.day, ')'), '')) ORDER BY c.name SEPARATOR ', ')
       FROM bookings b
       JOIN class c ON c.class_id = b.class_id
       LEFT JOIN class_session s ON s.session_id = b.session_id
      WHERE b.user_id = ? AND b.status = 'enrolled'",
    [$userId], '-'
  ) ?: '-';
  return $member;
}

/** Allowed membership changes: action => [from statuses, to status]. */
const GF_MEMBERSHIP_TRANSITIONS = [
  'freeze'   => ['from' => ['active'], 'to' => 'frozen'],
  'unfreeze' => ['from' => ['frozen'], 'to' => 'active'],
  'cancel'   => ['from' => ['active', 'frozen'], 'to' => 'cancelled'],
];

/** Why the action can't be applied to this member right now, or null if it can. */
function membership_change_problem(array $member, string $action): ?string {
  $rule = GF_MEMBERSHIP_TRANSITIONS[$action] ?? null;
  if (!$rule) return 'Unknown action.';
  if ((int)($member['membership_id'] ?? 0) <= 0) return 'No membership found for this member.';
  if (!in_array($member['status'], $rule['from'], true)) {
    return "This membership is {$member['status']}, so it can't be changed with '$action'.";
  }
  return null;
}

/** Freeze / unfreeze / cancel a member's latest membership. Throws on invalid changes. */
function change_membership_status(int $userId, string $action): array {
  $member = member_detail($userId);
  if (!$member) throw new NotFoundError('Member not found.');
  if ($problem = membership_change_problem($member, $action)) throw new BookingError($problem);

  $rule = GF_MEMBERSHIP_TRANSITIONS[$action];
  $setCancelled = $rule['to'] === 'active' ? ', cancelled_at = NULL' : ', cancelled_at = NOW()';
  $placeholders = implode(',', array_fill(0, count($rule['from']), '?'));
  db_run(
    "UPDATE memberships SET status = ? $setCancelled WHERE membership_id = ? AND status IN ($placeholders)",
    array_merge([$rule['to'], (int)$member['membership_id']], $rule['from'])
  );
  return ['user_id' => $userId, 'status' => $rule['to']];
}

/**
 * Deletes a member. Bookings, memberships and login tokens go with them (ON DELETE CASCADE);
 * payment rows stay for the accounts, without the name/phone typed on the payment form.
 */
function delete_member(int $userId): void {
  demo_block('Deleting members');
  if (!db_value('SELECT 1 FROM `user` WHERE user_id = ?', [$userId])) {
    throw new NotFoundError('Member not found.');
  }
  $pdo = db();
  $pdo->beginTransaction();
  try {
    db_run('UPDATE payments SET payer_name = NULL, payer_phone = NULL WHERE user_id = ?', [$userId]);
    db_run('DELETE FROM `user` WHERE user_id = ? LIMIT 1', [$userId]);
    $pdo->commit();
  } catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
  }
}
