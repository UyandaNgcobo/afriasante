<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$id   = (int)($_GET['id'] ?? 0);
$c    = $id ? dbFetchOne('SELECT * FROM campaigns WHERE id = ?', [$id]) : null;
if ($id && !$c) { setFlash('error', 'Campaign not found.'); header('Location: ' . SITE_URL . '/admin/campaigns.php'); exit; }
$isEdit = (bool)$c;
$pageTitle = $isEdit ? 'Edit: ' . $c['title'] : 'Add Campaign';
$errors = [];

$allTalent = dbFetchAll("SELECT id, name, category FROM talent WHERE status='active' ORDER BY name");
$selected  = $isEdit ? array_map('intval', array_column(dbFetchAll('SELECT talent_id FROM campaign_talent WHERE campaign_id = ?', [$id]), 'talent_id')) : [];
$gallery   = $isEdit ? dbFetchAll('SELECT * FROM campaign_images WHERE campaign_id = ? ORDER BY sort_order, id', [$id]) : [];
$types     = array_column(dbFetchAll("SELECT DISTINCT campaign_type FROM campaigns WHERE campaign_type <> '' ORDER BY campaign_type"), 'campaign_type');
$suggested = ['Brand Campaign', 'Brand Ambassadorship', 'Influencer Marketing', 'Social Media Campaign', 'Beauty Campaign', 'Sports Campaign', 'Event Activation', 'Book Launch', 'Brand Partnership', 'Voice-Over Campaign'];
$types     = array_values(array_unique(array_merge($types, $suggested)));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Remove one gallery image (submit button inside the same form)
    if (isset($_POST['delete_image']) && $isEdit) {
        $g = dbFetchOne('SELECT * FROM campaign_images WHERE id = ? AND campaign_id = ?', [(int)$_POST['delete_image'], $id]);
        if ($g) { deleteUploadedFile($g['image']); dbExecute('DELETE FROM campaign_images WHERE id = ?', [$g['id']]); setFlash('success', 'Image removed.'); }
        header('Location: ' . SITE_URL . '/admin/campaign-edit.php?id=' . $id); exit;
    }

    $title    = mb_substr(clean($_POST['title'] ?? ''), 0, 180);
    $client   = mb_substr(clean($_POST['client_name'] ?? ''), 0, 180);
    $type     = mb_substr(clean($_POST['campaign_type'] ?? ''), 0, 100);
    $nature   = mb_substr(clean($_POST['nature'] ?? ''), 0, 255);
    $summary  = mb_substr(clean($_POST['summary'] ?? ''), 0, 400);
    $desc     = mb_substr(clean($_POST['description'] ?? ''), 0, 10000);
    $objective= mb_substr(clean($_POST['objective'] ?? ''), 0, 400);
    $results  = mb_substr(clean($_POST['results'] ?? ''), 0, 5000);
    $tlabel   = mb_substr(clean($_POST['timeline_label'] ?? ''), 0, 120);
    $start    = clean($_POST['start_date'] ?? '');
    $end      = clean($_POST['end_date'] ?? '');
    $ongoing  = isset($_POST['is_ongoing']) ? 1 : 0;
    $location = mb_substr(clean($_POST['location'] ?? ''), 0, 150);
    $names    = mb_substr(clean($_POST['talent_names'] ?? ''), 0, 1000);
    $ext      = cleanUrl($_POST['external_url'] ?? '');
    $featured = isset($_POST['is_featured']) ? 1 : 0;
    $status   = oneOf($_POST['status'] ?? 'draft', ['draft', 'published'], 'draft');
    $sort     = max(0, min(100000, (int)($_POST['sort_order'] ?? 0)));
    $picked   = array_values(array_unique(array_map('intval', (array)($_POST['talent_ids'] ?? []))));
    $picked   = array_values(array_intersect($picked, array_map(fn($t) => (int)$t['id'], $allTalent)));

    $validDate = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : null;
    $startD = $validDate($start); $endD = $validDate($end);
    if ($start !== '' && !$startD) $errors[] = 'Start date is not valid.';
    if ($end !== ''   && !$endD)   $errors[] = 'End date is not valid.';
    if ($startD && $endD && $endD < $startD) $errors[] = 'The end date cannot be before the start date.';
    if ($ongoing) $endD = null;

    if ($title === '')  $errors[] = 'Campaign title is required.';
    if ($client === '') $errors[] = 'Brand / client name is required.';
    if ($status === 'published' && $summary === '' && $desc === '') $errors[] = 'Add a short summary or description before publishing.';

    $cover = $c['cover_image'] ?? null; $oldCover = $cover;
    if (!$errors && !empty($_FILES['cover_image']['name'])) {
        $up = uploadFile($_FILES['cover_image'], 'campaigns');
        if ($up) $cover = $up; else $errors[] = 'Cover image upload failed. Use a JPG, PNG or WEBP under 5MB.';
    }
    if (isset($_POST['remove_cover']) && !$errors && empty($_FILES['cover_image']['name'])) $cover = null;

    $newImages = [];
    if (!$errors) {
        foreach (array_slice(normaliseFiles($_FILES['gallery'] ?? []), 0, 12) as $f) {
            $up = uploadFile($f, 'campaigns');
            if ($up) $newImages[] = $up; else $errors[] = 'Gallery image "' . e($f['name']) . '" could not be uploaded (JPG, PNG or WEBP under 5MB).';
        }
    }

    if (!$errors) {
        $slug = $isEdit ? $c['slug'] : afUniqueSlug('campaigns', $title);
        if ($isEdit && trim((string)($_POST['slug'] ?? '')) !== '' && $_POST['slug'] !== $c['slug']) $slug = afUniqueSlug('campaigns', clean($_POST['slug']), $id);
        $vals = [$title, $slug, $client, $type, $nature, $summary, $desc, $objective, $results, $tlabel, $startD, $endD, $ongoing, $location, $names, $cover, $ext, $featured, $status, $sort];
        try {
            $savedId = dbTransaction(function () use ($isEdit, $id, $vals, $picked, $newImages) {
                if ($isEdit) {
                    dbExecute('UPDATE campaigns SET title=?, slug=?, client_name=?, campaign_type=?, nature=?, summary=?, description=?, objective=?, results=?, timeline_label=?, start_date=?, end_date=?, is_ongoing=?, location=?, talent_names=?, cover_image=?, external_url=?, is_featured=?, status=?, sort_order=? WHERE id=?', array_merge($vals, [$id]));
                    $cid = $id;
                } else {
                    $cid = dbInsert('INSERT INTO campaigns (title, slug, client_name, campaign_type, nature, summary, description, objective, results, timeline_label, start_date, end_date, is_ongoing, location, talent_names, cover_image, external_url, is_featured, status, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $vals);
                }
                dbExecute('DELETE FROM campaign_talent WHERE campaign_id = ?', [$cid]);
                foreach ($picked as $i => $tid) dbExecute('INSERT INTO campaign_talent (campaign_id, talent_id, sort_order) VALUES (?,?,?)', [$cid, $tid, $i]);
                $max = (int)dbValue('SELECT COALESCE(MAX(sort_order),0) FROM campaign_images WHERE campaign_id = ?', [$cid], 0);
                foreach ($newImages as $img) dbExecute('INSERT INTO campaign_images (campaign_id, image, sort_order) VALUES (?,?,?)', [$cid, $img, ++$max]);
                return $cid;
            });
            if ($isEdit && $oldCover && $oldCover !== $cover) deleteUploadedFile($oldCover);
            // update captions for existing gallery images
            foreach ((array)($_POST['caption'] ?? []) as $gid => $cap) dbExecute('UPDATE campaign_images SET caption = ? WHERE id = ? AND campaign_id = ?', [mb_substr(clean($cap), 0, 200), (int)$gid, $savedId]);
            setFlash('success', 'Campaign "' . $title . '" ' . ($isEdit ? 'updated' : 'created') . ($status === 'published' ? ' and live on the website.' : ' as a draft.'));
            header('Location: ' . SITE_URL . '/admin/campaigns.php'); exit;
        } catch (Throwable $ex) {
            error_log('campaign save failed: ' . $ex->getMessage());
            foreach ($newImages as $img) deleteUploadedFile($img);
            if ($cover !== $oldCover) deleteUploadedFile($cover);
            $errors[] = 'The campaign could not be saved. Please try again.';
        }
    } else {
        // uploaded-but-unsaved files must not be left behind
        foreach ($newImages as $img) deleteUploadedFile($img);
        if (isset($cover) && $cover !== $oldCover) deleteUploadedFile($cover);
    }
    // repopulate the form from what was posted
    $c = array_merge($c ?? [], $_POST, ['cover_image' => $oldCover, 'is_ongoing' => $ongoing, 'is_featured' => $featured, 'slug' => $c['slug'] ?? '']);
    $selected = $picked;
}
$v = fn($k, $d = '') => e($c[$k] ?? $d);

require_once 'admin-header.php';
renderFlash();
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h5 class="mb-0"><?= $isEdit ? 'Edit Campaign' : 'Add Campaign' ?></h5>
  <a href="<?= SITE_URL ?>/admin/campaigns.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back to Campaigns</a>
</div>

<?php if ($errors): ?>
  <div class="alert alert-danger" role="alert"><strong>Please fix the following:</strong><ul class="mb-0 mt-1"><?php foreach ($errors as $er): ?><li><?= $er ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="row g-4">
  <div class="col-lg-8">

    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">Campaign details</h6></div><div class="admin-card-body"><div class="row g-3">
      <div class="col-12"><label class="form-label" for="f_title">Campaign title <span class="text-danger">*</span></label>
        <input id="f_title" name="title" class="form-control" value="<?= $v('title') ?>" maxlength="180" required><div class="form-text">Shown as the card heading, e.g. "Heineken 0.0 Campaign".</div></div>
      <div class="col-md-6"><label class="form-label" for="f_client">Brand / client <span class="text-danger">*</span></label>
        <input id="f_client" name="client_name" class="form-control" value="<?= $v('client_name') ?>" maxlength="180" required></div>
      <div class="col-md-6"><label class="form-label" for="f_type">Campaign type</label>
        <input id="f_type" name="campaign_type" class="form-control" list="typeList" value="<?= $v('campaign_type') ?>" maxlength="100" placeholder="e.g. Brand Campaign">
        <datalist id="typeList"><?php foreach ($types as $t): ?><option value="<?= e($t) ?>"><?php endforeach; ?></datalist>
        <div class="form-text">Used for the type filter on the website. Pick an existing one to keep filters tidy.</div></div>
      <div class="col-md-6"><label class="form-label" for="f_nature">Nature of the campaign</label>
        <input id="f_nature" name="nature" class="form-control" value="<?= $v('nature') ?>" maxlength="255" placeholder="e.g. 3yrs Brand Ambassadorship"></div>
      <div class="col-md-6"><label class="form-label" for="f_obj">Objective</label>
        <input id="f_obj" name="objective" class="form-control" value="<?= $v('objective') ?>" maxlength="400" placeholder="e.g. Jackpot tickets promotion"></div>
      <div class="col-12"><label class="form-label" for="f_sum">Short summary (card text)</label>
        <textarea id="f_sum" name="summary" class="form-control" rows="2" data-maxlen="400"><?= $v('summary') ?></textarea></div>
      <div class="col-12"><label class="form-label" for="f_desc">Full description</label>
        <textarea id="f_desc" name="description" class="form-control" rows="6"><?= $v('description') ?></textarea><div class="form-text">Shown on the campaign page. Line breaks are kept.</div></div>
      <div class="col-12"><label class="form-label" for="f_res">Results (optional)</label>
        <textarea id="f_res" name="results" class="form-control" rows="3" placeholder="One result per line"><?= $v('results') ?></textarea></div>
    </div></div></div>

    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">Timeline &amp; location</h6></div><div class="admin-card-body"><div class="row g-3">
      <div class="col-md-4"><label class="form-label" for="f_start">Start date</label><input id="f_start" type="date" name="start_date" class="form-control" value="<?= $v('start_date') ?>"></div>
      <div class="col-md-4"><label class="form-label" for="f_end">End date</label><input id="f_end" type="date" name="end_date" class="form-control" value="<?= $v('end_date') ?>"></div>
      <div class="col-md-4 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="is_ongoing" id="f_ong" value="1" <?= !empty($c['is_ongoing']) ? 'checked' : '' ?>><label class="form-check-label" for="f_ong">Ongoing campaign</label></div></div>
      <div class="col-md-6"><label class="form-label" for="f_tl">Timeline label (optional)</label><input id="f_tl" name="timeline_label" class="form-control" value="<?= $v('timeline_label') ?>" maxlength="120" placeholder="e.g. September 2019 – September 2021"><div class="form-text">Leave blank to generate it from the dates. Dates are still used for the year filter.</div></div>
      <div class="col-md-6"><label class="form-label" for="f_loc">Location</label><input id="f_loc" name="location" class="form-control" value="<?= $v('location') ?>" maxlength="150" placeholder="e.g. Johannesburg"></div>
    </div></div></div>

    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">Talent involved</h6></div><div class="admin-card-body">
      <?php if ($allTalent): ?>
        <p class="text-muted small mb-2">Tick talent from your roster. Their photos and profile links appear on the campaign.</p>
        <div class="row g-1" style="max-height:220px;overflow:auto;">
          <?php foreach ($allTalent as $t): ?>
            <div class="col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="talent_ids[]" id="tt<?= (int)$t['id'] ?>" value="<?= (int)$t['id'] ?>" <?= in_array((int)$t['id'], $selected, true) ? 'checked' : '' ?>><label class="form-check-label" for="tt<?= (int)$t['id'] ?>"><?= e($t['name']) ?> <small class="text-muted"><?= e($t['category']) ?></small></label></div></div>
          <?php endforeach; ?>
        </div>
      <?php else: ?><p class="text-muted small">No active talent on the roster yet.</p><?php endif; ?>
      <label class="form-label mt-3" for="f_names">Other talent (not on the roster)</label>
      <input id="f_names" name="talent_names" class="form-control" value="<?= $v('talent_names') ?>" maxlength="1000" placeholder="Separate names with commas">
    </div></div>

    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">Gallery</h6></div><div class="admin-card-body">
      <?php if ($gallery): ?>
        <div class="gallery-admin mb-3">
          <?php foreach ($gallery as $g): ?>
            <figure><img src="<?= e(mediaUrl($g['image'])) ?>" alt="" width="130" height="90">
              <figcaption><input type="text" class="form-control form-control-sm mb-1" name="caption[<?= (int)$g['id'] ?>]" value="<?= e($g['caption']) ?>" placeholder="Caption" maxlength="200" aria-label="Caption">
                <button type="submit" name="delete_image" value="<?= (int)$g['id'] ?>" class="btn btn-sm btn-outline-danger w-100" data-confirm="Remove this image?" formnovalidate><i class="bi bi-trash"></i> Remove</button></figcaption></figure>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <label class="form-label" for="f_gal">Add images</label>
      <input id="f_gal" type="file" name="gallery[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple>
      <div class="form-text">JPG, PNG or WEBP, up to 5MB each, 12 at a time.</div>
    </div></div>
  </div>

  <div class="col-lg-4">
    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">Publish</h6></div><div class="admin-card-body">
      <label class="form-label" for="f_status">Status</label>
      <select id="f_status" name="status" class="form-select mb-3">
        <option value="draft" <?= ($c['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft (hidden)</option>
        <option value="published" <?= ($c['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published (visible)</option>
      </select>
      <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_featured" id="f_feat" value="1" <?= !empty($c['is_featured']) ? 'checked' : '' ?>><label class="form-check-label" for="f_feat">Featured (shown first, gold badge)</label></div>
      <div class="row g-2">
        <div class="col-6"><label class="form-label" for="f_sort">Display order</label><input id="f_sort" type="number" min="0" name="sort_order" class="form-control" value="<?= $v('sort_order', '0') ?>"></div>
      </div>
      <?php if ($isEdit): ?><label class="form-label mt-3" for="f_slug">Page address</label><input id="f_slug" name="slug" class="form-control" value="<?= $v('slug') ?>"><div class="form-text">Changing this breaks links people have already shared.</div><?php endif; ?>
      <button type="submit" class="btn btn-primary-brand w-100 btn-lg mt-4"><i class="bi bi-save me-2"></i> Save Campaign</button>
    </div></div>

    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">Cover image</h6></div><div class="admin-card-body text-center">
      <img id="cover-preview" class="admin-preview mb-3 <?= empty($c['cover_image']) ? 'd-none' : '' ?>" src="<?= e(mediaUrl($c['cover_image'] ?? '')) ?>" alt="Cover preview">
      <input type="file" name="cover_image" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview="#cover-preview" aria-label="Cover image">
      <div class="form-text mt-2">Landscape photo, at least 1200px wide, works best. Shown on the card and page header.</div>
      <?php if (!empty($c['cover_image'])): ?><div class="form-check mt-2 text-start"><input class="form-check-input" type="checkbox" name="remove_cover" id="f_rc" value="1"><label class="form-check-label" for="f_rc">Remove current cover</label></div><?php endif; ?>
    </div></div>

    <div class="admin-card mb-4"><div class="admin-card-header"><h6 class="mb-0">Link</h6></div><div class="admin-card-body">
      <label class="form-label" for="f_ext">External link (optional)</label>
      <input id="f_ext" type="url" name="external_url" class="form-control" value="<?= $v('external_url') ?>" maxlength="500" placeholder="https://…"><div class="form-text">e.g. the YouTube video or social post.</div>
    </div></div>
  </div>
</div>
</form>
<?php require_once 'admin-footer.php'; ?>
