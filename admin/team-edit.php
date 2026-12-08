<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$m  = $id ? dbFetchOne('SELECT * FROM team_members WHERE id = ?', [$id]) : null;
if ($id && !$m) { setFlash('error', 'Team member not found.'); header('Location: ' . SITE_URL . '/admin/team.php'); exit; }
$isEdit = (bool)$m;
$pageTitle = $isEdit ? 'Edit ' . $m['name'] : 'Add Team Member';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mb_substr(clean($_POST['name'] ?? ''), 0, 150);
    $role = mb_substr(clean($_POST['role'] ?? ''), 0, 150);
    $bio  = mb_substr(clean($_POST['bio'] ?? ''), 0, 2000);
    $home = isset($_POST['show_on_home']) ? 1 : 0;
    $sort = max(0, min(100000, (int)($_POST['sort_order'] ?? 0)));
    $status = oneOf($_POST['status'] ?? 'active', ['active', 'inactive'], 'active');
    if ($name === '') $errors[] = 'Name is required.';
    if ($role === '') $errors[] = 'Role is required.';

    $photo = $m['photo'] ?? null; $photoHome = $m['photo_home'] ?? null; $oldP = $photo; $oldH = $photoHome;
    $fresh = [];
    if (!$errors && !empty($_FILES['photo']['name'])) {
        $up = uploadFile($_FILES['photo'], 'team');
        if ($up) { $photo = $up; $fresh[] = $up; } else $errors[] = 'Photo upload failed. Use a JPG, PNG or WEBP under 5MB.';
    }
    if (!$errors && !empty($_FILES['photo_home']['name'])) {
        $up = uploadFile($_FILES['photo_home'], 'team');
        if ($up) { $photoHome = $up; $fresh[] = $up; } else $errors[] = 'Home page photo upload failed. Use a JPG, PNG or WEBP under 5MB.';
    }
    if (!$errors && isset($_POST['remove_photo_home']) && empty($_FILES['photo_home']['name'])) $photoHome = null;

    if (!$errors) {
        if ($isEdit) {
            dbExecute('UPDATE team_members SET name=?, role=?, bio=?, photo=?, photo_home=?, show_on_home=?, sort_order=?, status=? WHERE id=?', [$name, $role, $bio, $photo, $photoHome, $home, $sort, $status, $id]);
            foreach ([[$oldP, $photo], [$oldH, $photoHome]] as [$o, $n]) if ($o && $o !== $n && $o !== $photo && $o !== $photoHome) deleteUploadedFile($o);
        } else {
            dbInsert('INSERT INTO team_members (name, role, bio, photo, photo_home, show_on_home, sort_order, status) VALUES (?,?,?,?,?,?,?,?)', [$name, $role, $bio, $photo, $photoHome, $home, $sort, $status]);
        }
        setFlash('success', $name . ' saved.');
        header('Location: ' . SITE_URL . '/admin/team.php'); exit;
    }
    foreach ($fresh as $f) deleteUploadedFile($f);
    $m = array_merge($m ?? [], $_POST, ['photo' => $oldP, 'photo_home' => $oldH, 'show_on_home' => $home]);
}
$v = fn($k, $d = '') => e($m[$k] ?? $d);
require_once 'admin-header.php';
renderFlash();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h5 class="mb-0"><?= $isEdit ? 'Edit team member' : 'Add team member' ?></h5>
  <a href="<?= SITE_URL ?>/admin/team.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
</div>
<?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" enctype="multipart/form-data">
<?= csrf_field() ?><div class="row g-4">
  <div class="col-lg-8"><div class="admin-card"><div class="admin-card-body"><div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="m1">Name <span class="text-danger">*</span></label><input id="m1" name="name" class="form-control" value="<?= $v('name') ?>" maxlength="150" required></div>
    <div class="col-md-6"><label class="form-label" for="m2">Role <span class="text-danger">*</span></label><input id="m2" name="role" class="form-control" value="<?= $v('role') ?>" maxlength="150" required></div>
    <div class="col-12"><label class="form-label" for="m3">Bio</label><textarea id="m3" name="bio" class="form-control" rows="5" data-maxlen="2000"><?= $v('bio') ?></textarea></div>
  </div></div></div></div>
  <div class="col-lg-4">
    <div class="admin-card mb-4"><div class="admin-card-body">
      <label class="form-label" for="m4">Status</label>
      <select id="m4" name="status" class="form-select mb-3"><option value="active" <?= ($m['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active (visible)</option><option value="inactive" <?= ($m['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive (hidden)</option></select>
      <label class="form-label" for="m5">Display order</label><input id="m5" type="number" min="0" name="sort_order" class="form-control mb-3" value="<?= $v('sort_order', '0') ?>">
      <div class="form-check"><input class="form-check-input" type="checkbox" name="show_on_home" id="m6" value="1" <?= !empty($m['show_on_home']) ? 'checked' : '' ?>><label class="form-check-label" for="m6">Show on home page (founder section)</label></div>
      <button class="btn btn-primary-brand w-100 btn-lg mt-4" type="submit"><i class="bi bi-save me-2"></i> Save</button>
    </div></div>
    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">About page photo</h6></div><div class="admin-card-body text-center">
      <img id="tp1" class="admin-preview mb-3" src="<?= e(mediaUrl($m['photo'] ?? '')) ?>" alt="Preview">
      <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview="#tp1" aria-label="About page photo">
    </div></div>
    <div class="admin-card"><div class="admin-card-header"><h6 class="mb-0">Home page photo (optional)</h6></div><div class="admin-card-body text-center">
      <img id="tp2" class="admin-preview mb-3 <?= empty($m['photo_home']) ? 'd-none' : '' ?>" src="<?= e(mediaUrl($m['photo_home'] ?? '')) ?>" alt="Preview">
      <input type="file" name="photo_home" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview="#tp2" aria-label="Home page photo">
      <div class="form-text">If blank, the About page photo is used.</div>
      <?php if (!empty($m['photo_home'])): ?><div class="form-check mt-2 text-start"><input class="form-check-input" type="checkbox" name="remove_photo_home" id="m7" value="1"><label class="form-check-label" for="m7">Remove home page photo</label></div><?php endif; ?>
    </div></div>
  </div>
</div></form>
<?php require_once 'admin-footer.php'; ?>
