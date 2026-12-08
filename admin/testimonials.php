<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();
$pageTitle = 'Testimonials';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $tid = (int)($_POST['id'] ?? 0);
    $t   = dbFetchOne('SELECT * FROM testimonials WHERE id = ?', [$tid]);
    if ($t) {
        switch ($act) {
            case 'publish':  dbExecute("UPDATE testimonials SET status='published' WHERE id=?", [$tid]); setFlash('success', 'Testimonial from ' . $t['author_name'] . ' is now live.'); break;
            case 'reject':   dbExecute("UPDATE testimonials SET status='rejected' WHERE id=?", [$tid]);  setFlash('info', 'Testimonial rejected (hidden from the website).'); break;
            case 'feature':  dbExecute('UPDATE testimonials SET is_featured = 1 - is_featured WHERE id=?', [$tid]); break;
        }
    }
    header('Location: ' . SITE_URL . '/admin/testimonials.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : '')); exit;
}

$status = oneOf(qs('status', 'all'), ['all', 'pending', 'published', 'rejected'], 'all');
$where  = $status === 'all' ? '1=1' : 'status = ?';
$rows   = dbFetchAll("SELECT t.*, c.title AS campaign_title FROM testimonials t LEFT JOIN campaigns c ON c.id = t.campaign_id WHERE " . ($status === 'all' ? '1=1' : 't.status = ?') . " ORDER BY FIELD(t.status,'pending','published','rejected'), t.created_at DESC", $status === 'all' ? [] : [$status]);
$counts = ['all' => (int)dbValue('SELECT COUNT(*) FROM testimonials', [], 0)];
foreach (['pending', 'published', 'rejected'] as $s) $counts[$s] = (int)dbValue('SELECT COUNT(*) FROM testimonials WHERE status = ?', [$s], 0);

require_once 'admin-header.php';
renderFlash();
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h5 class="mb-0">Testimonials <span class="badge" style="background:var(--light-rose);color:var(--primary);"><?= count($rows) ?></span></h5>
</div>

<div class="d-flex gap-2 flex-wrap mb-3">
  <?php foreach (['all' => 'All', 'pending' => 'Awaiting review', 'published' => 'Published', 'rejected' => 'Rejected'] as $k => $l): ?>
    <a class="filter-chip <?= $status === $k ? 'active' : '' ?>" href="?status=<?= e($k) ?>"><?= e($l) ?> (<?= $counts[$k] ?>)</a>
  <?php endforeach; ?>
</div>

<div class="admin-card"><div class="admin-card-body p-0">
<?php if ($rows): ?>
<div class="table-responsive"><table class="table table-hover mb-0 align-middle">
  <thead><tr><th>Person</th><th style="min-width:280px;">Testimonial</th><th>Rating</th><th>Campaign</th><th>Source</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $t): ?>
    <tr>
      <td><div style="font-weight:600;font-size:.875rem;"><?= e($t['author_name']) ?></div>
        <div class="text-muted" style="font-size:.75rem;"><?= e(trim($t['author_role'] . ($t['author_role'] && $t['company'] ? ', ' : '') . $t['company'])) ?></div>
        <?php if ($t['email']): ?><a style="font-size:.72rem;" href="mailto:<?= e($t['email']) ?>"><?= e($t['email']) ?></a><?php endif; ?></td>
      <td style="font-size:.85rem;"><?= e(mb_strimwidth($t['quote'], 0, 170, '…')) ?></td>
      <td><?= renderStars((int)$t['rating']) ?></td>
      <td style="font-size:.8rem;"><?= e($t['campaign_title'] ?? '—') ?></td>
      <td><span class="badge bg-<?= $t['source'] === 'visitor' ? 'info' : 'secondary' ?>"><?= e(ucfirst($t['source'])) ?></span></td>
      <td><?= statusBadge($t['status']) ?><?= $t['is_featured'] ? ' <i class="bi bi-star-fill" style="color:var(--gold);" title="Featured"></i>' : '' ?></td>
      <td class="text-end"><div class="d-flex gap-1 justify-content-end flex-wrap">
        <?php if ($t['status'] !== 'published'): ?><?= actionForm('', ['action' => 'publish', 'id' => $t['id']], '<i class="bi bi-check-lg"></i>', 'btn btn-sm btn-success', '', 'Accept and publish') ?><?php endif; ?>
        <?php if ($t['status'] !== 'rejected'): ?><?= actionForm('', ['action' => 'reject', 'id' => $t['id']], '<i class="bi bi-x-lg"></i>', 'btn btn-sm btn-danger', 'Reject this testimonial? It will be hidden from the website.', 'Reject') ?><?php endif; ?>
        <?= actionForm('', ['action' => 'feature', 'id' => $t['id']], '<i class="bi bi-star-fill"></i>', 'btn btn-sm btn-outline-secondary', '', 'Toggle featured', 'color:' . ($t['is_featured'] ? 'var(--gold)' : 'var(--border)') . ';') ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= SITE_URL ?>/admin/testimonial-edit.php?id=<?= (int)$t['id'] ?>" title="View / manage" aria-label="View and manage"><i class="bi bi-eye"></i></a>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php else: ?>
  <div class="text-center py-5 text-muted"><i class="bi bi-chat-quote" style="font-size:2.5rem;"></i><p class="mt-3 mb-0">Nothing here yet. Testimonials appear here when visitors submit them on the website.</p></div>
<?php endif; ?>
</div></div>
<?php require_once 'admin-footer.php'; ?>
