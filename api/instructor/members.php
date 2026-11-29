<?php
// GET api/instructor/members.php — members enrolled in each of your classes.
require __DIR__ . '/../_init.php';
api_method('GET');
$me = api_require_instructor();

api_ok(['counters' => instructor_counters($me), 'classes' => array_values(instructor_class_members($me))]);
