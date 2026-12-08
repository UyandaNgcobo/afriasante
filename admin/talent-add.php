<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$pageTitle = 'Add Talent';
$errors    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = clean($_POST['name']         ?? '');
    $email     = clean($_POST['email']        ?? '');
    if ($email !== '' && !sanitiseEmail($email)) $errors[] = 'Enter a valid email address or leave it blank.';
    $phone     = clean($_POST['phone']        ?? '');
    $category  = clean($_POST['category']     ?? '');
    $tier      = oneOf($_POST['tier'] ?? '', array_keys(getTiers()), 'micro');
    $bio       = clean($_POST['bio']          ?? '');
    $services  = clean($_POST['services']     ?? '');
    $achievements = clean($_POST['achievements'] ?? '');
    $instagram = cleanUrl($_POST['instagram'] ?? '');
    $tiktok    = cleanUrl($_POST['tiktok'] ?? '');
    $youtube   = cleanUrl($_POST['youtube'] ?? '');
    $twitter   = cleanUrl($_POST['twitter'] ?? '');
    $portfolio = cleanUrl($_POST['portfolio_url'] ?? '');
    $followers = max(0, min(2000000000, (int)($_POST['follower_count'] ?? 0)));
    $status    = oneOf($_POST['status'] ?? 'active', ['active','inactive'], 'active');
    $featured  = isset($_POST['is_featured']) ? 1 : 0;

    if (!$name)     $errors[] = 'Full name is required.';
    if (!$category) $errors[] = 'Category is required.';
    if (!$bio)      $errors[] = 'Bio is required.';
    if (!in_array($category, getCategories(), true)) $errors[] = 'Choose a category from the list.';

    $photoPath = '';
    if (!empty($_FILES['photo']['name'])) {
        $up = uploadFile($_FILES['photo'], 'talent');
        if ($up) $photoPath = $up;
        else $errors[] = 'Photo upload failed. Use JPG/PNG/WEBP under 5MB.';
    }

    if (!$errors) {
        $id = dbInsert(
            "INSERT INTO talent (name, email, phone, category, tier, bio, services, achievements, instagram, tiktok, youtube, twitter, portfolio_url, follower_count, photo, status, is_featured, created_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())",
            [$name,$email,$phone,$category,$tier,$bio,$services,$achievements,$instagram,$tiktok,$youtube,$twitter,$portfolio,$followers,$photoPath,$status,$featured]
        );
        if ($id) {
            setFlash('success', "\"$name\" added to the roster successfully!");
            header('Location: ' . SITE_URL . '/admin/talent.php'); exit;
        } else {
            $errors[] = 'Database error. Please try again.';
        }
    }
}

require_once 'admin-header.php';
?>

<?php renderFlash(); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h5 class="mb-0">Add New Talent</h5>
  <a href="<?= SITE_URL ?>/admin/talent.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back to Roster</a>
</div>

<?php if ($errors): ?>
  <div class="alert alert-danger mb-4">
    <strong>Please fix the following:</strong>
    <ul class="mb-0 mt-1"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="row g-4">

  <!-- Left col -->
  <div class="col-lg-8">

    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Personal Information</h6></div>
      <div class="admin-card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="<?= e($_POST['name'] ?? '') ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Follower Count</label>
            <input type="number" name="follower_count" class="form-control" value="<?= (int)($_POST['follower_count'] ?? 0) ?>" min="0">
          </div>
        </div>
      </div>
    </div>

    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Profile Details</h6></div>
      <div class="admin-card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Category <span class="text-danger">*</span></label>
            <select name="category" class="form-select" required>
              <option value="">Select category</option>
              <?php foreach (getCategories() as $c): ?><option value="<?= e($c) ?>" <?= (($_POST['category']??'') === $c)?'selected':'' ?>><?= e($c) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Influencer Tier</label>
            <select name="tier" class="form-select">
              <option value="">Select tier</option>
              <?php foreach (getTiers() as $k=>$t): ?><option value="<?= e($k) ?>" <?= (($_POST['tier']??'') === $k)?'selected':'' ?>><?= e($t['label']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label">Bio <span class="text-danger">*</span></label>
            <textarea name="bio" class="form-control" rows="4" required><?= e($_POST['bio'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label">Services Offered <span class="text-muted small">(comma-separated)</span></label>
            <input type="text" name="services" class="form-control" value="<?= e($_POST['services'] ?? '') ?>" placeholder="e.g. Brand Ambassador, MC, Voice-Over">
          </div>
          <div class="col-12">
            <label class="form-label">Key Highlights / Achievements <span class="text-muted small">(one per line)</span></label>
            <textarea name="achievements" class="form-control" rows="4" placeholder="e.g. 10 years acting experience&#10;Brand ambassador for XYZ&#10;Award-winning voice artist"><?= e($_POST['achievements'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label">Portfolio / Showreel URL</label>
            <input type="url" name="portfolio_url" class="form-control" value="<?= e($_POST['portfolio_url'] ?? '') ?>" placeholder="https://...">
          </div>
        </div>
      </div>
    </div>

    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Social Media Links</h6></div>
      <div class="admin-card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label"><i class="bi bi-instagram text-primary-brand me-1"></i> Instagram</label>
            <input type="url" name="instagram" class="form-control" value="<?= e($_POST['instagram'] ?? '') ?>" placeholder="https://instagram.com/handle">
          </div>
          <div class="col-md-6">
            <label class="form-label"><i class="bi bi-tiktok text-primary-brand me-1"></i> TikTok</label>
            <input type="url" name="tiktok" class="form-control" value="<?= e($_POST['tiktok'] ?? '') ?>" placeholder="https://tiktok.com/@handle">
          </div>
          <div class="col-md-6">
            <label class="form-label"><i class="bi bi-youtube text-primary-brand me-1"></i> YouTube</label>
            <input type="url" name="youtube" class="form-control" value="<?= e($_POST['youtube'] ?? '') ?>" placeholder="https://youtube.com/@channel">
          </div>
          <div class="col-md-6">
            <label class="form-label"><i class="bi bi-twitter-x text-primary-brand me-1"></i> X / Twitter</label>
            <input type="url" name="twitter" class="form-control" value="<?= e($_POST['twitter'] ?? '') ?>" placeholder="https://x.com/handle">
          </div>
        </div>
      </div>
    </div>

  </div>

  <!-- Right col -->
  <div class="col-lg-4">

    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Profile Photo</h6></div>
      <div class="admin-card-body text-center">
        <img id="photo-preview" src="<?= e(mediaUrl('')) ?>" alt=""
             style="width:160px;height:160px;object-fit:cover;border-radius:50%;border:3px solid var(--border);margin-bottom:1rem;">
        <input type="file" name="photo" id="photo_upload" class="form-control" accept="image/jpeg,image/png,image/webp">
        <div class="form-text mt-2">JPG, PNG or WEBP — max 5MB. Clear headshot preferred.</div>
      </div>
    </div>

    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Settings</h6></div>
      <div class="admin-card-body">
        <div class="mb-3">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="active"   <?= (($_POST['status']??'active') === 'active')  ?'selected':'' ?>>Active (visible on site)</option>
            <option value="inactive" <?= (($_POST['status']??'') === 'inactive') ?'selected':'' ?>>Inactive (hidden)</option>
          </select>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" <?= isset($_POST['is_featured'])?'checked':'' ?>>
          <label class="form-check-label" for="is_featured">
            <i class="bi bi-star-fill text-warning me-1"></i> Feature on homepage
          </label>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary-brand w-100 btn-lg">
      <i class="bi bi-person-plus-fill me-2"></i> Add to Roster
    </button>
    <a href="<?= SITE_URL ?>/admin/talent.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>

  </div>
</div>
</form>

<?php require_once 'admin-footer.php'; ?>
