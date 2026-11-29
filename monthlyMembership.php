<?php
require_once __DIR__ . '/includes/booking.php';

// Anyone can look at the plans; buying one requires logging in.
if (isset($_GET['plan'])) {
  $planKey = 'monthly' . '_' . (string)$_GET['plan'];
  try {
    start_membership_checkout($planKey, current_user_id());
  } catch (BookingError $e) {
    flash('error', $e->getMessage());
    redirect('monthlyMembership.php');
  }
  if (!is_logged_in()) {
    require_login('choose_payment.php');
  }
  redirect('choose_payment.php');
}

$flashes = take_flashes();
$currentMembership = is_logged_in() ? current_membership(current_user_id()) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GlamFit Membership Plans</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="Membership.css">
    <link rel="stylesheet" href="<?= asset('responsive.css') ?>">
  <script src="<?= asset('glamfit.js') ?>" defer></script>
</head>
<body class="membership-body" style="background-image: url('pics/membership.png'); background-size: cover; background-repeat: no-repeat; background-position: center;">

  <header class="header">
    <div class="container">
      <h1 class="logo">
          <img src="Icons/Logo-dbg.png" alt="GlamFit Logo" style="height:100px;">
      </h1>
      <nav class="nav">
        <?php include __DIR__ . '/includes/site_nav.php'; ?>
      </nav>
    </div>
  </header>

    <section class="membership-toggle">
      <div class="container">
        <div class="auth-toggle">
            <button class="auth-toggle-btn active">Monthly</button>
            <a href="yearlyMembership.php" class="auth-toggle-btn link-btn">Yearly</a>
        </div>
      </div>
    </section>

    <section class="membership-plans">
      <div class="container">
        <?php foreach (($flashes['error'] ?? []) as $msg): ?>
          <p class="membership-notice" role="alert" style="text-align:center;color:#ffb3b3;margin-bottom:16px;"><?php echo e($msg); ?></p>
        <?php endforeach; ?>
        <?php if ($currentMembership): ?>
          <p class="membership-notice" style="text-align:center;color:white;margin-bottom:16px;">
            Your <?php echo e($currentMembership['plan_type']); ?> is <?php echo e($currentMembership['status']); ?>
            until <?php echo e(date('F j, Y', strtotime((string)$currentMembership['ends_at']))); ?>.
          </p>
        <?php endif; ?>
        <div class="plans-grid">
          
<article class="plan-card">
            <h3 class="plan-title">Basic Membership</h3>
            <p class="plan-price"><span class="currency">$</span>39</p>
            <p class="plan-description">Perfect for starters who want access to core fitness sessions.</p>
            <ul class="plan-features">
              <li>Access to gym & locker rooms</li>
              <li>Entry to 2 classes per week (Yoga, HIIT, or Pilates)</li>
              <li>Free fitness assessment on signup</li>
              <li>Community challenges & leaderboards</li>
              <li>Standard support</li>
            </ul>
            <a href="monthlyMembership.php?plan=basic" class="btn btn-primary plan-cta">Purchase Now</a>
          </article>

          <article class="plan-card featured">
            <div class="plan-badge">Most Popular</div>
            <h3 class="plan-title">Gold Membership</h3>
            <p class="plan-price"><span class="currency">$</span>89</p>
            <p class="plan-description">Perfect for the ultimate fitness experience, exclusive and personalized.</p>
            <ul class="plan-features">
              <li>Unlimited gym & class access</li>
              <li>4 personal training sessions / month</li>
              <li>1 monthly body scan & analysis</li>
              <li>Personalized nutrition plan</li>
              <li>Exclusive access to Glam Retreat Days</li>
              <li>Premium locker & lounge access</li>
              <li>Priority customer service</li>
              <li>Early access to new programs</li>
            </ul>
            <a href="monthlyMembership.php?plan=gold" class="btn btn-primary plan-cta">Purchase Now</a>
          </article>

          <article class="plan-card">
            <h3 class="plan-title">Silver Membership</h3>
            <p class="plan-price"><span class="currency">$</span>59</p>
            <p class="plan-description">Perfect for those who want balance; full access, variety & progress tracking.</p>
            <ul class="plan-features">
              <li>Unlimited gym access</li>
              <li>Access to all classes (HIIT, Yoga, Pilates, Bodybuilding, Dance)</li>
              <li>1 personal training session / month</li>
              <li>Nutrition & meal plan guidance</li>
              <li>Progress tracking dashboard</li>
              <li>Member-exclusive offers</li>
            </ul>
            <a href="monthlyMembership.php?plan=silver" class="btn btn-primary plan-cta">Purchase Now</a>
          </article>
        </div>
      </div>
    </section>
  </main>
  <footer class="footer">
    <div class="container">
      <div class="footer-content">
        <div class="footer-section">
          <div class="footer-logo">
            <img src="Icons/Logo-dbg.png" alt="GlamFit Logo" style="height:80px;">
          </div>
          <p class="footer-tagline">Transform your body, elevate your mind. Join <i>GlamFit</i> and discover the strength within you.</p>
            <a href="#"><img src="Icons/instagram-icon.png" width="36" height="36" alt="Instagram"></a>
            <a href="#"><img src="Icons/facebook-icon.png" width="36" height="36" alt="Facebook"></a>
            <a href="#"><img src="Icons/tiktok-icon.png" width="36" height="36" alt="Tiktok"></a>
        </div>
        <div class="footer-section">
          <h2 class="footer-title">Quick Links</h2>
          <ul class="footer-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="classes.php">Classes</a></li>
            <li><a href="learn_more.php">About</a></li>
            <li><a href="index.php#contact">Contact</a></li>
          </ul>
        </div>

        <div class="footer-section">
          <h2 class="footer-title">Contact Info</h2>
          <ul class="footer-info">
            <div class="info">
              <a href="#"><img src="Icons/location.png" width="20" height="20" alt="location"></a>
              <li>123 Fitness Street, Gym City, GC 12345</li>
            </div>
            <div class="info">
              <a href="#"><img src="Icons/phone.png" width="20" height="20" alt="phone"></a>
              <li>(555) 123-4567</li>
            </div>
            <div class="info">
              <a href="#"><img src="Icons/email.png" width="20" height="20" alt="email"></a>
              <li>info@glamfit.com</li>
            </div>
          </ul>
        </div>

        <div class="footer-section">
          <h2 class="footer-title">Gym Hours</h2>
          <ul class="footer-info">
            <li class="time">Mon - Fri: 5:00 AM - 11:00 PM</li>
            <li class="time">Sat - Sun: 6:00 AM - 10:00 PM</li>
          </ul>
        </div>
      </div>
      <hr class="f">

      <div class="finish" >
        <p style="margin: 0; font-size: 15px;">&copy; 2025 GlamFit. All Rights Reserved.</p>
        <p style="margin: 0; font-size: 15px;">Privacy Policy | Terms of Service</p>
      </div>

    </div>
  </footer>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

</body>
</html>