<?php
/**
 * Sends an HTML email through the SMTP account configured in .env.
 * Returns true on success; on failure logs the reason and returns false.
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

function send_mail(string $to, string $subject, string $html, ?string $replyTo = null): bool {
  $mail = new PHPMailer(true);
  try {
    $mail->isSMTP();
    $mail->Host       = (string)gf_env('SMTP_HOST', 'smtp.gmail.com');
    $mail->SMTPAuth   = true;
    $mail->Username   = (string)gf_env('SMTP_USER', '');
    $mail->Password   = (string)gf_env('SMTP_PASS', '');
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = (int)gf_env('SMTP_PORT', '587');
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom((string)gf_env('SMTP_USER', ''), 'GlamFit');
    $mail->addAddress($to);
    if ($replyTo) {
      $mail->addReplyTo($replyTo);
    }
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = $html;
    $mail->AltBody = trim(html_entity_decode(strip_tags(str_replace(['<br>', '</p>'], "\n", $html))));
    $mail->send();
    return true;
  } catch (MailException $e) {
    error_log('[GlamFit] Mail to ' . $to . ' failed: ' . $mail->ErrorInfo);
    return false;
  }
}

/** Absolute URL of the site root, for links in emails (APP_URL in .env, else the current host). */
function app_url(string $path = ''): string {
  $base = rtrim((string)gf_env('APP_URL', ''), '/');
  if ($base === '') {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $root = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim($root, '/');
  }
  return $base . '/' . ltrim($path, '/');
}
