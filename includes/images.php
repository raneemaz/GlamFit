<?php
/** Public URL for a stored class/instructor picture, with a fallback that actually exists. */
function picture_url(?string $stored, string $folder, string $fallback = 'Icons/Logo-dbg.png'): string {
  $p = ltrim(str_replace("\\", '/', trim((string)$stored)), '/');
  if ($p === '') return $fallback;
  if (strpos($p, '/') === false) $p = "pics/$folder/" . $p;
  return is_file(__DIR__ . '/../' . $p) ? $p : $fallback;
}
