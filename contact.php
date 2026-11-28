<?php
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require_once __DIR__ . '/config.php';

$errors = [];
$old = [
  'name' => trim($_POST['name'] ?? ''),
  'phone' => trim($_POST['phone'] ?? ''),
  'message' => trim($_POST['message'] ?? '')
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: index.php#contact");
  exit;
}

if ($old['name'] === '') {
  $errors['name'] = "Please enter your name.";
}

if ($old['phone'] === '') {
  $errors['phone'] = "Please enter your phone number.";
} elseif (!preg_match('/^[0-9]+$/', $old['phone'])) {
  $errors['phone'] = "Phone number must contain digits only.";
} elseif (strlen($old['phone']) !== 8) {
  $errors['phone'] = "Phone number must be exactly 8 digits.";
} else {
  $lbPrefixes = ["03", "70", "71", "76", "78", "79", "81"];
  $prefix = substr($old['phone'], 0, 2);
  if (!in_array($prefix, $lbPrefixes, true)) {
    $errors['phone'] = "Please enter a valid Lebanese mobile number.";
  }
}

if ($old['message'] === '') {
  $errors['message'] = "Please enter a message.";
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
  $mail->Host       = gf_env('SMTP_HOST', 'smtp.gmail.com');
  $mail->SMTPAuth   = true;
  $mail->Username   = (string)gf_env('SMTP_USER', '');
  $mail->Password   = (string)gf_env('SMTP_PASS', '');
  $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
  $mail->Port       = (int)gf_env('SMTP_PORT', '587');

  $mail->setFrom((string)gf_env('SMTP_USER', ''), 'GlamFit Website');
  $mail->addAddress((string)gf_env('CONTACT_TO', (string)gf_env('SMTP_USER', '')));

  $mail->isHTML(true);
  $mail->Subject = 'New Contact Form Submission';
  $mail->Body = "
    <h3>New Contact Form Message</h3>
    <p><strong>Name:</strong> " . htmlspecialchars($old['name']) . "</p>
    <p><strong>Phone:</strong> " . htmlspecialchars($old['phone']) . "</p>
    <p><strong>Message:</strong><br>" . nl2br(htmlspecialchars($old['message'])) . "</p>
  ";

  $mail->send();

  $_SESSION['contact_success'] = "Message sent successfully!";
  header("Location: index.php#contact");
  exit;

} catch (Exception $e) {
  $_SESSION['contact_errors'] = ['global' => "Email failed: " . $mail->ErrorInfo];
  $_SESSION['contact_old'] = $old;
  header("Location: index.php#contact");
  exit;
}
?>