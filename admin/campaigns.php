<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();
$pageTitle = 'Campaigns';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $cid = (int)($_POST['id'] ?? 0);
    $c   = dbFetchOne('SELECT * FROM campaigns WHERE id = ?', [$cid]);
    if ($c) {
        if ($act === 'delete') {
            deleteUploadedFile($c['cover_image']);
            foreach (dbFetchAll('SELECT image FROM campaign_images WHERE campaign_id = ?', [$cid]) as $g) deleteUploadedFile($g['image']);
            dbExecute('DELETE FROM campaigns WHERE id = ?', [$cid]);
            setFlash('success', 'Campaign "' . $c['title'] . '" deleted.');
        } elseif ($act === 'toggle_status') {
            dbExecute("UPDATE campaigns SET status = IF(status='published','draft','published') WHERE id = ?", [$cid]);
            setFlash('success', '"' . $c['title'] . '" is now ' . ($c['status'] === 'published' ? 'a draft (hidden).' : 'published.'));
        } elseif ($act === 'toggle_featured') {
            dbExecute('UPDATE campaigns SET is_featured = 1 - is_featured WHERE id = ?', [$cid]);
        }
    }
    header('Location: ' . SITE_URL . '/admin/campaigns.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : '')); exit;
}

$q      = mb_substr(trim(qs('q')), 0, 100);
$status = oneOf(qs('status', 'all'), ['all', 'published', 'draft'], 'all');
$where = ['1=1']; $params = [];
if ($q !== '')          { $like = '%' . addcslashes($q, '%_\\') . '%'; $where[] = '(title LIKE ? OR client_name LIKE ? OR campaign_type LIKE ?)'; array_push($params, $like, $like, $like); }
if ($status !== 'all')  { $where[] = 'status = ?'; $params[] = $status; }
$rows = dbFetchAll('SELECT * FROM campaigns WHERE ' . implode(' AND ', $where) . ' ORDER BY sort_order ASC, COALESCE(start_date, created_at) DESC', $params);
$counts = ['all' => (int)dbValue('SELECT COUNT(*) FROM campaigns', [], 0), 'published' => (int)dbValue("SELECT COUNT(*) FROM campaigns WHERE status='published'", [], 0), 'draft' => (int)dbValue("SELECT COUNT(*) FROM campaigns WHERE status='draft'", [], 0)];

require_once 'admin-header.php';
renderFlash();
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h5 class="mb-0">Campaigns <span class="badge" style="background:var(--light-rose);color:var(--primary);"><?= count($rows) ?></span></h5>
  <a href="<?= SITE_URL ?>/admin/campaign-edit.php" class="btn btn-primary-brand"><i class="bi bi-plus-lg me-1"></i> Add Campaign</a>
</div>

<div class="d-flex gap-2 flex-wrap mb-3">
  <?php foreach (['all' => 'All', 'published' => 'Published', 'draft' => 'Drafts'] as $k => $l): ?>
    <a class="filter-chip <?= $status === $k ? 'active' : '' ?>" href="?status=<?= e($k) ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>"><?= e($l) ?> (<?= $counts[$k] ?>)</a>
  <?php endforeach; ?>
</div>

<div class="admin-card mb-4"><div class="admin-card-body">
  <form method="GET" class="row g-2">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <div class="col-md-10"><div class="search-box"><i class="bi bi-search search-icon"></i><input type="search" name="q" class="form-control" placeholder="Search by title, client or type" value="<?= e($q) ?>"></div></div>
    <div class="col-md-2"><button class="btn btn-primary-brand btn-sm w-100">Search</button></div>
  </form>
</div></div>

<div class="admin-card"><div class="admin-card-body p-0">
<?php if ($rows): ?>
<div class="table-responsive"><table class="table table-hover mb-0 align-middle">
  <thead><tr><th>Campaign</th><th>Client</th><th>Type</th><th>Timeline</th><th>Likes</th><th>Status</th><th>Featured</th><th class="text-end">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $c): ?>
    <tr>
      <td><div class="d-flex align-items-center gap-2">
        <img class="admin-thumb" src="<?= e(mediaUrl($c['cover_image'] ?? '')) ?>" alt="" width="56" height="42">
        <div><div style="font-weight:600;font-size:.875rem;"><?= e($c['title']) ?></div><div class="text-muted" style="font-size:.75rem;"><?= e(mb_strimwidth((string)$c['summary'], 0, 60, '…')) ?></div></div>
      </div></td>
      <td style="font-size:.82rem;"><?= e($c['client_name']) ?></td>
      <td style="font-size:.82rem;"><?= e($c['campaign_type']) ?></td>
      <td style="font-size:.8rem;"><?= e(campaignDateLabel($c)) ?></td>
      <td style="font-size:.82rem;"><i class="bi bi-heart-fill text-primary-brand"></i> <?= (int)$c['likes_count'] ?></td>
      <td><?= actionForm('', ['action' => 'toggle_status', 'id' => $c['id']], statusBadge($c['status']), 'btn btn-link p-0 border-0', $c['status'] === 'published' ? 'Unpublish "' . $c['title'] . '"? It will disappear from the website.' : '', $c['status'] === 'published' ? 'Click to unpublish' : 'Click to publish') ?></td>
      <td><?= actionForm('', ['action' => 'toggle_featured', 'id' => $c['id']], '<i class="bi bi-star-fill" style="font-size:1.1rem;"></i>', 'btn btn-link p-0 border-0', '', 'Toggle featured', 'color:' . ($c['is_featured'] ? 'var(--gold)' : 'var(--border)') . ';') ?></td>
      <td class="text-end"><div class="d-flex gap-1 justify-content-end">
        <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= e(campaignUrl($c)) ?>" title="View on site" aria-label="View on site"><i class="bi bi-eye"></i></a>
        <a class="btn btn-sm btn-outline-primary" href="<?= SITE_URL ?>/admin/campaign-edit.php?id=<?= (int)$c['id'] ?>" title="Edit" aria-label="Edit"><i class="bi bi-pencil"></i></a>
        <?= actionForm('', ['action' => 'delete', 'id' => $c['id']], '<i class="bi bi-trash"></i>', 'btn btn-sm btn-outline-danger', 'Delete "' . $c['title'] . '" and its images? This cannot be undone.', 'Delete') ?>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php else: ?>
  <div class="text-center py-5 text-muted"><i class="bi bi-megaphone" style="font-size:2.5rem;"></i><p class="mt-3 mb-0">No campaigns found. <a href="<?= SITE_URL ?>/admin/campaign-edit.php">Add your first campaign.</a></p></div>
<?php endif; ?>
</div></div>
<?php require_once 'admin-footer.php'; ?>
