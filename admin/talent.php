<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$pageTitle = 'Manage Talent';

// Handle delete / feature toggle (POST + CSRF, verified in requireLogin)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $tid = (int)($_POST['id'] ?? 0);
    if ($act === 'delete' && $tid) {
        $t = dbFetchOne("SELECT photo FROM talent WHERE id = ?", [$tid]);
        if ($t) {
            deleteUploadedFile($t['photo']);
            dbExecute("DELETE FROM talent WHERE id = ?", [$tid]);
            setFlash('success', 'Talent member removed successfully.');
        }
    } elseif ($act === 'feature' && $tid) {
        dbExecute("UPDATE talent SET is_featured = 1 - is_featured WHERE id = ?", [$tid]);
    }
    header('Location: ' . SITE_URL . '/admin/talent.php'); exit;
}

// Filters
$search     = mb_substr(trim(qs('q')), 0, 100);
$catFilter  = $_GET['category']      ?? 'all';
$tierFilter = $_GET['tier']          ?? 'all';
$statusFilter = $_GET['status']      ?? 'all';

$where  = ['1=1'];
$params = [];
$types  = '';

if ($search)                { $where[] = '(name LIKE ? OR category LIKE ? OR bio LIKE ?)'; $s = '%' . addcslashes($search, '%_\\') . '%'; $params = array_merge($params, [$s,$s,$s]); $types .= 'sss'; }
if ($catFilter !== 'all')   { $where[] = 'category = ?'; $params[] = $catFilter; $types .= 's'; }
if ($tierFilter !== 'all')  { $where[] = 'tier = ?';     $params[] = $tierFilter; $types .= 's'; }
if ($statusFilter !== 'all'){ $where[] = 'status = ?';   $params[] = $statusFilter; $types .= 's'; }

$talent = dbFetchAll('SELECT * FROM talent WHERE ' . implode(' AND ', $where) . ' ORDER BY is_featured DESC, name ASC', $params, $types);

require_once 'admin-header.php';
?>

<?php renderFlash(); ?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <div>
    <h5 class="mb-0">Talent Roster <span class="badge" style="background:var(--light-rose);color:var(--primary);"><?= count($talent) ?></span></h5>
  </div>
  <a href="<?= SITE_URL ?>/admin/talent-add.php" class="btn btn-primary-brand">
    <i class="bi bi-person-plus-fill me-1"></i> Add Talent
  </a>
</div>

<!-- Filters -->
<div class="admin-card mb-4">
  <div class="admin-card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-4">
        <div class="search-box">
          <i class="bi bi-search search-icon"></i>
          <input type="text" name="q" class="form-control" placeholder="Search by name, category…" value="<?= e($search) ?>">
        </div>
      </div>
      <div class="col-md-2">
        <select name="category" class="form-select form-select-sm">
          <option value="all">All Categories</option>
          <?php foreach (getCategories() as $c): ?><option value="<?= $c ?>" <?= ($catFilter===$c)?'selected':'' ?>><?= $c ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select name="tier" class="form-select form-select-sm">
          <option value="all">All Tiers</option>
          <?php foreach (getTiers() as $k=>$t): ?><option value="<?= $k ?>" <?= ($tierFilter===$k)?'selected':'' ?>><?= $t['label'] ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select name="status" class="form-select form-select-sm">
          <option value="all">All Statuses</option>
          <option value="active"   <?= ($statusFilter==='active')  ?'selected':'' ?>>Active</option>
          <option value="inactive" <?= ($statusFilter==='inactive')?'selected':'' ?>>Inactive</option>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button class="btn btn-primary-brand btn-sm w-100">Filter</button>
        <?php if ($search||$catFilter!=='all'||$tierFilter!=='all'||$statusFilter!=='all'): ?>
          <a href="<?= SITE_URL ?>/admin/talent.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i></a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<!-- Table -->
<div class="admin-card">
  <div class="admin-card-body p-0">
    <?php if ($talent): ?>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>Talent</th>
            <th>Category</th>
            <th>Tier</th>
            <th>Followers</th>
            <th>Status</th>
            <th>Featured</th>
            <th>Added</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($talent as $t): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <img src="<?= e(mediaUrl($t['photo'] ?? '')) ?>" class="table-thumb" alt="" width="44" height="44">
                <div>
                  <div style="font-weight:600;font-size:.875rem;"><?= e($t['name']) ?></div>
                  <?php if ($t['instagram']): ?>
                    <a href="<?= e($t['instagram']) ?>" target="_blank" style="font-size:.72rem;color:var(--muted);">
                      <i class="bi bi-instagram"></i> Instagram
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td style="font-size:.82rem;"><?= e($t['category']) ?></td>
            <td><span class="badge" style="background:var(--light-rose);color:var(--primary);font-size:.72rem;"><?= getTierLabel($t['tier'] ?? '') ?></span></td>
            <td style="font-size:.82rem;"><?= $t['follower_count'] ? number_format($t['follower_count']) : '—' ?></td>
            <td><?= statusBadge($t['status']) ?></td>
            <td>
              <?= actionForm('', ['action'=>'feature','id'=>$t['id']], '<i class="bi bi-star-fill" style="font-size:1.1rem;"></i>', 'btn btn-link p-0 border-0', '', 'Toggle featured', 'color:' . ($t['is_featured'] ? 'var(--gold)' : 'var(--border)') . ';') ?>
            </td>
            <td style="font-size:.78rem;color:var(--muted);"><?= date('d M Y', strtotime($t['created_at'])) ?></td>
            <td class="text-end">
              <div class="d-flex gap-1 justify-content-end">
                <a href="<?= SITE_URL ?>/talent-profile.php?id=<?= $t['id'] ?>" target="_blank"
                   class="btn btn-sm btn-outline-secondary" title="Preview"><i class="bi bi-eye"></i></a>
                <a href="<?= SITE_URL ?>/admin/talent-edit.php?id=<?= $t['id'] ?>"
                   class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                <?= actionForm('', ['action'=>'delete','id'=>$t['id']], '<i class="bi bi-trash"></i>', 'btn btn-sm btn-outline-danger', 'Are you sure you want to remove ' . $t['name'] . ' from the roster? This cannot be undone.', 'Delete') ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-person-x" style="font-size:2.5rem;"></i>
        <p class="mt-3 mb-0">No talent found. <a href="<?= SITE_URL ?>/admin/talent-add.php">Add your first talent member.</a></p>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once 'admin-footer.php'; ?>
