<?php
require_once __DIR__ . '/includes/bootstrap.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: index.php#contact");
  exit;
}
csrf_verify();

$errors = [];
$old = [
  'name'    => post_str('name', 100),
  'phone'   => post_str('phone', 20),
  'message' => post_str('message', 2000),
];

if ($old['name'] === '') {
  $errors['name'] = "Please enter your name.";
}

if ($old['phone'] === '') {
  $errors['phone'] = "Please enter your phone number.";
} elseif (!preg_match('/^[0-9]{8}$/', $old['phone'])) {
  $errors['phone'] = "Phone number must be exactly 8 digits.";
} elseif (!in_array(substr($old['phone'], 0, 2), ["03", "70", "71", "76", "78", "79", "81"], true)) {
  $errors['phone'] = "Please enter a valid Lebanese mobile number.";
}

if ($old['message'] === '') {
  $errors['message'] = "Please enter a message.";
}

// Simple anti-spam: one message per minute per visitor session.
if (!$errors && isset($_SESSION['contact_last_sent']) && time() - (int)$_SESSION['contact_last_sent'] < 60) {
  $errors['global'] = "Please wait a minute before sending another message.";
}

if (!empty($errors)) {
  $_SESSION['contact_errors'] = $errors;
  $_SESSION['contact_old'] = $old;
  header("Location: index.php#contact");
  exit;
}

try {
  $mail = new PHPMailer(true);

  $mail->isSMTP();
  $mail->Host       = (string)gf_env('SMTP_HOST', 'smtp.gmail.com');
  $mail->SMTPAuth   = true;
  $mail->Username   = (string)gf_env('SMTP_USER', '');
  $mail->Password   = (string)gf_env('SMTP_PASS', '');
  $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
  $mail->Port       = (int)gf_env('SMTP_PORT', '587');
  $mail->CharSet    = 'UTF-8';

  $mail->setFrom((string)gf_env('SMTP_USER', ''), 'GlamFit Website');
  $mail->addAddress((string)gf_env('CONTACT_TO', (string)gf_env('SMTP_USER', '')));

  $mail->isHTML(true);
  $mail->Subject = 'New Contact Form Submission';
  $mail->Body = "
    <h3>New Contact Form Message</h3>
    <p><strong>Name:</strong> " . e($old['name']) . "</p>
    <p><strong>Phone:</strong> " . e($old['phone']) . "</p>
    <p><strong>Message:</strong><br>" . nl2br(e($old['message'])) . "</p>
  ";

  $mail->send();

  $_SESSION['contact_last_sent'] = time();
  $_SESSION['contact_success'] = "Message sent successfully!";
} catch (Exception $e) {
  // Log the SMTP details for the developer; show visitors a plain message.
  error_log('[GlamFit] Contact mail failed: ' . $mail->ErrorInfo);
  $_SESSION['contact_errors'] = ['global' => "Sorry, your message couldn't be sent right now. Please try again later."];
  $_SESSION['contact_old'] = $old;
}
header("Location: index.php#contact");
exit;
