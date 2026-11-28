<?php
require_once __DIR__ . '/../includes/class_admin.php';

$me = require_instructor();
require_post();
csrf_verify();

try {
  $data = class_form_input($me);
  $picture = store_uploaded_image('class_image', 'classes');
  save_class(null, $data, $picture, $me);
  flash('success', "Class '{$data['name']}' has been added with " . count($data['days']) . " weekly session(s).");
} catch (ValidationError $e) {
  flash('error', $e->getMessage());
}
redirect_local('instructor-classes.php');
