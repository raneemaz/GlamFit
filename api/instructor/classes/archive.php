<?php
// POST api/instructor/classes/archive.php {class_id} — only your own classes.
require __DIR__ . '/../../_init.php';
$in = api_post();
$me = api_require_instructor();

$d = Validator::of($in)->int('class_id', 'Class', 1)->validate();
$r = archive_class($d['class_id'], $me);
api_ok(['class_id' => $d['class_id'], 'cancelled_enrollments' => $r['cancelled'], 'message' => "Class '{$r['name']}' was archived."]);
