<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();
require_post();
csrf_verify();

$id = post_int('instructor_id');
$picture = null;
try {
  $d = instructor_form_input($_POST, $id);
  $picture = store_uploaded_image('instructor_image', 'instructors');
  update_instructor($id, $d, $picture);
  flash('success', "Instructor '{$d['first_name']} {$d['last_name']}' has been updated.");
} catch (AppError $e) {
  if ($picture) delete_stored_image($picture, 'instructors');
  flash('error', $e->getMessage());
}
redirect_local('admin-instructors.php');
