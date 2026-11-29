<?php
// GET api/admin/dashboard.php — counters, today's sessions, recent activity and chart series.
require __DIR__ . '/../_init.php';
api_method('GET');
api_require_admin();

api_ok([
  'counters' => gym_counters(),
  'today'    => todays_sessions(),
  'recent'   => recent_activity(0, 6),
  'charts'   => [
    'revenue'    => revenue_series(6),
    'weekdays'   => enrollments_by_weekday(),
    'membership' => membership_mix(),
  ],
]);
