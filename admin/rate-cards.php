<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$pageTitle = 'Rate Cards';

// Handle delete (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    dbExecute("DELETE FROM rate_cards WHERE id=?", [(int)($_POST['id'] ?? 0)]);
    setFlash('success','Rate card entry deleted.');
    header('Location: ' . SITE_URL . '/admin/rate-cards.php'); exit;
}

// Handle save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = (int)($_POST['id']          ?? 0);
    $talentId    = (int)($_POST['talent_id']   ?? 0);
    $serviceType = clean($_POST['service_type']?? '');
    $description = clean($_POST['description'] ?? '');
    $price       = max(0, min(99999999, round((float)($_POST['price'] ?? 0), 2)));
    $currency    = 'ZAR';

    if (!$talentId || !$serviceType || !$price) {
        setFlash('error','Please fill in all required fields.');
    } elseif ($id) {
        dbExecute("UPDATE rate_cards SET talent_id=?,service_type=?,description=?,price=? WHERE id=?",
            [$talentId,$serviceType,$description,$price,$id]);
        setFlash('success','Rate card updated.');
    } else {
        dbInsert("INSERT INTO rate_cards (talent_id,service_type,description,price) VALUES (?,?,?,?)",
            [$talentId,$serviceType,$description,$price]);
        setFlash('success','Rate card entry added.');
    }
    header('Location: ' . SITE_URL . '/admin/rate-cards.php'); exit;
}

$allTalent = dbFetchAll("SELECT id,name,category FROM talent WHERE status='active' ORDER BY name ASC");
$rateCards = dbFetchAll(
    "SELECT rc.*, t.name AS talent_name, t.category FROM rate_cards rc
     JOIN talent t ON t.id = rc.talent_id ORDER BY t.name, rc.service_type"
);
$editCard  = isset($_GET['edit']) ? dbFetchOne("SELECT * FROM rate_cards WHERE id=?",[(int)$_GET['edit']],'i') : null;

require_once 'admin-header.php';
?>

<?php renderFlash(); ?>

<div class="row g-4">

  <!-- Form -->
  <div class="col-lg-4">
    <div class="admin-card">
      <div class="admin-card-header"><h6 class="mb-0"><?= $editCard ? 'Edit Rate Card' : 'Add Rate Card Entry' ?></h6></div>
      <div class="admin-card-body">
        <form method="POST">
<?= csrf_field() ?>
          <?php if ($editCard): ?><input type="hidden" name="id" value="<?= $editCard['id'] ?>"><?php endif; ?>

          <div class="mb-3">
            <label class="form-label">Talent Member <span class="text-danger">*</span></label>
            <select name="talent_id" class="form-select" required>
              <option value="">Select talent</option>
              <?php foreach ($allTalent as $t): ?>
                <option value="<?= $t['id'] ?>" <?= (($editCard['talent_id']??0)===$t['id'])?'selected':'' ?>>
                  <?= e($t['name']) ?> — <?= e($t['category']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Service Type <span class="text-danger">*</span></label>
            <select name="service_type" class="form-select" required>
              <option value="">Select service</option>
              <?php
                $serviceTypes = [
                  'Instagram Post','Instagram Story','Instagram Reel','TikTok Video',
                  'YouTube Video','YouTube Short','Facebook Post','Twitter/X Post',
                  'Brand Ambassador (Monthly)','Brand Ambassador (Annual)',
                  'Event Appearance','MC / Hosting','Voice-Over (30sec)','Voice-Over (60sec)',
                  'Campaign Package','Other'
                ];
                foreach ($serviceTypes as $st):
              ?>
                <option value="<?= $st ?>" <?= (($editCard['service_type']??'')===$st)?'selected':'' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Price (ZAR) <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text">R</span>
              <input type="number" name="price" class="form-control" value="<?= number_format($editCard['price']??0,2,'.','') ?>" step="0.01" min="0" required>
            </div>
          </div>

          <div class="mb-4">
            <label class="form-label">Notes / Description</label>
            <textarea name="description" class="form-control" rows="2" placeholder="e.g. Includes 1 dedicated post, 48hr exclusivity…"><?= e($editCard['description']??'') ?></textarea>
          </div>

          <button type="submit" class="btn btn-primary-brand w-100"><?= $editCard ? 'Update' : 'Add Entry' ?></button>
          <?php if ($editCard): ?>
            <a href="<?= SITE_URL ?>/admin/rate-cards.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <!-- List -->
  <div class="col-lg-8">
    <div class="admin-card">
      <div class="admin-card-header">
        <h6 class="mb-0">All Rate Cards (<?= count($rateCards) ?>)</h6>
      </div>
      <div class="admin-card-body p-0">
        <?php if ($rateCards): ?>

          <?php
            // Group by talent
            $grouped = [];
            foreach ($rateCards as $rc) $grouped[$rc['talent_name']][] = $rc;
          ?>

          <?php foreach ($grouped as $talentName => $cards): ?>
          <div style="border-bottom:1px solid var(--border);">
            <div style="padding:.85rem 1.25rem;background:var(--off-white);font-weight:700;font-size:.85rem;color:var(--dark);">
              <i class="bi bi-person-fill text-primary-brand me-2"></i><?= e($talentName) ?>
              <span class="badge ms-2" style="background:var(--light-rose);color:var(--primary);"><?= count($cards) ?> entries</span>
            </div>
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead><tr><th>Service</th><th>Price</th><th>Notes</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                  <?php foreach ($cards as $rc): ?>
                  <tr>
                    <td style="font-size:.875rem;font-weight:500;"><?= e($rc['service_type']) ?></td>
                    <td style="font-weight:700;color:var(--primary);">R <?= number_format($rc['price'],2) ?></td>
                    <td style="font-size:.78rem;color:var(--muted);"><?= e(substr($rc['description'],0,60)) ?></td>
                    <td class="text-end">
                      <a href="?edit=<?= $rc['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                      <?= actionForm('', ['action'=>'delete','id'=>$rc['id']], '<i class="bi bi-trash"></i>', 'btn btn-sm btn-outline-danger', 'Delete this rate card entry?', 'Delete') ?>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
          <?php endforeach; ?>

        <?php else: ?>
          <div class="text-center py-5 text-muted">
            <i class="bi bi-tags" style="font-size:2.5rem;"></i>
            <p class="mt-3 mb-0">No rate cards yet. Add one using the form.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<?php require_once 'admin-footer.php'; ?>
