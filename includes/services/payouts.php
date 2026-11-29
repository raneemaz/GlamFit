<?php
require_once __DIR__ . '/../core/config.php';

/** Share of a paid class booking that goes to the instructor who teaches the class. */
const GF_INSTRUCTOR_SHARE = 0.80;

/**
 * Flat amount the instructor earns when a Silver/Gold member books a class
 * included in their membership (the member pays $0). Set in .env.
 */
function instructor_fee_per_included_booking(): float {
  return max(0.0, (float)gf_env('INSTRUCTOR_FEE_INCLUDED_BOOKING', '10'));
}

/**
 * What the instructor earns for one class booking. Stored on the payment row
 * when it is made, so changing the share or fee later doesn't rewrite history.
 */
function instructor_payout_for(string $method, float $amount): float {
  if ($method === 'membership') {
    return instructor_fee_per_included_booking();
  }
  return round($amount * GF_INSTRUCTOR_SHARE, 2);
}
