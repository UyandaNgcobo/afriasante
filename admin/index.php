<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$pageTitle = 'Dashboard';

// Stats
$stats = [
    'talent'       => dbFetchOne("SELECT COUNT(*) AS n FROM talent WHERE status='active'")['n'] ?? 0,
    'applications' => dbFetchOne("SELECT COUNT(*) AS n FROM talent_applications WHERE status='pending'")['n'] ?? 0,
    'bookings'     => dbFetchOne("SELECT COUNT(*) AS n FROM bookings WHERE status='new'")['n'] ?? 0,
    'total_talent' => dbFetchOne("SELECT COUNT(*) AS n FROM talent")['n'] ?? 0,
];

// Recent applications
$recentApps = dbFetchAll("SELECT * FROM talent_applications ORDER BY created_at DESC LIMIT 6");

// Recent bookings/enquiries
$recentBookings = dbFetchAll("SELECT * FROM bookings ORDER BY created_at DESC LIMIT 6");

// Talent by tier
$tierData = dbFetchAll("SELECT tier, COUNT(*) AS cnt FROM talent WHERE status='active' GROUP BY tier ORDER BY cnt DESC");

require_once 'admin-header.php';
?>

<?php renderFlash(); ?>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-card-icon pink"><i class="bi bi-people-fill"></i></div>
      <div>
        <div class="stat-card-num"><?= $stats['talent'] ?></div>
        <div class="stat-card-lbl">Active Talent</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-card-icon gold"><i class="bi bi-inbox-fill"></i></div>
      <div>
        <div class="stat-card-num"><?= $stats['applications'] ?></div>
        <div class="stat-card-lbl">Pending Applications</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-card-icon blue"><i class="bi bi-calendar-check-fill"></i></div>
      <div>
        <div class="stat-card-num"><?= $stats['bookings'] ?></div>
        <div class="stat-card-lbl">New Enquiries</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-card-icon green"><i class="bi bi-person-badge-fill"></i></div>
      <div>
        <div class="stat-card-num"><?= $stats['total_talent'] ?></div>
        <div class="stat-card-lbl">Total on Roster</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">

  <!-- Recent Applications -->
  <div class="col-lg-6">
    <div class="admin-card h-100">
      <div class="admin-card-header">
        <h6 class="mb-0 fw-600"><i class="bi bi-inbox-fill text-primary-brand me-2"></i> Recent Applications</h6>
        <a href="<?= SITE_URL ?>/admin/applications.php" class="btn btn-sm btn-outline-secondary">View All</a>
      </div>
      <div class="admin-card-body p-0">
        <?php if ($recentApps): ?>
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead><tr>
                <th>Applicant</th><th>Category</th><th>Date</th><th>Status</th><th></th>
              </tr></thead>
              <tbody>
                <?php foreach ($recentApps as $a): ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <?php if ($a['photo']): ?>
                        <img src="<?= e(mediaUrl($a['photo'])) ?>" class="table-thumb" alt="" width="44" height="44">
                      <?php else: ?>
                        <div class="table-thumb d-flex align-items-center justify-content-center" style="background:var(--light-rose);color:var(--primary);font-weight:700;font-size:.8rem;border-radius:6px;">
                          <?= strtoupper(substr($a['name'],0,1)) ?>
                        </div>
                      <?php endif; ?>
                      <div>
                        <div style="font-weight:600;font-size:.875rem;"><?= e($a['name']) ?></div>
                        <div style="font-size:.75rem;color:var(--muted);"><?= e($a['email']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td style="font-size:.8rem;"><?= e($a['category']) ?></td>
                  <td style="font-size:.78rem;color:var(--muted);"><?= timeAgo($a['created_at']) ?></td>
                  <td><?= statusBadge($a['status']) ?></td>
                  <td><a href="<?= SITE_URL ?>/admin/application-view.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-secondary">View</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="text-center py-4 text-muted"><i class="bi bi-inbox" style="font-size:2rem;"></i><p class="mt-2 mb-0 small">No applications yet.</p></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Recent Enquiries -->
  <div class="col-lg-6">
    <div class="admin-card h-100">
      <div class="admin-card-header">
        <h6 class="mb-0 fw-600"><i class="bi bi-chat-dots-fill text-primary-brand me-2"></i> Recent Enquiries</h6>
        <a href="<?= SITE_URL ?>/admin/bookings.php" class="btn btn-sm btn-outline-secondary">View All</a>
      </div>
      <div class="admin-card-body p-0">
        <?php if ($recentBookings): ?>
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead><tr>
                <th>Name</th><th>Subject</th><th>Date</th><th>Status</th>
              </tr></thead>
              <tbody>
                <?php foreach ($recentBookings as $b): ?>
                <tr>
                  <td>
                    <div style="font-weight:600;font-size:.875rem;"><?= e($b['client_name']) ?></div>
                    <?php if ($b['company']): ?><div style="font-size:.75rem;color:var(--muted);"><?= e($b['company']) ?></div><?php endif; ?>
                  </td>
                  <td style="font-size:.8rem;"><?= e($b['subject'] ?: 'General Enquiry') ?></td>
                  <td style="font-size:.78rem;color:var(--muted);"><?= timeAgo($b['created_at']) ?></td>
                  <td><?= statusBadge($b['status']) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="text-center py-4 text-muted"><i class="bi bi-calendar-x" style="font-size:2rem;"></i><p class="mt-2 mb-0 small">No enquiries yet.</p></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Talent by Tier -->
  <div class="col-lg-5">
    <div class="admin-card">
      <div class="admin-card-header">
        <h6 class="mb-0 fw-600"><i class="bi bi-bar-chart-fill text-primary-brand me-2"></i> Talent by Tier</h6>
      </div>
      <div class="admin-card-body">
        <?php if ($tierData): ?>
          <?php foreach ($tierData as $td): ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between mb-1">
              <span style="font-size:.85rem;font-weight:600;"><?= getTierLabel($td['tier']) ?></span>
              <span style="font-size:.82rem;color:var(--muted);"><?= $td['cnt'] ?> talent</span>
            </div>
            <div class="progress" style="height:8px;border-radius:10px;">
              <?php $pct = ($stats['total_talent'] > 0) ? round(($td['cnt']/$stats['total_talent'])*100) : 0; ?>
              <div class="progress-bar" style="width:<?= $pct ?>%;background:var(--primary);border-radius:10px;"></div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-muted text-center small py-3">No talent data yet.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Quick actions -->
  <div class="col-lg-7">
    <div class="admin-card">
      <div class="admin-card-header">
        <h6 class="mb-0 fw-600"><i class="bi bi-lightning-fill text-primary-brand me-2"></i> Quick Actions</h6>
      </div>
      <div class="admin-card-body">
        <div class="row g-3">
          <?php
            $actions = [
              ['href'=>'talent-add.php',    'icon'=>'bi-person-plus-fill',      'label'=>'Add New Talent',     'color'=>'pink'],
              ['href'=>'applications.php',   'icon'=>'bi-inbox-fill',            'label'=>'Review Applications','color'=>'gold'],
              ['href'=>'bookings.php',       'icon'=>'bi-calendar-check-fill',   'label'=>'View Enquiries',     'color'=>'blue'],
              ['href'=>'quotations.php',     'icon'=>'bi-file-earmark-text-fill','label'=>'Create Quotation',  'color'=>'green'],
              ['href'=>'services.php',       'icon'=>'bi-grid-3x3-gap-fill',     'label'=>'Manage Services',    'color'=>'pink'],
              ['href'=>'rate-cards.php',     'icon'=>'bi-tags-fill',             'label'=>'Rate Cards',         'color'=>'gold'],
              ['href'=>'campaign-edit.php',  'icon'=>'bi-megaphone-fill',        'label'=>'Add Campaign',       'color'=>'blue'],
              ['href'=>'testimonials.php',   'icon'=>'bi-chat-quote-fill',       'label'=>'Testimonials',       'color'=>'green'],
              ['href'=>'team.php',           'icon'=>'bi-person-badge-fill',     'label'=>'Manage Team',        'color'=>'pink'],
            ];
            foreach ($actions as $a):
          ?>
          <div class="col-6 col-md-4">
            <a href="<?= SITE_URL . '/admin/' . $a['href'] ?>" style="text-decoration:none;">
              <div class="stat-card" style="padding:1.25rem;gap:.85rem;">
                <div class="stat-card-icon <?= e($a['color']) ?>"><i class="bi <?= e($a['icon']) ?>"></i></div>
                <span style="font-size:.82rem;font-weight:600;color:var(--dark);"><?= e($a['label']) ?></span>
              </div>
            </a>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

</div>

<?php require_once 'admin-footer.php'; ?>
