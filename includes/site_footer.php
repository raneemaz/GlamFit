<?php
/**
 * Shared footer for the public site. Contact details and social links come from .env
 * (GYM_ADDRESS, GYM_PHONE, GYM_EMAIL, SOCIAL_INSTAGRAM, SOCIAL_FACEBOOK, SOCIAL_TIKTOK);
 * anything left empty is simply not shown, so there are no dead links.
 */
$gfSocial = array_filter([
  'Instagram' => ['url' => gf_env('SOCIAL_INSTAGRAM', ''), 'icon' => 'Icons/instagram-icon.png'],
  'Facebook'  => ['url' => gf_env('SOCIAL_FACEBOOK', ''),  'icon' => 'Icons/facebook-icon.png'],
  'TikTok'    => ['url' => gf_env('SOCIAL_TIKTOK', ''),    'icon' => 'Icons/tiktok-icon.png'],
], fn($s) => (string)$s['url'] !== '' && preg_match('#^https?://#i', (string)$s['url']));

$gfAddress = (string)gf_env('GYM_ADDRESS', '');
$gfPhone   = (string)gf_env('GYM_PHONE', '');
$gfEmail   = (string)gf_env('GYM_EMAIL', '');
?>
<footer class="footer">
  <div class="container">
    <div class="footer-content">

      <div class="footer-section">
        <div class="footer-logo">
          <img src="Icons/Logo-dbg.png" alt="GlamFit" style="height:80px;">
        </div>
        <p class="footer-tagline">Transform your body, elevate your mind. Join <i>GlamFit</i> and discover the strength within you.</p>
        <?php if ($gfSocial): ?>
          <div class="footer-social">
            <?php foreach ($gfSocial as $name => $s): ?>
              <a href="<?= e($s['url']) ?>" target="_blank" rel="noopener" aria-label="GlamFit on <?= e($name) ?>">
                <img src="<?= e($s['icon']) ?>" width="36" height="36" alt="">
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="footer-section">
        <h2 class="footer-title">Quick Links</h2>
        <ul class="footer-links">
          <li><a href="index.php">Home</a></li>
          <li><a href="classes.php">Classes</a></li>
          <li><a href="monthlyMembership.php">Membership</a></li>
          <li><a href="learn_more.php">About</a></li>
          <li><a href="index.php#contact">Contact</a></li>
        </ul>
      </div>

      <?php if ($gfAddress !== '' || $gfPhone !== '' || $gfEmail !== ''): ?>
        <div class="footer-section">
          <h2 class="footer-title">Contact Info</h2>
          <ul class="footer-info">
            <?php if ($gfAddress !== ''): ?>
              <li class="info"><img src="Icons/location.png" width="20" height="20" alt=""> <span><?= e($gfAddress) ?></span></li>
            <?php endif; ?>
            <?php if ($gfPhone !== ''): ?>
              <li class="info"><img src="Icons/phone.png" width="20" height="20" alt="">
                <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $gfPhone)) ?>"><?= e($gfPhone) ?></a></li>
            <?php endif; ?>
            <?php if ($gfEmail !== ''): ?>
              <li class="info"><img src="Icons/email.png" width="20" height="20" alt="">
                <a href="mailto:<?= e($gfEmail) ?>"><?= e($gfEmail) ?></a></li>
            <?php endif; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="footer-section">
        <h2 class="footer-title">Gym Hours</h2>
        <ul class="footer-info">
          <li class="time">Mon - Fri: 5:00 AM - 11:00 PM</li>
          <li class="time">Sat - Sun: 6:00 AM - 10:00 PM</li>
        </ul>
      </div>
    </div>

    <hr class="f">

    <div class="finish">
      <p style="margin: 0; font-size: 15px;">&copy; <?= date('Y') ?> GlamFit. All Rights Reserved.</p>
      <p style="margin: 0; font-size: 15px;"><a href="terms.php">Terms &amp; Privacy</a> · <a href="index.php#contact">Contact us</a></p>
    </div>
  </div>
</footer>
