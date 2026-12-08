<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$id  = (int)($_GET['id'] ?? 0);
$app = dbFetchOne("SELECT * FROM talent_applications WHERE id = ?", [$id], 'i');
if (!$app) { setFlash('error','Application not found.'); header('Location: ' . SITE_URL . '/admin/applications.php'); exit; }

$pageTitle = 'Application: ' . $app['name'];


require_once 'admin-header.php';
?>

<?php renderFlash(); ?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h5 class="mb-0">Application — <?= e($app['name']) ?></h5>
  <a href="<?= SITE_URL ?>/admin/applications.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back to Applications</a>
</div>

<div class="row g-4">

  <!-- Profile snapshot -->
  <div class="col-lg-4">
    <div class="admin-card mb-4 text-center">
      <div class="admin-card-body">
        <?php if ($app['photo']): ?>
          <img src="<?= e(mediaUrl($app['photo'])) ?>"
               alt="<?= e($app['name']) ?>"
               style="width:140px;height:140px;object-fit:cover;border-radius:50%;border:4px solid var(--border);margin-bottom:1rem;">
        <?php else: ?>
          <div style="width:140px;height:140px;background:var(--light-rose);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;font-size:3rem;color:var(--primary);">
            <?= strtoupper(substr($app['name'],0,1)) ?>
          </div>
        <?php endif; ?>
        <h5 style="margin-bottom:.25rem;"><?= e($app['name']) ?></h5>
        <p style="color:var(--primary);font-size:.82rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;"><?= e($app['category']) ?></p>
        <div class="mb-3"><?= statusBadge($app['status']) ?></div>

        <?php if ($app['status'] === 'pending'): ?>
        <div class="d-grid gap-2">
          <?= actionForm('application-action.php', ['id'=>$id,'action'=>'approve'], '<i class="bi bi-check-circle-fill me-1"></i> Approve &amp; Add to Roster', 'btn btn-success w-100', 'Approve this application and add to talent roster?') ?>
          <?= actionForm('application-action.php', ['id'=>$id,'action'=>'reject'], '<i class="bi bi-x-circle me-1"></i> Reject Application', 'btn btn-outline-danger w-100', 'Reject this application?') ?>
        </div>
        <?php elseif ($app['status'] === 'approved'): ?>
          <div class="alert alert-success text-center small p-2">✓ Approved & added to roster</div>
        <?php elseif ($app['status'] === 'rejected'): ?>
          <div class="alert alert-danger text-center small p-2">✕ Application rejected</div>
          <?= actionForm('application-action.php', ['id'=>$id,'action'=>'pending'], 'Reset to Pending', 'btn btn-outline-secondary btn-sm w-100 mt-1') ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Contact Details</h6></div>
      <div class="admin-card-body">
        <div class="mb-2"><i class="bi bi-envelope text-primary-brand me-2"></i><a href="mailto:<?= e($app['email']) ?>"><?= e($app['email']) ?></a></div>
        <?php if ($app['phone']): ?><div class="mb-2"><i class="bi bi-telephone text-primary-brand me-2"></i><?= e($app['phone']) ?></div><?php endif; ?>
        <?php if (safeUrl($app['instagram'])): ?><div class="mb-2"><i class="bi bi-instagram text-primary-brand me-2"></i><a href="<?= e(safeUrl($app['instagram'])) ?>" target="_blank" rel="noopener">Instagram</a></div><?php endif; ?>
        <?php if (safeUrl($app['tiktok'])): ?><div class="mb-2"><i class="bi bi-tiktok   text-primary-brand me-2"></i><a href="<?= e(safeUrl($app['tiktok'])) ?>" target="_blank" rel="noopener">TikTok</a></div><?php endif; ?>
        <?php if (safeUrl($app['youtube'])): ?><div class="mb-2"><i class="bi bi-youtube   text-primary-brand me-2"></i><a href="<?= e(safeUrl($app['youtube'])) ?>" target="_blank" rel="noopener">YouTube</a></div><?php endif; ?>
        <?php if (safeUrl($app['twitter'])): ?><div class="mb-2"><i class="bi bi-twitter-x text-primary-brand me-2"></i><a href="<?= e(safeUrl($app['twitter'])) ?>" target="_blank" rel="noopener">X / Twitter</a></div><?php endif; ?>

        <a href="<?= e(whatsappUrl("Hello {$app['name']}! This is AfriAsante Agency. We have reviewed your application.")) ?>" target="_blank" rel="noopener" class="btn btn-primary-brand btn-sm w-100 mt-2">
          <i class="bi bi-whatsapp me-1"></i> WhatsApp Applicant
        </a>
      </div>
    </div>

    <?php if ($app['cv']): ?>
    <div class="admin-card">
      <div class="admin-card-header"><h6 class="mb-0">CV / Portfolio</h6></div>
      <div class="admin-card-body">
        <a href="<?= e(mediaUrl($app['cv'])) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm w-100">
          <i class="bi bi-file-earmark-arrow-down me-1"></i> Download CV / Portfolio
        </a>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Details -->
  <div class="col-lg-8">
    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Application Details</h6></div>
      <div class="admin-card-body">
        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <div style="font-size:.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px;">Tier</div>
            <div style="font-weight:600;"><?= getTierLabel($app['tier'] ?? '') ?: '—' ?></div>
          </div>
          <div class="col-md-4">
            <div style="font-size:.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px;">Followers</div>
            <div style="font-weight:600;"><?= $app['follower_count'] ? number_format($app['follower_count']) : '—' ?></div>
          </div>
          <div class="col-md-4">
            <div style="font-size:.72px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;font-size:.72rem;">Applied</div>
            <div style="font-weight:600;"><?= date('d M Y, H:i', strtotime($app['created_at'])) ?></div>
          </div>
        </div>

        <?php if ($app['services']): ?>
        <div class="mb-4">
          <h6 style="font-size:.78rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:.75rem;">Services Offered</h6>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach (explode(',', $app['services']) as $sv): ?>
              <span class="filter-chip active" style="cursor:default;font-size:.78rem;"><?= e(trim($sv)) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <div>
          <h6 style="font-size:.78rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:.75rem;">Bio / About</h6>
          <p style="font-size:.9rem;line-height:1.8;color:var(--charcoal);"><?= nl2br(e($app['bio'])) ?></p>
        </div>
      </div>
    </div>

    <?php if ($app['status'] === 'approved'): ?>
    <!-- Already approved — link to talent profile -->
    <div class="admin-card" style="border:2px solid #27AE60;">
      <div class="admin-card-body d-flex align-items-center gap-3">
        <i class="bi bi-check-circle-fill" style="font-size:2rem;color:#27AE60;flex-shrink:0;"></i>
        <div>
          <strong>This applicant has been approved and added to the talent roster.</strong>
          <div class="mt-2">
            <a href="<?= SITE_URL ?>/admin/talent.php" class="btn btn-sm btn-outline-secondary">View on Roster</a>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>

</div>

<?php require_once 'admin-footer.php'; ?>
