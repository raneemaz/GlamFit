<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();
require_post();
csrf_verify();

// Instructors are deactivated (not erased) so class, booking and earnings history stays correct.
try {
  $name = deactivate_instructor(post_int('instructor_id'));
  flash('success', "Instructor '$name' was deactivated and can no longer log in.");
} catch (AppError $e) {
  flash('error', $e->getMessage());
}
redirect_local('admin-instructors.php');
