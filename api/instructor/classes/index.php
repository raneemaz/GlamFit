<?php
// GET api/instructor/classes/ — your classes.
require __DIR__ . '/../../_init.php';
api_method('GET');
$me = api_require_instructor();

api_ok(['stats' => class_page_stats($me), 'classes' => managed_classes($me)]);
