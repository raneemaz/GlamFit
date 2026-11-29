<?php
/** Public URL for a stored class/instructor picture, with a fallback that actually exists. */
function picture_url(?string $stored, string $folder, string $fallback = 'Icons/Logo-dbg.png'): string {
  $p = ltrim(str_replace("\\", '/', trim((string)$stored)), '/');
  if ($p === '') return $fallback;
  if (strpos($p, '/') === false) $p = "pics/$folder/" . $p;
  return is_file(GF_ROOT . '/' . $p) ? $p : $fallback;
}

const GF_MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

/**
 * Validates an uploaded image by its real content (not the browser's claim), and stores it
 * under a random name with an extension chosen by us. Returns the filename, or null if none uploaded.
 */
function store_uploaded_image(string $field, string $folder): ?string {
  $f = $_FILES[$field] ?? null;
  if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    return null;
  }
  if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
    throw new ValidationError('The image could not be uploaded. Please try again.');
  }
  if ($f['size'] > GF_MAX_UPLOAD_BYTES) {
    throw new ValidationError('Image file is too large. Maximum size is 5MB.');
  }

  $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  if (!isset($allowed[$mime]) || @getimagesize($f['tmp_name']) === false) {
    throw new ValidationError('Invalid image. Only JPG, PNG, GIF and WEBP images are allowed.');
  }

  $dir = realpath(GF_ROOT . '/pics') . DIRECTORY_SEPARATOR . $folder;
  if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
    throw new RuntimeException('Upload folder is missing.');
  }
  $name = $folder . '_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
  if (!move_uploaded_file($f['tmp_name'], $dir . DIRECTORY_SEPARATOR . $name)) {
    throw new RuntimeException('Failed to save the uploaded image.');
  }
  return $name;
}

/** Deletes a stored image (only files inside pics/<folder>, by bare filename or "pics/<folder>/x"). */
function delete_stored_image(?string $stored, string $folder): void {
  $file = basename(str_replace('\\', '/', (string)$stored));
  if ($file === '' || $file === '.' || $file === '..') return;
  $path = realpath(GF_ROOT . '/pics/' . $folder . '/' . $file);
  $base = realpath(GF_ROOT . '/pics/' . $folder);
  if ($path && $base && strpos($path, $base . DIRECTORY_SEPARATOR) === 0 && is_file($path)) {
    @unlink($path);
  }
}
