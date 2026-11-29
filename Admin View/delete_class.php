<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();
require_post();
csrf_verify();

try {
  $r = archive_class(post_int('class_id'));
  flash('success', "Class '{$r['name']}' was archived" . ($r['cancelled'] ? " and {$r['cancelled']} enrollment(s) were cancelled." : '.'));
} catch (AppError $e) {
  flash('error', $e->getMessage());
}
redirect_local('admin-classes.php');
