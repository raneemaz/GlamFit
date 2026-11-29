<?php
require_once __DIR__ . '/includes/bootstrap.php';

$contactEmail = (string)gf_env('GYM_EMAIL', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <script src="<?= asset('assets/js/theme-init.js') ?>"></script>
  <link rel="icon" href="<?= asset('favicon.ico') ?>" sizes="16x16 32x32 48x48">
  <link rel="icon" type="image/png" sizes="256x256" href="<?= asset('assets/img/favicon.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset('assets/img/favicon.png') ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Terms &amp; Privacy | GlamFit</title>
  <link rel="stylesheet" href="<?= asset('assets/css/classes.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/my-activity.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/ui.css') ?>">
  <script src="<?= asset('assets/js/ui.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">
  <script src="<?= asset('assets/js/glamfit.js') ?>" defer></script>
</head>
<body>

<header class="header">
  <div class="container">
    <h1 class="logo">
      <img src="Icons/Logo-dbg.png" alt="GlamFit Logo" style="height:100px;">
    </h1>
    <nav class="nav">
      <?php include __DIR__ . '/includes/views/site_nav.php'; ?>
    </nav>
  </div>
</header>

<section class="page-header">
  <h2>Terms &amp; Privacy</h2>
  <hr class="a">
  <p>The rules for using GlamFit and what we do with your information, in plain words.</p>
</section>

<main class="activity-page terms-page">

  <section class="activity-card" id="terms">
    <h3>Membership terms</h3>
    <ul>
      <li>You must be at least 12 years old to create an account, and the details you give us must be true.</li>
      <li>Monthly plans last one month and yearly plans one year from the day you buy them. You can hold one membership at a time.</li>
      <li><strong>Silver and Gold</strong> memberships include classes at no extra cost. <strong>Basic</strong> members pay per class.</li>
      <li>An admin may <strong>freeze</strong> a membership (for example during an injury) or <strong>cancel</strong> it if these rules are broken.</li>
    </ul>
  </section>

  <section class="activity-card">
    <h3>Booking classes</h3>
    <ul>
      <li>When you book a class you get a seat in one weekly session (day and time). Sessions have a limited number of seats.</li>
      <li>You can unenroll at any time from <a href="my_activity.php">My Classes</a>. Your seat is given to someone else.</li>
      <li>Unenrolling does not refund a payment automatically. Contact us if you think you should get one.</li>
      <li>If GlamFit removes a class, your enrollment is cancelled and you'll see it in your activity.</li>
    </ul>
  </section>

  <section class="activity-card">
    <h3>Gym rules</h3>
    <ul>
      <li>Be on time, follow your instructor's guidance, and tell them about any injury or health condition before class.</li>
      <li>Treat members and staff with respect, and look after the equipment.</li>
      <li>Accounts are personal. Don't share your login.</li>
    </ul>
  </section>

  <section class="activity-card" id="privacy">
    <h3>Privacy</h3>
    <p><strong>What we store:</strong> your name, email, age and gender; the classes you book or leave; your memberships;
      and for each payment the amount, method, the name and phone number you entered, and a reference number.</p>
    <p><strong>What we never store:</strong> your account or card number (it is only checked when you pay) or your
      password in readable form (only a secure hash of it).</p>
    <p><strong>Cookies:</strong> one cookie keeps you logged in while you browse. If you tick
      <em>Remember Me</em>, a second cookie keeps you logged in for up to 30 days on that device; logging out removes it.</p>
    <p><strong>Who sees it:</strong> GlamFit admins see member and payment details. Instructors see the name, age, gender,
      email and membership status of members enrolled in their own classes. We don't sell or share your data.</p>
    <p><strong>Your choices:</strong> you can ask us to correct or delete your account<?php if ($contactEmail !== ''): ?>
      by emailing <a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a> or<?php endif; ?> through the
      <a href="index.php#contact">contact form</a>. Deleting your account removes your bookings and memberships; payment
      records are kept, without your name attached, for the gym's accounts.</p>
  </section>

  <p class="muted terms-updated">Last updated <?= e(date('F j, Y', filemtime(__FILE__))) ?>.</p>
</main>

<?php include __DIR__ . '/includes/views/site_footer.php'; ?>

</body>
</html>
