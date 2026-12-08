<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$pageTitle = 'Talent Applications';

$statusFilter = oneOf(qs('status', 'all'), ['all','pending','approved','rejected'], 'all');
$where  = ['1=1'];
$params = [];
$types  = '';

if ($statusFilter !== 'all') { $where[] = 'status = ?'; $params[] = $statusFilter; $types .= 's'; }

$apps = dbFetchAll('SELECT * FROM talent_applications WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC', $params, $types);

$counts = [
    'all'      => dbFetchOne("SELECT COUNT(*) n FROM talent_applications")['n'] ?? 0,
    'pending'  => dbFetchOne("SELECT COUNT(*) n FROM talent_applications WHERE status='pending'")['n'] ?? 0,
    'approved' => dbFetchOne("SELECT COUNT(*) n FROM talent_applications WHERE status='approved'")['n'] ?? 0,
    'rejected' => dbFetchOne("SELECT COUNT(*) n FROM talent_applications WHERE status='rejected'")['n'] ?? 0,
];

require_once 'admin-header.php';
?>

<?php renderFlash(); ?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h5 class="mb-0">Talent Applications</h5>
  <div class="d-flex gap-2 flex-wrap">
    <?php foreach (['all'=>'All','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $k=>$l): ?>
      <a href="?status=<?= $k ?>"
         class="filter-chip <?= ($statusFilter===$k)?'active':'' ?>">
        <?= $l ?> <span class="badge ms-1" style="background:rgba(0,0,0,.1);color:inherit;"><?= $counts[$k] ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<div class="admin-card">
  <div class="admin-card-body p-0">
    <?php if ($apps): ?>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr>
          <th>Applicant</th><th>Category</th><th>Tier</th><th>Followers</th><th>Applied</th><th>Status</th><th class="text-end">Actions</th>
        </tr></thead>
        <tbody>
          <?php foreach ($apps as $a): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <?php if ($a['photo']): ?>
                  <img src="<?= SITE_URL . '/' . e($a['photo']) ?>" class="table-thumb" alt="">
                <?php else: ?>
                  <div class="table-thumb d-flex align-items-center justify-content-center" style="background:var(--light-rose);color:var(--primary);font-weight:700;font-size:.85rem;">
                    <?= strtoupper(substr($a['name'],0,1)) ?>
                  </div>
                <?php endif; ?>
                <div>
                  <div style="font-weight:600;font-size:.875rem;"><?= e($a['name']) ?></div>
                  <div style="font-size:.75rem;color:var(--muted);"><?= e($a['email']) ?></div>
                </div>
              </div>
            </td>
            <td style="font-size:.82rem;"><?= e($a['category']) ?></td>
            <td><span class="badge" style="background:var(--light-rose);color:var(--primary);font-size:.7rem;"><?= getTierLabel($a['tier'] ?? '') ?></span></td>
            <td style="font-size:.82rem;"><?= $a['follower_count'] ? number_format($a['follower_count']) : '—' ?></td>
            <td style="font-size:.78rem;color:var(--muted);"><?= timeAgo($a['created_at']) ?></td>
            <td><?= statusBadge($a['status']) ?></td>
            <td class="text-end">
              <div class="d-flex gap-1 justify-content-end">
                <a href="application-view.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i>Review</a>
                <?php if ($a['status'] === 'pending'): ?>
                  <?= actionForm('application-action.php', ['id'=>$a['id'],'action'=>'approve'], '<i class="bi bi-check-lg"></i>', 'btn btn-sm btn-success', 'Approve ' . $a['name'] . ' and add to the roster?', 'Approve') ?>
                  <?= actionForm('application-action.php', ['id'=>$a['id'],'action'=>'reject'], '<i class="bi bi-x-lg"></i>', 'btn btn-sm btn-danger', 'Reject this application?', 'Reject') ?>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-inbox" style="font-size:2.5rem;"></i>
        <p class="mt-3 mb-0">No <?= $statusFilter !== 'all' ? $statusFilter : '' ?> applications found.</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once 'admin-footer.php'; ?>
