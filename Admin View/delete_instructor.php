<?php
require_once __DIR__ . '/../includes/class_admin.php';

require_admin();
require_post();
csrf_verify();

// Instructors are deactivated (not erased) so class, booking and earnings history stays correct.
$id = post_int('instructor_id');
$ins = db_one('SELECT first_name, last_name FROM instructor WHERE instructor_id = ? AND is_active = 1', [$id]);
if (!$ins) {
  flash('error', 'Instructor not found.');
} elseif ($n = (int)db_value('SELECT COUNT(*) FROM class WHERE instructor_id = ? AND is_active = 1', [$id], 0)) {
  flash('error', "{$ins['first_name']} {$ins['last_name']} still teaches $n active class(es). Reassign or archive those classes first.");
} else {
  db_run('UPDATE instructor SET is_active = 0 WHERE instructor_id = ?', [$id]);
  flash('success', "Instructor '{$ins['first_name']} {$ins['last_name']}' was deactivated and can no longer log in.");
}
redirect_local('admin-instructors.php');
