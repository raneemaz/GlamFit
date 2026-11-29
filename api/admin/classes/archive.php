<?php
// POST api/admin/classes/archive.php {class_id}
require __DIR__ . '/../../_init.php';
$in = api_post();
api_require_admin();

$d = Validator::of($in)->int('class_id', 'Class', 1)->validate();
$r = archive_class($d['class_id']);
api_ok(['class_id' => $d['class_id'], 'cancelled_enrollments' => $r['cancelled'], 'message' => "Class '{$r['name']}' was archived."]);
