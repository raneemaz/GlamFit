<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$me = require_instructor();
require_post();
csrf_verify();

$classId = post_int('class_id');
try {
  if ($classId <= 0) {
    throw new ValidationError('Invalid class.');
  }
  $data = class_form_input($_POST, $me);
  $picture = store_uploaded_image('class_image', 'classes');
  save_class($classId, $data, $picture, $me);
  flash('success', "Class '{$data['name']}' has been updated.");
} catch (AppError $e) {
  flash('error', $e->getMessage());
}
redirect_local('instructor-classes.php');
