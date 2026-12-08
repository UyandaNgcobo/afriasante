<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$pageTitle = 'Enquiries & Bookings';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $bid    = (int)($_POST['booking_id'] ?? 0);
    $status = oneOf($_POST['status'] ?? '', ['new','viewed','quoted','closed'], '');
    if ($bid && $status) {
        dbExecute("UPDATE bookings SET status=? WHERE id=?", [$status, $bid]);
        setFlash('success', 'Enquiry status updated.');
        header('Location: ' . SITE_URL . '/admin/bookings.php'); exit;
    }
}

$statusFilter = oneOf(qs('status', 'all'), ['all','new','viewed','quoted','closed'], 'all');
$where  = ['1=1'];
$params = [];
$types  = '';
if ($statusFilter !== 'all') { $where[] = 'status = ?'; $params[] = $statusFilter; $types .= 's'; }

$bookings = dbFetchAll('SELECT * FROM bookings WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC', $params, $types);

$counts = [
    'all'    => dbFetchOne("SELECT COUNT(*) n FROM bookings")['n'] ?? 0,
    'new'    => dbFetchOne("SELECT COUNT(*) n FROM bookings WHERE status='new'")['n'] ?? 0,
    'viewed' => dbFetchOne("SELECT COUNT(*) n FROM bookings WHERE status='viewed'")['n'] ?? 0,
    'quoted' => dbFetchOne("SELECT COUNT(*) n FROM bookings WHERE status='quoted'")['n'] ?? 0,
    'closed' => dbFetchOne("SELECT COUNT(*) n FROM bookings WHERE status='closed'")['n'] ?? 0,
];

require_once 'admin-header.php';
?>

<?php renderFlash(); ?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h5 class="mb-0">Enquiries & Bookings</h5>
  <div class="d-flex flex-wrap gap-2">
    <?php foreach (['all'=>'All','new'=>'New','viewed'=>'Viewed','quoted'=>'Quoted','closed'=>'Closed'] as $k=>$l): ?>
      <a href="?status=<?= $k ?>" class="filter-chip <?= ($statusFilter===$k)?'active':'' ?>">
        <?= $l ?> <span class="badge ms-1" style="background:rgba(0,0,0,.1);color:inherit;"><?= $counts[$k] ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<?php if ($bookings): ?>
<div class="row g-4">
  <?php foreach ($bookings as $b): ?>
  <div class="col-12">
    <div class="admin-card">
      <div class="admin-card-body">
        <div class="row align-items-start g-3">
          <div class="col-md-6">
            <div class="d-flex align-items-center gap-3 mb-2">
              <div style="width:44px;height:44px;background:var(--light-rose);border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--primary);font-weight:700;flex-shrink:0;">
                <?= strtoupper(substr($b['client_name'],0,1)) ?>
              </div>
              <div>
                <strong><?= e($b['client_name']) ?></strong>
                <?php if ($b['company']): ?> — <span class="text-muted"><?= e($b['company']) ?></span><?php endif; ?>
                <div style="font-size:.75rem;color:var(--muted);"><?= timeAgo($b['created_at']) ?></div>
              </div>
            </div>
            <?php if ($b['subject']): ?>
              <span class="badge" style="background:var(--light-rose);color:var(--primary);"><?= e($b['subject']) ?></span>
            <?php endif; ?>
            <?php if ($b['talent_requested']): ?>
              <span class="badge ms-1" style="background:#EEF4FF;color:#3B82F6;">Talent: <?= e($b['talent_requested']) ?></span>
            <?php endif; ?>
          </div>
          <div class="col-md-4">
            <div style="font-size:.85rem;color:var(--charcoal);line-height:1.6;"><?= nl2br(e(substr($b['message'],0,200))) ?><?= strlen($b['message'])>200?'…':'' ?></div>
            <div class="mt-2 d-flex gap-2 flex-wrap">
              <?php if ($b['client_email']): ?><a href="mailto:<?= e($b['client_email']) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-envelope me-1"></i>Email</a><?php endif; ?>
              <?php if ($b['client_phone']): ?><a href="<?= whatsappUrl("Hello {$b['client_name']}! This is AfriAsante following up on your enquiry.") ?>" target="_blank" class="btn btn-sm btn-outline-success"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a><?php endif; ?>
              <a href="<?= SITE_URL ?>/admin/quotations.php?new=1&client=<?= urlencode($b['client_name']) ?>&email=<?= urlencode($b['client_email']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-text me-1"></i>Create Quote</a>
            </div>
          </div>
          <div class="col-md-2">
            <?= statusBadge($b['status']) ?>
            <form method="POST" class="mt-2">
<?= csrf_field() ?>
              <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
              <select name="status" class="form-select form-select-sm mb-1">
                <?php foreach (['new','viewed','quoted','closed'] as $s): ?>
                  <option value="<?= $s ?>" <?= ($b['status']===$s)?'selected':'' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" name="update_status" class="btn btn-sm btn-primary-brand w-100">Update</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php else: ?>
  <div class="admin-card">
    <div class="text-center py-5 text-muted">
      <i class="bi bi-calendar-x" style="font-size:2.5rem;"></i>
      <p class="mt-3 mb-0">No <?= $statusFilter !== 'all' ? $statusFilter : '' ?> enquiries found.</p>
    </div>
  </div>
<?php endif; ?>

<?php require_once 'admin-footer.php'; ?>
