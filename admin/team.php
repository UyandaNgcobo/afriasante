<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();
$pageTitle = 'Team';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $mid = (int)($_POST['id'] ?? 0);
    $m = dbFetchOne('SELECT * FROM team_members WHERE id = ?', [$mid]);
    if ($m) {
        if ($act === 'delete') {
            deleteUploadedFile($m['photo']);
            if ($m['photo_home'] && $m['photo_home'] !== $m['photo']) deleteUploadedFile($m['photo_home']);
            dbExecute('DELETE FROM team_members WHERE id = ?', [$mid]);
            setFlash('success', $m['name'] . ' has been removed from the team.');
        } elseif ($act === 'toggle') {
            dbExecute("UPDATE team_members SET status = IF(status='active','inactive','active') WHERE id = ?", [$mid]);
        }
    }
    header('Location: ' . SITE_URL . '/admin/team.php'); exit;
}
$rows = dbFetchAll('SELECT * FROM team_members ORDER BY sort_order ASC, id ASC');
require_once 'admin-header.php';
renderFlash();
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h5 class="mb-0">Team Members <span class="badge" style="background:var(--light-rose);color:var(--primary);"><?= count($rows) ?></span></h5>
  <a href="<?= SITE_URL ?>/admin/team-edit.php" class="btn btn-primary-brand"><i class="bi bi-plus-lg me-1"></i> Add Team Member</a>
</div>
<p class="text-muted small">These people appear on the About page. Members marked "Show on home page" also appear in the founder section of the home page.</p>
<div class="admin-card"><div class="admin-card-body p-0">
<?php if ($rows): ?>
<div class="table-responsive"><table class="table table-hover mb-0 align-middle">
  <thead><tr><th>Member</th><th>Role</th><th>Order</th><th>Home page</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $m): ?>
    <tr>
      <td><div class="d-flex align-items-center gap-2"><img class="table-thumb" src="<?= e(mediaUrl($m['photo'] ?? '')) ?>" alt="" width="44" height="44"><strong style="font-size:.9rem;"><?= e($m['name']) ?></strong></div></td>
      <td style="font-size:.85rem;"><?= e($m['role']) ?></td>
      <td><?= (int)$m['sort_order'] ?></td>
      <td><?= $m['show_on_home'] ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
      <td><?= actionForm('', ['action' => 'toggle', 'id' => $m['id']], statusBadge($m['status']), 'btn btn-link p-0 border-0', '', 'Click to toggle') ?></td>
      <td class="text-end"><div class="d-flex gap-1 justify-content-end">
        <a class="btn btn-sm btn-outline-primary" href="<?= SITE_URL ?>/admin/team-edit.php?id=<?= (int)$m['id'] ?>" title="Edit" aria-label="Edit"><i class="bi bi-pencil"></i></a>
        <?= actionForm('', ['action' => 'delete', 'id' => $m['id']], '<i class="bi bi-trash"></i>', 'btn btn-sm btn-outline-danger', 'Remove ' . $m['name'] . ' from the team? This cannot be undone.', 'Delete') ?>
      </div></td>
    </tr>
  <?php endforeach; ?></tbody></table></div>
<?php else: ?><div class="text-center py-5 text-muted">No team members yet.</div><?php endif; ?>
</div></div>
<?php require_once 'admin-footer.php'; ?>
