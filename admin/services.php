<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$pageTitle = 'Manage Services';

// Handle delete / save (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    dbExecute("DELETE FROM services WHERE id=?", [(int)($_POST['id'] ?? 0)]);
    setFlash('success','Service deleted.'); header('Location: ' . SITE_URL . '/admin/services.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int)($_POST['id'] ?? 0);
    $name = clean($_POST['name'] ?? '');
    $desc = clean($_POST['description'] ?? '');
    $icon = clean($_POST['icon'] ?? 'bi-star');
    if (!preg_match('/^bi-[a-z0-9-]{1,50}$/', $icon)) $icon = 'bi-star';
    $sort = (int)($_POST['sort_order'] ?? 0);
    $stat = oneOf($_POST['status'] ?? 'active', ['active','inactive'], 'active');

    if ($name === '') { setFlash('error', 'Service name is required.'); header('Location: ' . SITE_URL . '/admin/services.php'); exit; }
    if ($id) {
        dbExecute("UPDATE services SET name=?,description=?,icon=?,sort_order=?,status=? WHERE id=?", [$name,$desc,$icon,$sort,$stat,$id]);
        setFlash('success',"Service \"$name\" updated.");
    } else {
        dbInsert("INSERT INTO services (name,description,icon,sort_order,status) VALUES (?,?,?,?,?)", [$name,$desc,$icon,$sort,$stat]);
        setFlash('success',"Service \"$name\" added.");
    }
    header('Location: ' . SITE_URL . '/admin/services.php'); exit;
}

$services = dbFetchAll("SELECT * FROM services ORDER BY sort_order ASC, name ASC");
$editSvc  = isset($_GET['edit']) ? dbFetchOne("SELECT * FROM services WHERE id=?",[(int)$_GET['edit']],'i') : null;

require_once 'admin-header.php';
?>

<?php renderFlash(); ?>

<div class="row g-4">
  <!-- Form -->
  <div class="col-lg-4">
    <div class="admin-card">
      <div class="admin-card-header"><h6 class="mb-0"><?= $editSvc ? 'Edit Service' : 'Add New Service' ?></h6></div>
      <div class="admin-card-body">
        <form method="POST">
<?= csrf_field() ?>
          <?php if ($editSvc): ?><input type="hidden" name="id" value="<?= $editSvc['id'] ?>"><?php endif; ?>
          <div class="mb-3">
            <label class="form-label">Service Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="<?= e($editSvc['name'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3"><?= e($editSvc['description'] ?? '') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Bootstrap Icon Class</label>
            <input type="text" name="icon" class="form-control" value="<?= e($editSvc['icon'] ?? 'bi-star') ?>" placeholder="e.g. bi-lightning-charge-fill">
            <div class="form-text">Browse icons at <a href="https://icons.getbootstrap.com" target="_blank">icons.getbootstrap.com</a></div>
          </div>
          <div class="mb-3">
            <label class="form-label">Sort Order</label>
            <input type="number" name="sort_order" class="form-control" value="<?= (int)($editSvc['sort_order'] ?? 0) ?>" min="0">
          </div>
          <div class="mb-4">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="active"   <?= (($editSvc['status']??'active')==='active')  ?'selected':'' ?>>Active</option>
              <option value="inactive" <?= (($editSvc['status']??'')==='inactive')?'selected':'' ?>>Inactive</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary-brand w-100"><?= $editSvc ? 'Update Service' : 'Add Service' ?></button>
          <?php if ($editSvc): ?><a href="<?= SITE_URL ?>/admin/services.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <!-- List -->
  <div class="col-lg-8">
    <div class="admin-card">
      <div class="admin-card-header"><h6 class="mb-0">All Services (<?= count($services) ?>)</h6></div>
      <div class="admin-card-body p-0">
        <?php if ($services): ?>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr><th>Icon</th><th>Name</th><th>Status</th><th>Order</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
              <?php foreach ($services as $s): ?>
              <tr>
                <td><i class="bi <?= e($s['icon']??'bi-star') ?>" style="font-size:1.2rem;color:var(--primary);"></i></td>
                <td>
                  <div style="font-weight:600;font-size:.875rem;"><?= e($s['name']) ?></div>
                  <div style="font-size:.78rem;color:var(--muted);"><?= e(substr($s['description'],0,60)) ?>...</div>
                </td>
                <td><?= statusBadge($s['status']) ?></td>
                <td style="font-size:.82rem;"><?= $s['sort_order'] ?></td>
                <td class="text-end">
                  <a href="?edit=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                  <?= actionForm('', ['action'=>'delete','id'=>$s['id']], '<i class="bi bi-trash"></i>', 'btn btn-sm btn-outline-danger', 'Delete service ' . $s['name'] . '?', 'Delete') ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <div class="text-center py-4 text-muted"><p class="mb-0">No services yet. Add one using the form.</p></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once 'admin-footer.php'; ?>
