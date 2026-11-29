<?php
// POST api/bookings/unenroll.php {booking_id} — cancels one of your own enrollments.
require __DIR__ . '/../_init.php';
$in = api_post();
$userId = api_require_member();

$d = Validator::of($in)->int('booking_id', 'Booking', 1)->validate();
$b = unenroll($userId, $d['booking_id']);
api_ok([
  'booking_id' => $d['booking_id'],
  'message'    => 'You have been unenrolled from ' . $b['name']
                . ($b['day'] ? ' (' . $b['day'] . ' ' . format_time($b['time']) . ')' : '') . '. Your seat was released.',
]);
