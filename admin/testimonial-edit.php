<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

// Admins cannot write or change what a visitor said: this page only shows the testimonial
// and lets the admin manage its photo, visibility, featured flag and display order.
$id = (int)($_GET['id'] ?? 0);
$t  = $id ? dbFetchOne('SELECT t.*, c.title AS campaign_title FROM testimonials t LEFT JOIN campaigns c ON c.id = t.campaign_id WHERE t.id = ?', [$id]) : null;
if (!$t) { setFlash('error', 'Testimonial not found.'); header('Location: ' . SITE_URL . '/admin/testimonials.php'); exit; }
$pageTitle = 'View testimonial';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = oneOf($_POST['status'] ?? $t['status'], ['pending', 'published', 'rejected'], $t['status']);
    $feat   = isset($_POST['is_featured']) ? 1 : 0;
    $sort   = max(0, min(100000, (int)($_POST['sort_order'] ?? 0)));

    $photo = $t['photo'] ?? null; $old = $photo;
    if (!empty($_FILES['photo']['name'])) {
        $up = uploadFile($_FILES['photo'], 'testimonials');
        if ($up) $photo = $up; else $errors[] = 'Photo upload failed. Use a JPG, PNG or WEBP under 5MB.';
    } elseif (isset($_POST['remove_photo'])) {
        $photo = null;
    }

    if (!$errors) {
        dbExecute('UPDATE testimonials SET photo=?, is_featured=?, status=?, sort_order=? WHERE id=?', [$photo, $feat, $status, $sort, $id]);
        if ($old && $old !== $photo) deleteUploadedFile($old);
        setFlash('success', 'Testimonial from ' . $t['author_name'] . ' updated.');
        header('Location: ' . SITE_URL . '/admin/testimonials.php'); exit;
    }
    if ($photo !== $old) deleteUploadedFile($photo);
    $t['status'] = $status; $t['is_featured'] = $feat; $t['sort_order'] = $sort;
}
require_once 'admin-header.php';
renderFlash();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h5 class="mb-0">Testimonial from <?= e($t['author_name']) ?></h5>
  <a href="<?= SITE_URL ?>/admin/testimonials.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
</div>
<?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="alert alert-info">Testimonials are written by visitors, so the wording can&rsquo;t be edited here. You can accept or reject it, add a photo, feature it and set its display order.</div>

<form method="POST" enctype="multipart/form-data">
<?= csrf_field() ?><div class="row g-4">
  <div class="col-lg-8"><div class="admin-card"><div class="admin-card-body">
    <div class="row g-3">
      <div class="col-md-6"><div class="text-muted small">Name</div><div style="font-weight:600;"><?= e($t['author_name']) ?></div></div>
      <div class="col-md-6"><div class="text-muted small">Role</div><div><?= e($t['author_role'] ?: '—') ?></div></div>
      <div class="col-md-6"><div class="text-muted small">Company / brand</div><div><?= e($t['company'] ?: '—') ?></div></div>
      <div class="col-md-6"><div class="text-muted small">Campaign</div><div><?= e($t['campaign_title'] ?: '—') ?></div></div>
      <div class="col-md-6"><div class="text-muted small">Email (never shown publicly)</div><div><?php if (!empty($t['email'])): ?><a href="mailto:<?= e($t['email']) ?>"><?= e($t['email']) ?></a><?php else: ?>—<?php endif; ?></div></div>
      <div class="col-md-3"><div class="text-muted small">Rating</div><div><?= renderStars((int)$t['rating']) ?></div></div>
      <div class="col-md-3"><div class="text-muted small">Source</div><div><?= e(ucfirst($t['source'])) ?></div></div>
      <div class="col-12"><div class="text-muted small mb-1">Testimonial</div><div style="white-space:pre-wrap;line-height:1.7;background:var(--off-white,#f8f8f8);border-radius:10px;padding:1rem;"><?= e($t['quote']) ?></div></div>
    </div>
  </div></div></div>
  <div class="col-lg-4">
    <div class="admin-card mb-4"><div class="admin-card-body">
      <label class="form-label" for="b1">Visibility</label>
      <select id="b1" name="status" class="form-select mb-3"><?php foreach (['published' => 'Accepted (visible on website)', 'pending' => 'Pending review (hidden)', 'rejected' => 'Rejected (hidden)'] as $k => $l): ?><option value="<?= e($k) ?>" <?= $t['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_featured" id="b3" value="1" <?= !empty($t['is_featured']) ? 'checked' : '' ?>><label class="form-check-label" for="b3">Featured (spotlight, shown first)</label></div>
      <label class="form-label" for="b4">Display order</label><input id="b4" type="number" min="0" class="form-control" name="sort_order" value="<?= e((string)($t['sort_order'] ?? 0)) ?>">
      <button class="btn btn-primary-brand w-100 btn-lg mt-4" type="submit"><i class="bi bi-save me-2"></i> Save</button>
    </div></div>
    <div class="admin-card"><div class="admin-card-header"><h6 class="mb-0">Photo (optional)</h6></div><div class="admin-card-body text-center">
      <img id="ph-prev" class="admin-preview mb-3 <?= empty($t['photo']) ? 'd-none' : '' ?>" src="<?= e(mediaUrl($t['photo'] ?? '')) ?>" alt="Preview">
      <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview="#ph-prev" aria-label="Photo">
      <?php if (!empty($t['photo'])): ?><div class="form-check mt-2 text-start"><input class="form-check-input" type="checkbox" name="remove_photo" id="b5" value="1"><label class="form-check-label" for="b5">Remove current photo</label></div><?php endif; ?>
    </div></div>
  </div>
</div></form>
<?php require_once 'admin-footer.php'; ?>
