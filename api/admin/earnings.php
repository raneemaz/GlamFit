<?php
// GET api/admin/earnings.php?month=11&year=2026
require __DIR__ . '/../_init.php';
api_method('GET');
api_require_admin();

[$m, $y] = report_period(get_int('month', 0) ?: null, get_int('year', 0) ?: null);
api_ok(['month' => $m, 'year' => $y] + gym_earnings($m, $y));
