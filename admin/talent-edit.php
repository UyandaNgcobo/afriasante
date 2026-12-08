<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$id     = (int)($_GET['id'] ?? 0);
$talent = dbFetchOne("SELECT * FROM talent WHERE id = ?", [$id], 'i');
if (!$talent) { setFlash('error','Talent not found.'); header('Location: ' . SITE_URL . '/admin/talent.php'); exit; }

$pageTitle = 'Edit: ' . $talent['name'];
$errors    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name         = clean($_POST['name']         ?? '');
    $email        = clean($_POST['email']        ?? '');
    if ($email !== '' && !sanitiseEmail($email)) $errors[] = 'Enter a valid email address or leave it blank.';
    $phone        = clean($_POST['phone']        ?? '');
    $category     = clean($_POST['category']     ?? '');
    $tier         = oneOf($_POST['tier'] ?? '', array_keys(getTiers()), 'micro');
    $bio          = clean($_POST['bio']          ?? '');
    $services     = clean($_POST['services']     ?? '');
    $achievements = clean($_POST['achievements'] ?? '');
    $instagram    = cleanUrl($_POST['instagram'] ?? '');
    $tiktok       = cleanUrl($_POST['tiktok'] ?? '');
    $youtube      = cleanUrl($_POST['youtube'] ?? '');
    $twitter      = cleanUrl($_POST['twitter'] ?? '');
    $portfolio    = cleanUrl($_POST['portfolio_url'] ?? '');
    $followers    = max(0, min(2000000000, (int)($_POST['follower_count'] ?? 0)));
    $status       = oneOf($_POST['status'] ?? 'active', ['active','inactive'], 'active');
    $featured     = isset($_POST['is_featured']) ? 1 : 0;

    if (!$name)     $errors[] = 'Full name is required.';
    if (!$category) $errors[] = 'Category is required.';
    if (!$bio)      $errors[] = 'Bio is required.';
    if (!in_array($category, getCategories(), true)) $errors[] = 'Choose a category from the list.';

    $photoPath = $talent['photo'];
    $oldPhoto  = $talent['photo'];
    if (!empty($_FILES['photo']['name'])) {
        $up = uploadFile($_FILES['photo'], 'talent');
        if ($up) {
            $photoPath = $up;
        } else {
            $errors[] = 'Photo upload failed. Use JPG/PNG/WEBP under 5MB.';
        }
    }

    if (!$errors) {
        dbExecute(
            "UPDATE talent SET name=?,email=?,phone=?,category=?,tier=?,bio=?,services=?,achievements=?,instagram=?,tiktok=?,youtube=?,twitter=?,portfolio_url=?,follower_count=?,photo=?,status=?,is_featured=? WHERE id=?",
            [$name,$email,$phone,$category,$tier,$bio,$services,$achievements,$instagram,$tiktok,$youtube,$twitter,$portfolio,$followers,$photoPath,$status,$featured,$id]
        );
        if ($photoPath !== $oldPhoto) deleteUploadedFile($oldPhoto);
        setFlash('success', "\"$name\" updated successfully.");
        header('Location: ' . SITE_URL . '/admin/talent.php'); exit;
    }

    // Merge post data back so form repopulates
    $talent = array_merge($talent, $_POST);
}

require_once 'admin-header.php';
?>

<?php renderFlash(); ?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h5 class="mb-0">Edit Talent — <?= e($talent['name']) ?></h5>
  <div class="d-flex gap-2">
    <a href="<?= SITE_URL ?>/talent-profile.php?id=<?= $id ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye me-1"></i> Preview</a>
    <a href="<?= SITE_URL ?>/admin/talent.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>
</div>

<?php if ($errors): ?>
  <div class="alert alert-danger mb-4">
    <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="row g-4">

  <div class="col-lg-8">

    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Personal Information</h6></div>
      <div class="admin-card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="<?= e($talent['name']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= e($talent['email'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input type="tel" name="phone" class="form-control" value="<?= e($talent['phone'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Follower Count</label>
            <input type="number" name="follower_count" class="form-control" value="<?= (int)($talent['follower_count'] ?? 0) ?>" min="0">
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
              <?php foreach (getCategories() as $c): ?><option value="<?= e($c) ?>" <?= ($talent['category']===$c)?'selected':'' ?>><?= e($c) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Tier</label>
            <select name="tier" class="form-select">
              <option value="">Select tier</option>
              <?php foreach (getTiers() as $k=>$t): ?><option value="<?= e($k) ?>" <?= ($talent['tier']===$k)?'selected':'' ?>><?= e($t['label']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label">Bio <span class="text-danger">*</span></label>
            <textarea name="bio" class="form-control" rows="4" required><?= e($talent['bio']) ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label">Services Offered</label>
            <input type="text" name="services" class="form-control" value="<?= e($talent['services'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="form-label">Key Highlights (one per line)</label>
            <textarea name="achievements" class="form-control" rows="4"><?= e($talent['achievements'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label">Portfolio URL</label>
            <input type="url" name="portfolio_url" class="form-control" value="<?= e($talent['portfolio_url'] ?? '') ?>">
          </div>
        </div>
      </div>
    </div>

    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Social Media</h6></div>
      <div class="admin-card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label"><i class="bi bi-instagram text-primary-brand me-1"></i> Instagram</label>
            <input type="url" name="instagram" class="form-control" value="<?= e($talent['instagram'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label"><i class="bi bi-tiktok text-primary-brand me-1"></i> TikTok</label>
            <input type="url" name="tiktok" class="form-control" value="<?= e($talent['tiktok'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label"><i class="bi bi-youtube text-primary-brand me-1"></i> YouTube</label>
            <input type="url" name="youtube" class="form-control" value="<?= e($talent['youtube'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label"><i class="bi bi-twitter-x text-primary-brand me-1"></i> X / Twitter</label>
            <input type="url" name="twitter" class="form-control" value="<?= e($talent['twitter'] ?? '') ?>">
          </div>
        </div>
      </div>
    </div>

  </div>

  <div class="col-lg-4">

    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Profile Photo</h6></div>
      <div class="admin-card-body text-center">
        <img id="photo-preview"
             src="<?= e(mediaUrl($talent['photo'] ?? '')) ?>"
             alt="" style="width:160px;height:160px;object-fit:cover;border-radius:50%;border:3px solid var(--border);margin-bottom:1rem;">
        <input type="file" name="photo" id="photo_upload" class="form-control" accept="image/jpeg,image/png,image/webp">
        <div class="form-text mt-2">Upload a new photo to replace the current one.</div>
      </div>
    </div>

    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Settings</h6></div>
      <div class="admin-card-body">
        <div class="mb-3">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="active"   <?= ($talent['status']==='active')  ?'selected':'' ?>>Active</option>
            <option value="inactive" <?= ($talent['status']==='inactive')?'selected':'' ?>>Inactive</option>
          </select>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" <?= $talent['is_featured'] ? 'checked' : '' ?>>
          <label class="form-check-label" for="is_featured"><i class="bi bi-star-fill text-warning me-1"></i> Feature on homepage</label>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary-brand w-100 btn-lg">
      <i class="bi bi-save-fill me-2"></i> Save Changes
    </button>
    <a href="<?= SITE_URL ?>/admin/talent.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>

  </div>
</div>
</form>

<?php require_once 'admin-footer.php'; ?>
