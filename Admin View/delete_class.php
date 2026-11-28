<?php
require_once __DIR__ . '/../includes/class_admin.php';

require_admin();
require_post();
csrf_verify();

try {
  $r = archive_class(post_int('class_id'));
  flash('success', "Class '{$r['name']}' was archived" . ($r['cancelled'] ? " and {$r['cancelled']} enrollment(s) were cancelled." : '.'));
} catch (ValidationError $e) {
  flash('error', $e->getMessage());
}
redirect_local('admin-classes.php');
