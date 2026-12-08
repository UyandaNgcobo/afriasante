<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();
$pageTitle = 'Site Settings';
$errors = [];

$textKeys = ['stat_1_num','stat_1_label','stat_2_num','stat_2_label','stat_3_num','stat_3_label','stat_4_num','stat_4_label',
             'contact_phone','contact_instagram_handle','contact_location'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['contact_email'] ?? ''));
    if ($email !== '' && !sanitiseEmail($email)) $errors[] = 'Enter a valid contact email address.';
    $ig  = cleanUrl($_POST['contact_instagram_url'] ?? '');
    $web = cleanUrl($_POST['contact_website'] ?? '');

    $imgs = [];
    foreach (['home_hero_image' => 'home page hero image', 'home_about_image' => 'home page About image', 'about_page_image' => 'About page image'] as $k => $label) {
        if (!$errors && !empty($_FILES[$k]['name'])) {
            $up = uploadFile($_FILES[$k], 'site');
            if ($up) $imgs[$k] = $up; else $errors[] = 'The ' . $label . ' could not be uploaded (JPG, PNG or WEBP under 5MB).';
        }
    }
    if (!$errors) {
        foreach ($textKeys as $k) saveSetting($k, mb_substr(clean($_POST[$k] ?? ''), 0, 200));
        saveSetting('contact_email', $email);
        saveSetting('contact_instagram_url', $ig);
        saveSetting('contact_website', $web);
        $brands = array_filter(array_map(fn($l) => mb_substr(clean($l), 0, 60), preg_split('/\R/', (string)($_POST['brands_list'] ?? ''))));
        saveSetting('brands_list', implode("\n", array_slice($brands, 0, 40)));
        foreach ($imgs as $k => $path) { $old = setting($k); saveSetting($k, $path); if ($old && $old !== $path && !in_array($old, [setting('home_hero_image'), setting('home_about_image'), setting('about_page_image')], true)) deleteUploadedFile($old); }
        setFlash('success', 'Site settings saved.');
        header('Location: ' . SITE_URL . '/admin/settings.php'); exit;
    }
    foreach ($imgs as $p) deleteUploadedFile($p);
}
$val = fn($k) => e($_POST[$k] ?? setting($k));
require_once 'admin-header.php';
renderFlash();
?>
<div class="mb-4"><h5 class="mb-1">Site Settings</h5><p class="text-muted small mb-0">Change the numbers, contact details and images used across the public website.</p></div>
<?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" enctype="multipart/form-data">
<?= csrf_field() ?><div class="row g-4">
  <div class="col-lg-7">
    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">Homepage statistics</h6></div><div class="admin-card-body"><div class="row g-3">
      <?php for ($i = 1; $i <= 4; $i++): ?>
        <div class="col-4 col-md-3"><label class="form-label" for="s<?= $i ?>n">Number <?= $i ?></label><input id="s<?= $i ?>n" class="form-control" name="stat_<?= $i ?>_num" value="<?= $val("stat_{$i}_num") ?>" maxlength="20" placeholder="10+"></div>
        <div class="col-8 col-md-3"><label class="form-label" for="s<?= $i ?>l">Label <?= $i ?></label><input id="s<?= $i ?>l" class="form-control" name="stat_<?= $i ?>_label" value="<?= $val("stat_{$i}_label") ?>" maxlength="60"></div>
      <?php endfor; ?>
      <div class="form-text">Leave a number blank to hide that statistic.</div>
    </div></div></div>

    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">Brands we have worked with</h6></div><div class="admin-card-body">
      <textarea class="form-control" name="brands_list" rows="7" aria-label="Brands, one per line"><?= e($_POST['brands_list'] ?? setting('brands_list')) ?></textarea>
      <div class="form-text">One brand per line. Shown in the scrolling strip on the home and about pages.</div>
    </div></div>

    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">Contact details</h6></div><div class="admin-card-body"><div class="row g-3">
      <div class="col-md-6"><label class="form-label" for="c1">Phone / WhatsApp (display)</label><input id="c1" class="form-control" name="contact_phone" value="<?= $val('contact_phone') ?>" maxlength="30"><div class="form-text">The WhatsApp booking number itself is set in <code>includes/config.local.php</code>.</div></div>
      <div class="col-md-6"><label class="form-label" for="c2">Email</label><input id="c2" type="email" class="form-control" name="contact_email" value="<?= $val('contact_email') ?>" maxlength="180"></div>
      <div class="col-md-6"><label class="form-label" for="c3">Instagram link</label><input id="c3" class="form-control" name="contact_instagram_url" value="<?= $val('contact_instagram_url') ?>" maxlength="255"></div>
      <div class="col-md-6"><label class="form-label" for="c4">Instagram handle</label><input id="c4" class="form-control" name="contact_instagram_handle" value="<?= $val('contact_instagram_handle') ?>" maxlength="60"></div>
      <div class="col-md-6"><label class="form-label" for="c5">Website</label><input id="c5" class="form-control" name="contact_website" value="<?= $val('contact_website') ?>" maxlength="255"></div>
      <div class="col-md-6"><label class="form-label" for="c6">Location</label><input id="c6" class="form-control" name="contact_location" value="<?= $val('contact_location') ?>" maxlength="120"></div>
    </div></div></div>
  </div>
  <div class="col-lg-5">
    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">Home page hero image</h6></div><div class="admin-card-body text-center">
      <img id="hh" class="admin-preview mb-3" src="<?= e(mediaUrl(setting('home_hero_image'))) ?>" alt="Current image">
      <input type="file" name="home_hero_image" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview="#hh" aria-label="Home page hero image">
      <div class="form-text">The large photo beside the main heading. A portrait photo works best.</div>
    </div></div>
    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">Home page &ldquo;About&rdquo; image</h6></div><div class="admin-card-body text-center">
      <img id="hi" class="admin-preview mb-3" src="<?= e(mediaUrl(setting('home_about_image'))) ?>" alt="Current image">
      <input type="file" name="home_about_image" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview="#hi" aria-label="Home page About image">
    </div></div>
    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">About page image</h6></div><div class="admin-card-body text-center">
      <img id="ai" class="admin-preview mb-3" src="<?= e(mediaUrl(setting('about_page_image'))) ?>" alt="Current image">
      <input type="file" name="about_page_image" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview="#ai" aria-label="About page image">
    </div></div>
    <button class="btn btn-primary-brand btn-lg w-100" type="submit"><i class="bi bi-save me-2"></i> Save Settings</button>
  </div>
</div></form>
<?php require_once 'admin-footer.php'; ?>
