<?php
/**
 * Contact form: validation, a simple per-visitor rate limit, and sending the message by email.
 */

const GF_LB_MOBILE_PREFIXES = ['03', '70', '71', '76', '78', '79', '81'];

/** Sends a contact message. Throws ValidationError (field messages) or AppError (rate limit / mail failure). */
function send_contact_message(array $input): void {
  $v = Validator::of($input)
    ->str('name', 'Name', ['max' => 100])
    ->str('phone', 'Phone number', ['max' => 20, 'pattern' => '/^[0-9]{8}$/', 'message' => 'Phone number must be exactly 8 digits.'])
    ->str('message', 'Message', ['max' => 2000, 'multiline' => true]);
  $phone = (string)$v->value('phone');
  if ($phone !== '' && !isset($v->errors()['phone'])) {
    $v->rule(in_array(substr($phone, 0, 2), GF_LB_MOBILE_PREFIXES, true), 'phone', 'Please enter a valid Lebanese mobile number.');
  }
  $d = $v->validate();

  // One message per minute per visitor session.
  if (isset($_SESSION['contact_last_sent']) && time() - (int)$_SESSION['contact_last_sent'] < 60) {
    throw new class('Please wait a minute before sending another message.') extends AppError {
      public int $status = 429;
      public string $errorCode = 'too_many_requests';
    };
  }

  $sent = send_mail(
    (string)gf_env('CONTACT_TO', (string)gf_env('SMTP_USER', '')),
    'New Contact Form Submission',
    "<h3>New Contact Form Message</h3>"
    . "<p><strong>Name:</strong> " . e($d['name']) . "</p>"
    . "<p><strong>Phone:</strong> " . e($d['phone']) . "</p>"
    . "<p><strong>Message:</strong><br>" . nl2br(e($d['message'])) . "</p>"
  );
  if (!$sent) {
    throw new class("Sorry, your message couldn't be sent right now. Please try again later.") extends AppError {
      public int $status = 503;
      public string $errorCode = 'mail_failed';
    };
  }
  $_SESSION['contact_last_sent'] = time();
}
