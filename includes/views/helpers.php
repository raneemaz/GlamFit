<?php
/** Small view helpers shared by the staff pages. */

/** Renders flash messages with the staff pages' existing alert styles. */
function staff_flashes(): string {
  $html = '';
  foreach (take_flashes() as $type => $messages) {
    $cls = $type === 'success' ? 'alert alert-success' : 'alert alert-error';
    foreach ($messages as $m) {
      $html .= '<div class="' . $cls . '" data-toast="' . ($type === 'success' ? 'success' : 'error') . '" role="' . ($type === 'success' ? 'status' : 'alert') . '">' . e($m) . '</div>';
    }
  }
  return $html;
}

/** The dashboard "Recent activity" card (rows from recent_activity()). */
function render_recent_activity(array $rows): void {
  echo '<div class="card recent-card"><div class="classes-header"><h2>Recent Activity</h2></div>';
  if (!$rows) {
    echo '<p class="recent-empty">No bookings yet. New enrollments will show up here.</p></div>';
    return;
  }
  $dots = ['enrolled' => 'ok', 'unenrolled' => 'warn', 'membership' => 'money'];
  echo '<ul class="recent-list">';
  foreach ($rows as $r) {
    echo '<li><span class="recent-dot recent-' . ($dots[$r['kind']] ?? 'ok') . '"></span><span class="recent-what">' . e($r['text'])
       . '</span><span class="recent-when">' . e($r['ago']) . '</span></li>';
  }
  echo '</ul></div>';
}

/** "39" for 39.00, "39.5" for 39.50. */
function money_text($amount): string {
  return rtrim(rtrim(number_format((float)$amount, 2), '0'), '.');
}

/** "$39" style price. */
function money($amount): string {
  return '$' . money_text($amount);
}

/** "Monday · 9:00 AM", or a note for bookings made before day selection existed. */
function when_text(?string $day, ?string $time): string {
  return $day ? $day . ' · ' . format_time($time) : 'Any day (booked before day selection existed)';
}

/** One readable line for a member activity row (see member_activity()). */
function activity_text(array $a): string {
  $slot = $a['day'] ? ' (' . $a['day'] . ' ' . format_time($a['time']) . ')' : '';
  switch ($a['kind']) {
    case 'enrolled':   return 'Enrolled in ' . $a['item'] . $slot;
    case 'unenrolled': return 'Unenrolled from ' . $a['item'] . $slot;
    case 'payment':
      if ($a['method'] === 'membership') {
        return 'Booked ' . $a['item'] . ' with your membership (no charge)';
      }
      return 'Paid ' . money($a['amount']) . ' for ' . $a['item'] . ' via ' . payment_method_label($a['method']);
    case 'membership_started':   return 'Started ' . $a['item'];
    case 'membership_cancelled': return $a['item'] . ' was cancelled';
    case 'membership_frozen':    return $a['item'] . ' was frozen';
    default: return ucfirst(str_replace('_', ' ', $a['kind'])) . ': ' . $a['item'];
  }
}

/** Escapes for HTML (older pages call it esc()). */
function esc($s): string {
  return e($s);
}

/* ---------- Staff page helpers ---------- */

/** Escapes for HTML (the member admin pages call it h()). */
function h($v): string {
  return e($v);
}

function gymIdFromUserId(int $userId): string {
  return "GF-A" . str_pad((string)$userId, 4, "0", STR_PAD_LEFT);
}

function statusLabel(string $status): string {
  $s = strtolower(trim($status));
  $labels = ['active' => 'Active', 'expired' => 'Expired', 'cancelled' => 'Cancelled', 'frozen' => 'Frozen'];
  return $labels[$s] ?? ($status !== '' ? ucfirst($status) : '-');
}

function statusClass(string $status): string {
  $s = strtolower(trim($status));
  return in_array($s, ['active', 'expired', 'cancelled', 'frozen'], true) ? 'status-' . $s : 'status-default';
}

function fmtDate(?string $dt): string {
  if (!$dt) return "-";
  $ts = strtotime($dt);
  return $ts ? date("F j, Y", $ts) : "-";
}

function planTypeShort(string $planType): string {
  $t = preg_replace('/\b(monthly|yearly|membership)\b/i', '', trim($planType));
  $t = trim(preg_replace('/\s+/', ' ', (string)$t));
  return $t !== "" ? $t : "-";
}

function planPretty(string $period): string {
  $p = strtolower(trim($period));
  if ($p === "monthly") return "Monthly";
  if ($p === "yearly") return "Yearly";
  return $period !== "" ? ucfirst($period) : "-";
}

/** Picture URL for a staff page (one folder below the site root). */
function gfAdminImg(?string $dbPath, string $fallback = "../Icons/profile.png"): string {
  $url = picture_url($dbPath, 'instructors', '');
  return $url === '' ? $fallback : '../' . $url;
}
