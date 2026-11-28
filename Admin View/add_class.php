<?php
require_once __DIR__ . '/../includes/class_admin.php';

require_admin();
require_post();
csrf_verify();

try {
  $data = class_form_input();
  $picture = store_uploaded_image('class_image', 'classes');
  save_class(null, $data, $picture);
  flash('success', "Class '{$data['name']}' has been added with " . count($data['days']) . " weekly session(s).");
} catch (ValidationError $e) {
  flash('error', $e->getMessage());
}
redirect_local('admin-classes.php');
