<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$pageTitle = 'Contact Us';
$success   = false;
$errors    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $name    = clean($_POST['name']    ?? '');
    $email   = sanitiseEmail($_POST['email'] ?? '');
    $phone   = clean($_POST['phone']   ?? '');
    $company = clean($_POST['company'] ?? '');
    $subject = clean($_POST['subject'] ?? '');
    $message = clean($_POST['message'] ?? '');

    if (!$name)    $errors[] = 'Full name is required.';
    if (!$email)   $errors[] = 'A valid email address is required.';
    if (!$message) $errors[] = 'Please enter your message.';
    if (mb_strlen($message) > 4000) $errors[] = 'Your message is too long (4000 characters maximum).';
    $name = mb_substr($name, 0, 150); $phone = mb_substr($phone, 0, 30); $company = mb_substr($company, 0, 150); $subject = mb_substr($subject, 0, 200);
    if (!in_array($subject, ['','Talent Booking','Brand Activation','Influencer Campaign','Voice-Over','Social Media','Rate Card','Partnership','Other'], true)) $subject = 'Other';

    if (honeypot_triggered()) {           // bot: pretend it worked, store nothing
        $success = true;
    } elseif (!$errors && !rateLimit('contact', 5, 3600)) {
        $errors[] = 'You have sent several messages recently. Please wait a while or contact us on WhatsApp.';
    } elseif (!$errors) {
        $id = dbInsert(
            "INSERT INTO bookings (client_name, client_email, client_phone, company, subject, message, status, created_at)
             VALUES (?,?,?,?,?,?,'new',NOW())",
            [$name, $email, $phone, $company, $subject, $message],
            'ssssss'
        );
        if ($id) $success = true;
        else $errors[] = 'Submission failed. Please try again or contact us via WhatsApp.';
    }
}

require_once 'includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-3">
      <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
      <li class="breadcrumb-item active">Contact</li>
    </ol></nav>
    <h1>Get In <span style="color:var(--gold)">Touch</span></h1>
    <p>We'd love to hear from you — whether you're a brand, talent or just curious.</p>
  </div>
</section>

<section style="padding:5rem 0;">
  <div class="container">
    <div class="row g-5">

      <!-- Contact info -->
      <div class="col-lg-4">
        <div class="fade-up">
          <span class="section-label">Reach Us</span>
          <h3 class="section-title mb-3">Let's <span>Talk</span></h3>
          <div class="title-underline"></div>
          <p class="text-muted mb-4">We strategically manage and negotiate collaborations that create measurable value for both the brand and the talent — from concept to execution.</p>

          <?php
            $contacts = [
              ['icon'=>'bi-telephone-fill', 'label'=>'Phone / WhatsApp', 'val'=>setting('contact_phone','071 980 3684'), 'href'=>telUrl(setting('contact_phone','071 980 3684'))],
              ['icon'=>'bi-envelope-fill',  'label'=>'Email',            'val'=>setting('contact_email','info@afriasante.co.za'), 'href'=>'mailto:' . setting('contact_email','info@afriasante.co.za')],
              ['icon'=>'bi-instagram',      'label'=>'Instagram',        'val'=>setting('contact_instagram_handle','@afriasante_za'), 'href'=>setting('contact_instagram_url','https://www.instagram.com/afriasante_za')],
              ['icon'=>'bi-globe',          'label'=>'Website',          'val'=>preg_replace('~^https?://~','',setting('contact_website','https://www.afriasante.co.za')), 'href'=>setting('contact_website','https://www.afriasante.co.za')],
              ['icon'=>'bi-geo-alt-fill',   'label'=>'Location',         'val'=>setting('contact_location','Gauteng, South Africa'), 'href'=>null],
            ];
            foreach ($contacts as $c):
          ?>
          <div class="d-flex align-items-start gap-3 mb-4">
            <div class="feature-block-icon"><i class="bi <?= e($c['icon']) ?>"></i></div>
            <div>
              <div style="font-size:.75rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px;"><?= e($c['label']) ?></div>
              <?php if ($c['href']): ?>
                <a href="<?= e($c['href']) ?>" style="font-weight:600;color:var(--dark);" rel="noopener"><?= e($c['val']) ?></a>
              <?php else: ?>
                <div style="font-weight:600;color:var(--dark);"><?= e($c['val']) ?></div>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>

          <a href="<?= e(whatsappUrl('Hello AfriAsante! I would like to enquire about your services.')) ?>" target="_blank" rel="noopener" class="btn btn-primary-brand w-100 mt-2">
            <i class="bi bi-whatsapp me-2"></i> Chat on WhatsApp
          </a>
        </div>
      </div>

      <!-- Form -->
      <div class="col-lg-8">
        <div class="contact-card fade-up">

          <?php if ($success): ?>
            <div class="text-center py-5">
              <div style="width:80px;height:80px;background:var(--light-rose);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;font-size:2rem;color:var(--primary);">
                <i class="bi bi-check-circle-fill"></i>
              </div>
              <h3>Message Received!</h3>
              <p class="text-muted" style="max-width:400px;margin:.75rem auto;">Thank you for reaching out. We'll get back to you within 1–2 business days. For urgent enquiries, please WhatsApp us directly.</p>
              <a href="<?= e(whatsappUrl('Hello! I just submitted a contact form on your website.')) ?>" target="_blank" rel="noopener" class="btn btn-primary-brand mt-2">
                <i class="bi bi-whatsapp me-1"></i> Follow Up on WhatsApp
              </a>
            </div>
          <?php else: ?>

            <h4 class="mb-4">Send Us a Message</h4>

            <?php if ($errors): ?>
              <div class="alert alert-danger mb-4">
                <?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?>
              </div>
            <?php endif; ?>

            <form method="POST" novalidate>
              <?= csrf_field() ?><?= honeypot_field() ?>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Full Name <span class="text-danger">*</span></label>
                  <input type="text" name="name" class="form-control" value="<?= e($_POST['name'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Email Address <span class="text-danger">*</span></label>
                  <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Phone Number</label>
                  <input type="tel" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Company / Brand</label>
                  <input type="text" name="company" class="form-control" value="<?= e($_POST['company'] ?? '') ?>">
                </div>
                <div class="col-12">
                  <label class="form-label">Subject</label>
                  <select name="subject" class="form-select">
                    <option value="">Select a subject</option>
                    <option value="Talent Booking"<?= (($_POST['subject'] ?? '') === 'Talent Booking') ? ' selected' : '' ?>>Talent Booking Enquiry</option>
                    <option value="Brand Activation"<?= (($_POST['subject'] ?? '') === 'Brand Activation') ? ' selected' : '' ?>>Brand Activation</option>
                    <option value="Influencer Campaign"<?= (($_POST['subject'] ?? '') === 'Influencer Campaign') ? ' selected' : '' ?>>Influencer Campaign</option>
                    <option value="Voice-Over"<?= (($_POST['subject'] ?? '') === 'Voice-Over') ? ' selected' : '' ?>>Voice-Over Artist</option>
                    <option value="Social Media"<?= (($_POST['subject'] ?? '') === 'Social Media') ? ' selected' : '' ?>>Social Media Campaign</option>
                    <option value="Rate Card"<?= (($_POST['subject'] ?? '') === 'Rate Card') ? ' selected' : '' ?>>Request Rate Card</option>
                    <option value="Partnership"<?= (($_POST['subject'] ?? '') === 'Partnership') ? ' selected' : '' ?>>Partnership / Collaboration</option>
                    <option value="Other"<?= (($_POST['subject'] ?? '') === 'Other') ? ' selected' : '' ?>>Other</option>
                  </select>
                </div>
                <div class="col-12">
                  <label class="form-label">Message <span class="text-danger">*</span></label>
                  <textarea name="message" class="form-control" rows="5" placeholder="Tell us about your project, campaign goals and timeline…" required><?= e($_POST['message'] ?? '') ?></textarea>
                </div>
                <div class="col-12">
                  <button type="submit" class="btn btn-primary-brand btn-lg">
                    <i class="bi bi-send-fill me-2"></i> Send Message
                  </button>
                </div>
              </div>
            </form>

          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
