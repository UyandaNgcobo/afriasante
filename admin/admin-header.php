<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?>AfriAsante Admin</title>

  <meta name="robots" content="noindex, nofollow" />
  <?= csrf_meta() ?>
  <meta name="site-url" content="<?= e(SITE_URL) ?>" />
  <link rel="stylesheet" href="<?= assetUrl('assets/vendor/bootstrap/bootstrap.min.css') ?>" />
  <link rel="stylesheet" href="<?= assetUrl('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" />
  <link rel="stylesheet" href="<?= assetUrl('assets/css/fonts.css') ?>" />
  <link rel="stylesheet" href="<?= assetUrl('assets/css/style.css') ?>" />
</head>
<body>

<!-- Sidebar overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ── Sidebar ──────────────────────────────── -->
<aside class="admin-sidebar" id="adminSidebar">

  <div class="admin-sidebar-brand">
    <a href="<?= SITE_URL ?>/" target="_blank" rel="noopener" style="text-decoration:none;">
      <span class="brand-afri" style="font-size:1.3rem;">AFRI</span><span class="brand-asante" style="font-size:1.3rem;color:#fff;">ASANTE</span>
    </a>
    <div style="font-size:.6rem;color:var(--gold);letter-spacing:3px;text-transform:uppercase;margin-top:2px;">Admin Panel</div>
  </div>

  <?php $__ap = basename($_SERVER['PHP_SELF']); ?>
  <nav class="admin-nav" aria-label="Admin">

    <div class="admin-nav-section">Main</div>
    <a href="<?= SITE_URL ?>/admin/index.php"
       class="admin-nav-item <?= (basename($_SERVER['PHP_SELF']) === 'index.php') ? 'active' : '' ?>">
      <i class="bi bi-grid-fill"></i> Dashboard
    </a>

    <div class="admin-nav-section">Talent</div>
    <a href="<?= SITE_URL ?>/admin/talent.php"
       class="admin-nav-item <?= in_array(basename($_SERVER['PHP_SELF']), ['talent.php','talent-edit.php'], true) ? 'active' : '' ?>">
      <i class="bi bi-people-fill"></i> Manage Talent
    </a>
    <a href="<?= SITE_URL ?>/admin/talent-add.php"
       class="admin-nav-item <?= (basename($_SERVER['PHP_SELF']) === 'talent-add.php') ? 'active' : '' ?>">
      <i class="bi bi-person-plus-fill"></i> Add Talent
    </a>
    <a href="<?= SITE_URL ?>/admin/applications.php"
       class="admin-nav-item <?= in_array(basename($_SERVER['PHP_SELF']), ['applications.php','application-view.php'], true) ? 'active' : '' ?>">
      <i class="bi bi-inbox-fill"></i> Applications
      <?php
        $pending = dbFetchOne("SELECT COUNT(*) AS cnt FROM talent_applications WHERE status='pending'");
        if ($pending && $pending['cnt'] > 0):
      ?>
        <span class="badge ms-auto" style="background:var(--primary);font-size:.65rem;"><?= $pending['cnt'] ?></span>
      <?php endif; ?>
    </a>

    <div class="admin-nav-section">Business</div>
    <a href="<?= SITE_URL ?>/admin/bookings.php"
       class="admin-nav-item <?= (basename($_SERVER['PHP_SELF']) === 'bookings.php') ? 'active' : '' ?>">
      <i class="bi bi-calendar-check-fill"></i> Enquiries
      <?php
        $newBook = dbFetchOne("SELECT COUNT(*) AS cnt FROM bookings WHERE status='new'");
        if ($newBook && $newBook['cnt'] > 0):
      ?>
        <span class="badge ms-auto" style="background:#F59E0B;font-size:.65rem;"><?= $newBook['cnt'] ?></span>
      <?php endif; ?>
    </a>
    <a href="<?= SITE_URL ?>/admin/quotations.php"
       class="admin-nav-item <?= in_array(basename($_SERVER['PHP_SELF']), ['quotations.php','quotation-view.php'], true) ? 'active' : '' ?>">
      <i class="bi bi-file-earmark-text-fill"></i> Quotations
    </a>
    <a href="<?= SITE_URL ?>/admin/invoices.php"
       class="admin-nav-item <?= in_array(basename($_SERVER['PHP_SELF']), ['invoices.php','invoice-view.php'], true) ? 'active' : '' ?>">
      <i class="bi bi-receipt"></i> Invoices
    </a>
    <a href="<?= SITE_URL ?>/admin/rate-cards.php"
       class="admin-nav-item <?= (basename($_SERVER['PHP_SELF']) === 'rate-cards.php') ? 'active' : '' ?>">
      <i class="bi bi-tags-fill"></i> Rate Cards
    </a>

    <div class="admin-nav-section">Content</div>
    <a href="<?= SITE_URL ?>/admin/campaigns.php" class="admin-nav-item <?= in_array($__ap, ['campaigns.php','campaign-edit.php'], true) ? 'active' : '' ?>">
      <i class="bi bi-megaphone-fill"></i> Manage Campaigns
    </a>
    <a href="<?= SITE_URL ?>/admin/testimonials.php" class="admin-nav-item <?= in_array($__ap, ['testimonials.php','testimonial-edit.php'], true) ? 'active' : '' ?>">
      <i class="bi bi-chat-quote-fill"></i> Manage Testimonials
      <?php $__pt = (int) dbValue("SELECT COUNT(*) FROM testimonials WHERE status='pending'", [], 0); if ($__pt > 0): ?>
        <span class="badge ms-auto" style="background:#F59E0B;font-size:.65rem;"><?= $__pt ?></span>
      <?php endif; ?>
    </a>
    <a href="<?= SITE_URL ?>/admin/team.php" class="admin-nav-item <?= in_array($__ap, ['team.php','team-edit.php'], true) ? 'active' : '' ?>">
      <i class="bi bi-person-badge-fill"></i> Manage Team
    </a>
    <a href="<?= SITE_URL ?>/admin/services.php"
       class="admin-nav-item <?= ($__ap === 'services.php') ? 'active' : '' ?>">
      <i class="bi bi-grid-3x3-gap-fill"></i> Manage Services
    </a>
    <a href="<?= SITE_URL ?>/admin/settings.php" class="admin-nav-item <?= ($__ap === 'settings.php') ? 'active' : '' ?>">
      <i class="bi bi-sliders"></i> Site Settings
    </a>

    <div class="admin-nav-section">Account</div>
    <a href="<?= SITE_URL ?>/admin/account.php" class="admin-nav-item <?= ($__ap === 'account.php') ? 'active' : '' ?>">
      <i class="bi bi-shield-lock-fill"></i> My Account
    </a>
    <a href="<?= SITE_URL ?>/" target="_blank" rel="noopener" class="admin-nav-item">
      <i class="bi bi-box-arrow-up-right"></i> View Website
    </a>
    <form method="POST" action="<?= SITE_URL ?>/admin/logout.php" class="m-0">
      <?= csrf_field() ?>
      <button type="submit" class="admin-nav-item w-100 border-0 bg-transparent text-start" style="color:rgba(255,100,100,.7)!important;">
        <i class="bi bi-box-arrow-left"></i> Logout
      </button>
    </form>
  </nav>

  <div class="admin-sidebar-footer">
    <?php $admin = getCurrentAdmin(); ?>
    <div style="display:flex;align-items:center;gap:.75rem;">
      <div style="width:34px;height:34px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:.8rem;font-weight:700;flex-shrink:0;">
        <?= strtoupper(substr($admin['name'] ?? 'A', 0, 1)) ?>
      </div>
      <div>
        <div style="font-size:.8rem;color:#fff;font-weight:600;"><?= e($admin['name'] ?? 'Admin') ?></div>
        <div style="font-size:.7rem;color:rgba(255,255,255,.4);"><?= e($admin['role'] ?? 'administrator') ?></div>
      </div>
    </div>
  </div>

</aside>

<!-- ── Admin main wrapper ────────────────────── -->
<div class="admin-main">

  <!-- Top bar -->
  <div class="admin-topbar">
    <div class="d-flex align-items-center gap-3">
      <button class="sidebar-toggle" id="sidebarToggle"><i class="bi bi-list"></i></button>
      <h6 class="mb-0 fw-600"><?= isset($pageTitle) ? e($pageTitle) : 'Dashboard' ?></h6>
    </div>
    <div class="d-flex align-items-center gap-3">
      <?php $newApps = dbFetchOne("SELECT COUNT(*) AS cnt FROM talent_applications WHERE status='pending'"); ?>
      <?php if ($newApps && $newApps['cnt'] > 0): ?>
        <a href="<?= SITE_URL ?>/admin/applications.php" class="position-relative" title="Pending applications">
          <i class="bi bi-inbox" style="font-size:1.1rem;color:var(--muted);"></i>
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill" style="background:var(--primary);font-size:.6rem;"><?= $newApps['cnt'] ?></span>
        </a>
      <?php endif; ?>
      <a href="<?= SITE_URL ?>/" target="_blank" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-box-arrow-up-right me-1"></i> View Site
      </a>
    </div>
  </div>

  <!-- Page content wrapper -->
  <div class="admin-content">
