<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();
require_post();
csrf_verify();

$picture = null;
try {
  $d = instructor_form_input($_POST);
  $picture = store_uploaded_image('instructor_image', 'instructors');
  $new = create_instructor($d, $picture);
  flash('success', "Instructor '{$d['first_name']} {$d['last_name']}' was added. Their temporary password is: {$new['temp_password']} — give it to them privately; it won't be shown again.");
} catch (AppError $e) {
  if ($picture) delete_stored_image($picture, 'instructors');
  flash('error', $e->getMessage());
}
redirect_local('admin-instructors.php');
