<?php
// GET api/instructor/earnings.php?month=11&year=2026
require __DIR__ . '/../_init.php';
api_method('GET');
$me = api_require_instructor();

[$m, $y] = report_period(get_int('month', 0) ?: null, get_int('year', 0) ?: null);
api_ok(['month' => $m, 'year' => $y] + instructor_earnings($me, $m, $y));
