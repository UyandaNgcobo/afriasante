</main>
<?php
$__phone = setting('contact_phone', '071 980 3684');
$__email = setting('contact_email', 'info@afriasante.co.za');
$__ig    = setting('contact_instagram_url', 'https://www.instagram.com/afriasante_za');
$__web   = setting('contact_website', 'https://www.afriasante.co.za');
$__loc   = setting('contact_location', 'Gauteng, South Africa');
$__webLabel = preg_replace('~^https?://~', '', $__web);
?>
<!-- ── Footer ──────────────────────────────── -->
<footer class="site-footer">
  <div class="footer-top">
    <div class="container">
      <div class="row g-5">

        <div class="col-lg-4">
          <div class="footer-brand mb-3">
            <span class="brand-afri">AFRI</span><span class="brand-asante">ASANTE</span>
            <small class="brand-sub d-block">AGENCY</small>
          </div>
          <p class="footer-tagline">Celebrating African Talent</p>
          <p class="text-muted small mt-3">We identify, nurture &amp; empower good talent. A 100% Black-owned South African agency with over 10 years of experience in influencer marketing, PR, brand partnerships and talent management.</p>
          <div class="footer-socials mt-4">
            <a href="<?= e($__ig) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
            <a href="<?= e(whatsappUrl()) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
            <a href="<?= e($__web) ?>" target="_blank" rel="noopener" aria-label="Website"><i class="bi bi-globe"></i></a>
            <a href="mailto:<?= e($__email) ?>" aria-label="Email"><i class="bi bi-envelope-fill"></i></a>
          </div>
        </div>

        <div class="col-lg-2 col-6">
          <h6 class="footer-heading">Quick Links</h6>
          <ul class="footer-links">
            <li><a href="<?= SITE_URL ?>/">Home</a></li>
            <li><a href="<?= SITE_URL ?>/about.php">About Us</a></li>
            <li><a href="<?= SITE_URL ?>/services.php">Services</a></li>
            <li><a href="<?= SITE_URL ?>/talent.php">Our Talent</a></li>
            <li><a href="<?= SITE_URL ?>/campaigns.php">Campaigns</a></li>
            <li><a href="<?= SITE_URL ?>/testimonials.php">Testimonials</a></li>
            <li><a href="<?= SITE_URL ?>/apply.php">Join the Agency</a></li>
            <li><a href="<?= SITE_URL ?>/contact.php">Contact</a></li>
          </ul>
        </div>

        <div class="col-lg-3 col-6">
          <h6 class="footer-heading">Our Services</h6>
          <ul class="footer-links">
            <?php foreach (dbFetchAll("SELECT name FROM services WHERE status='active' ORDER BY sort_order ASC, name ASC LIMIT 6") as $__s): ?>
              <li><a href="<?= SITE_URL ?>/services.php"><?= e($__s['name']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="col-lg-3">
          <h6 class="footer-heading">Get In Touch</h6>
          <ul class="footer-contact">
            <li><i class="bi bi-telephone-fill"></i> <?= e($__phone) ?></li>
            <li><i class="bi bi-envelope-fill"></i> <?= e($__email) ?></li>
            <li><i class="bi bi-geo-alt-fill"></i> <?= e($__loc) ?></li>
            <li><i class="bi bi-globe"></i> <?= e($__webLabel) ?></li>
          </ul>
          <a href="<?= e(whatsappUrl('Hello AfriAsante! I would like to enquire about your services.')) ?>"
             class="btn btn-primary-brand btn-sm mt-3" target="_blank" rel="noopener">
            <i class="bi bi-whatsapp me-1"></i> Chat With Us
          </a>
        </div>

      </div>
    </div>
  </div>

  <div class="footer-bottom">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
      <p class="mb-0 small">&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. All rights reserved.</p>
      <p class="mb-0 small text-muted">100% Black-Owned | Celebrating African Talent</p>
    </div>
  </div>
</footer>

<div id="toast-container" role="status" aria-live="polite"></div>

<script src="<?= assetUrl('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= assetUrl('assets/vendor/jquery/jquery.min.js') ?>"></script>
<script src="<?= assetUrl('assets/js/main.js') ?>"></script>
</body>
</html>
