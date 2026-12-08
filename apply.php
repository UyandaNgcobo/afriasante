<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$pageTitle = 'Join the Agency';
$success   = false;
$errors    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $name     = clean($_POST['name']     ?? '');
    $email    = sanitiseEmail($_POST['email'] ?? '');
    $phone    = clean($_POST['phone']    ?? '');
    $category = clean($_POST['category'] ?? '');
    $tier     = clean($_POST['tier']     ?? '');
    $bio      = clean($_POST['bio']      ?? '');
    $services = clean($_POST['services'] ?? '');
    $instagram = cleanUrl($_POST['instagram'] ?? '');
    $tiktok    = cleanUrl($_POST['tiktok'] ?? '');
    $youtube   = cleanUrl($_POST['youtube'] ?? '');
    $twitter   = cleanUrl($_POST['twitter'] ?? '');
    $followers = max(0, min(2000000000, (int)($_POST['follower_count'] ?? 0)));
    $agree    = isset($_POST['agree']);

    if (!$name)    $errors[] = 'Full name is required.';
    elseif (!preg_match("/^\\p{L}[\\p{L} '\u{2019}.\\-]*$/u", $name)) $errors[] = 'Full name may only contain letters (no numbers or symbols).';
    if (!$email)   $errors[] = 'A valid email address is required.';
    if (!$phone)   $errors[] = 'Phone number is required.';
    else {
        $phone = preg_replace('/\\s+/', '', $phone);
        if (!preg_match('/^\\d{9,15}$/', $phone)) $errors[] = 'Phone number may only contain numbers (9 to 15 digits).';
    }
    if (!$category)$errors[] = 'Please select your main category.';
    if (!$bio)     $errors[] = 'Please write a short bio about yourself.';
    if (!$agree)   $errors[] = 'You must agree to the terms.';
    if (mb_strlen($bio) > 4000) $errors[] = 'Your bio is too long (4000 characters maximum).';
    if (!in_array($category, getCategories(), true)) $category = 'Other';
    if (!array_key_exists($tier, getTiers())) $tier = 'micro';
    $name = mb_substr($name, 0, 150); $phone = mb_substr($phone, 0, 30); $services = mb_substr($services, 0, 500);
    $spam = honeypot_triggered();
    if (!$errors && !$spam && !rateLimit('apply', 3, 3600)) $errors[] = 'You have submitted several applications recently. Please try again later.';

    // Photo upload
    $photoPath = '';
    if (!$errors && !$spam && !empty($_FILES['photo']['name'])) {
        $uploaded = uploadFile($_FILES['photo'], 'applications', ['image/jpeg','image/png','image/webp']);
        if ($uploaded) {
            $photoPath = $uploaded;
        } else {
            $errors[] = 'Photo upload failed. Please use JPG, PNG or WEBP under 5MB.';
        }
    }

    // CV / Portfolio upload (optional)
    $cvPath = '';
    if (!$errors && !$spam && !empty($_FILES['cv']['name'])) {
        $uploaded = uploadFile($_FILES['cv'], 'applications', ['application/pdf','image/jpeg','image/png']);
        if ($uploaded) $cvPath = $uploaded; else $errors[] = 'CV upload failed. Use a PDF, JPG or PNG under 5MB.';
    }

    if ($spam && !$errors) {
        $success = true;
    } elseif (!$errors) {
        $id = dbInsert(
            "INSERT INTO talent_applications (name, email, phone, category, tier, bio, services, instagram, tiktok, youtube, twitter, follower_count, photo, cv, status, created_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'pending',NOW())",
            [$name,$email,$phone,$category,$tier,$bio,$services,$instagram,$tiktok,$youtube,$twitter,$followers,$photoPath,$cvPath]
            
        );
        if ($id) {
            $success = true;
        } else {
            $errors[] = 'Submission failed. Please try again.';
        }
    }
}

require_once 'includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-3"><li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li><li class="breadcrumb-item active">Join the Agency</li></ol></nav>
    <h1>Join <span style="color:var(--gold)">AfriAsante</span></h1>
    <p>Apply to join our roster and unlock access to professional opportunities across South Africa.</p>
  </div>
</section>

<section style="padding:5rem 0;">
  <div class="container">
    <div class="row justify-content-center">

      <!-- Left: Info -->
      <div class="col-lg-4 mb-5 mb-lg-0">
        <div class="fade-up">
          <span class="section-label">Why Apply</span>
          <h3 class="section-title mb-3">What You <span>Gain</span></h3>
          <div class="title-underline"></div>

          <?php
            $benefits = [
              ['icon'=>'bi-briefcase-fill', 'title'=>'Brand Partnerships', 'desc'=>'Get matched with brands that align with your niche and audience.'],
              ['icon'=>'bi-star-fill',       'title'=>'Increased Exposure', 'desc'=>'Gain visibility through AfriAsante campaigns across multiple platforms.'],
              ['icon'=>'bi-cash-stack',      'title'=>'Sponsorships', 'desc'=>'Access paid sponsorship and ambassadorship opportunities.'],
              ['icon'=>'bi-file-earmark-check-fill','title'=>'Professional Support','desc'=>'We handle contracts, negotiations and logistics so you can focus on your craft.'],
            ];
            foreach ($benefits as $b):
          ?>
          <div class="feature-block">
            <div class="feature-block-icon"><i class="bi <?= $b['icon'] ?>"></i></div>
            <div class="feature-block-text">
              <h5><?= $b['title'] ?></h5>
              <p><?= $b['desc'] ?></p>
            </div>
          </div>
          <?php endforeach; ?>

          <div class="mt-4 p-4 rounded-3" style="background:var(--light-rose);border-left:4px solid var(--primary);">
            <p style="font-size:.875rem;color:var(--charcoal);margin:0;line-height:1.7;">
              <i class="bi bi-info-circle-fill text-primary-brand me-2"></i>
              Applications are reviewed by the AfriAsante team. You will be contacted within 3–5 business days if your profile is a good fit.
            </p>
          </div>

          <!-- Steps -->
          <div class="mt-4">
            <h6 style="font-size:.8rem;letter-spacing:2px;text-transform:uppercase;color:var(--muted);margin-bottom:1rem;">How It Works</h6>
            <div class="row g-3">
              <?php
                $steps = [
                  ['num'=>'1','title'=>'Submit','desc'=>'Fill in the form with your details and photo.'],
                  ['num'=>'2','title'=>'Review','desc'=>'Our team reviews your application.'],
                  ['num'=>'3','title'=>'Onboard','desc'=>'Approved? Your profile goes live on our roster.'],
                  ['num'=>'4','title'=>'Get Booked','desc'=>'Brands start booking you for campaigns!'],
                ];
                foreach ($steps as $s):
              ?>
              <div class="col-6">
                <div class="apply-step-card">
                  <div class="apply-step-num"><?= $s['num'] ?></div>
                  <strong style="font-size:.88rem;"><?= $s['title'] ?></strong>
                  <p style="font-size:.78rem;color:var(--muted);margin:0;"><?= $s['desc'] ?></p>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Right: Form -->
      <div class="col-lg-8">
        <div class="contact-card fade-up">

          <?php if ($success): ?>
            <div class="text-center py-5">
              <div style="width:80px;height:80px;background:var(--light-rose);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;font-size:2rem;color:var(--primary);">
                <i class="bi bi-check-circle-fill"></i>
              </div>
              <h3>Application Submitted!</h3>
              <p class="text-muted" style="max-width:420px;margin:1rem auto;">Thank you for applying to join AfriAsante. Our team will review your profile and get back to you within 3–5 business days.</p>
              <a href="<?= SITE_URL ?>/talent.php" class="btn btn-primary-brand mt-3">Browse Our Talent</a>
            </div>
          <?php else: ?>

          <h4 style="margin-bottom:1.5rem;">Talent Application Form</h4>

          <?php if ($errors): ?>
            <div class="alert alert-danger mb-4">
              <strong>Please fix the following:</strong>
              <ul class="mb-0 mt-1">
                <?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="POST" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?><?= honeypot_field() ?>

            <!-- Personal Info -->
            <h6 class="mb-3" style="color:var(--primary);font-size:.8rem;letter-spacing:2px;text-transform:uppercase;border-bottom:1px solid var(--border);padding-bottom:.75rem;">Personal Information</h6>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="<?= e($_POST['name'] ?? '') ?>" data-only="letters" maxlength="150" autocomplete="name" title="Letters only" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                <input type="tel" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>" placeholder="e.g. 0712345678" data-only="digits" inputmode="numeric" maxlength="15" autocomplete="tel" title="Numbers only" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Main Category <span class="text-danger">*</span></label>
                <select name="category" class="form-select" required>
                  <option value="">Select your main category</option>
                  <?php foreach (getCategories() as $c): ?>
                    <option value="<?= $c ?>" <?= (($_POST['category'] ?? '') === $c) ? 'selected' : '' ?>><?= $c ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Influencer Tier</label>
                <select name="tier" class="form-select">
                  <option value="">Select your tier</option>
                  <?php foreach (getTiers() as $k => $t): ?>
                    <option value="<?= $k ?>" <?= (($_POST['tier'] ?? '') === $k) ? 'selected' : '' ?>><?= $t['label'] ?> — <?= $t['range'] ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Approx. Follower Count</label>
                <input type="number" name="follower_count" class="form-control" value="<?= (int)($_POST['follower_count'] ?? 0) ?>" placeholder="e.g. 15000" min="0">
              </div>
            </div>

            <!-- Bio -->
            <h6 class="mb-3" style="color:var(--primary);font-size:.8rem;letter-spacing:2px;text-transform:uppercase;border-bottom:1px solid var(--border);padding-bottom:.75rem;">About You</h6>
            <div class="mb-4">
              <label class="form-label">Short Bio <span class="text-danger">*</span></label>
              <textarea name="bio" class="form-control" rows="4" placeholder="Tell us about yourself, your experience and what makes you unique…" required><?= e($_POST['bio'] ?? '') ?></textarea>
              <div class="form-text">Minimum 50 words. This will appear on your public profile if approved.</div>
            </div>

            <div class="mb-4">
              <label class="form-label">Services You Offer</label>
              <input type="text" name="services" class="form-control" value="<?= e($_POST['services'] ?? '') ?>" placeholder="e.g. Brand Ambassador, MC, Voice-Over, Content Creation">
              <div class="form-text">Separate multiple services with commas.</div>
            </div>

            <!-- Social links -->
            <h6 class="mb-3" style="color:var(--primary);font-size:.8rem;letter-spacing:2px;text-transform:uppercase;border-bottom:1px solid var(--border);padding-bottom:.75rem;">Social Media Profiles</h6>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label"><i class="bi bi-instagram text-primary-brand me-1"></i> Instagram URL</label>
                <input type="url" name="instagram" class="form-control" value="<?= e($_POST['instagram'] ?? '') ?>" placeholder="https://instagram.com/yourhandle">
              </div>
              <div class="col-md-6">
                <label class="form-label"><i class="bi bi-tiktok text-primary-brand me-1"></i> TikTok URL</label>
                <input type="url" name="tiktok" class="form-control" value="<?= e($_POST['tiktok'] ?? '') ?>" placeholder="https://tiktok.com/@yourhandle">
              </div>
              <div class="col-md-6">
                <label class="form-label"><i class="bi bi-youtube text-primary-brand me-1"></i> YouTube URL</label>
                <input type="url" name="youtube" class="form-control" value="<?= e($_POST['youtube'] ?? '') ?>" placeholder="https://youtube.com/@yourchannel">
              </div>
              <div class="col-md-6">
                <label class="form-label"><i class="bi bi-twitter-x text-primary-brand me-1"></i> X / Twitter URL</label>
                <input type="url" name="twitter" class="form-control" value="<?= e($_POST['twitter'] ?? '') ?>" placeholder="https://x.com/yourhandle">
              </div>
            </div>

            <!-- Uploads -->
            <h6 class="mb-3" style="color:var(--primary);font-size:.8rem;letter-spacing:2px;text-transform:uppercase;border-bottom:1px solid var(--border);padding-bottom:.75rem;">Upload Files</h6>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label">Profile Photo <span class="text-danger">*</span></label>
                <input type="file" name="photo" id="photo_upload" class="form-control" accept="image/jpeg,image/png,image/webp">
                <div class="form-text">JPG, PNG or WEBP, max 5MB. Clear headshot preferred.</div>
                <img id="photo-preview" src="" alt="" style="display:none;width:80px;height:80px;object-fit:cover;border-radius:50%;margin-top:.75rem;border:3px solid var(--primary);">
              </div>
              <div class="col-md-6">
                <label class="form-label">CV / Portfolio <span class="text-muted">(optional)</span></label>
                <input type="file" name="cv" class="form-control" accept="application/pdf,image/jpeg,image/png">
                <div class="form-text">PDF, JPG or PNG, max 5MB.</div>
              </div>
            </div>

            <!-- Agreement -->
            <div class="form-check mb-4">
              <input class="form-check-input" type="checkbox" name="agree" id="agree" required>
              <label class="form-check-label" for="agree" style="font-size:.875rem;">
                I confirm that the information provided is accurate and I agree to AfriAsante's terms and conditions. I understand my application will be reviewed by the AfriAsante team. <span class="text-danger">*</span>
              </label>
            </div>

            <button type="submit" class="btn btn-primary-brand btn-lg w-100">
              <i class="bi bi-send-fill me-2"></i> Submit Application
            </button>

          </form>
          <?php endif; ?>

        </div>
      </div>

    </div>
  </div>
</section>

<div id="toast-container"></div>
<?php require_once 'includes/footer.php'; ?>
