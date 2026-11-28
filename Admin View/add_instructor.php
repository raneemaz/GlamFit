<?php
require_once __DIR__ . '/../includes/class_admin.php';

require_admin();
require_post();
csrf_verify();

try {
  $d = instructor_form_input();
  $picture = store_uploaded_image('instructor_image', 'instructors');
  // A random one-time password instead of the same "123456" for everyone.
  $tempPassword = substr(strtr(base64_encode(random_bytes(9)), '+/', 'Kx'), 0, 12);
  db_run(
    'INSERT INTO instructor (first_name, last_name, email, password, specialty, information, picture, is_active)
     VALUES (?, ?, ?, ?, ?, ?, ?, 1)',
    [$d['first_name'], $d['last_name'], $d['email'], password_hash($tempPassword, PASSWORD_DEFAULT), $d['specialty'], $d['information'], $picture]
  );
  flash('success', "Instructor '{$d['first_name']} {$d['last_name']}' was added. Their temporary password is: $tempPassword — give it to them privately; it won't be shown again.");
} catch (ValidationError $e) {
  if (!empty($picture)) delete_stored_image($picture, 'instructors');
  flash('error', $e->getMessage());
}
redirect_local('admin-instructors.php');
