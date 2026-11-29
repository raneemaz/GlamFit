<?php
// GET api/admin/subscriptions.php?year=2026
require __DIR__ . '/../_init.php';
api_method('GET');
api_require_admin();

$year = get_int('year', (int)date('Y'));
if ($year < 2000 || $year > (int)date('Y')) $year = (int)date('Y');
$history = subscription_history($year);
api_ok(['year' => $year, 'summary' => subscription_summary($year), 'history' => array_values($history), 'totals' => subscription_history_totals($history)]);
