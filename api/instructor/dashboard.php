<?php
// GET api/instructor/dashboard.php — your counters, today's sessions, recent activity and charts.
require __DIR__ . '/../_init.php';
api_method('GET');
$me = api_require_instructor();

api_ok([
  'counters' => instructor_counters($me),
  'today'    => todays_sessions($me),
  'recent'   => recent_activity($me, 6),
  'charts'   => [
    'earnings' => revenue_series(6, $me),
    'weekdays' => enrollments_by_weekday($me),
  ],
]);
