<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$pageTitle = 'Our Talent';
$pageDesc  = 'Browse AfriAsante\'s roster of exceptional South African talent — actors, influencers, voice-over artists, MCs and more.';

// Filters
$catFilter  = qs('category', 'all');
$tierFilter = qs('tier', 'all');
$search     = mb_substr(trim(qs('q')), 0, 100);

// Build query
$where  = ["t.status='active'"];
$params = [];
$types  = '';

if ($catFilter !== 'all')  { $where[] = 't.category = ?'; $params[] = $catFilter; $types .= 's'; }
if ($tierFilter !== 'all') { $where[] = 't.tier = ?';     $params[] = $tierFilter; $types .= 's'; }
if ($search)               { $where[] = '(t.name LIKE ? OR t.bio LIKE ? OR t.category LIKE ?)'; $s = '%' . addcslashes($search, '%_\\') . '%'; $params = array_merge($params, [$s,$s,$s]); $types .= 'sss'; }

$sql    = 'SELECT * FROM talent t WHERE ' . implode(' AND ', $where) . ' ORDER BY t.is_featured DESC, t.name ASC';
$talent = dbFetchAll($sql, $params, $types);

$categories = getCategories();
$tiers      = getTiers();

require_once 'includes/header.php';
?>

<!-- Page Hero -->
<section class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-3"><li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li><li class="breadcrumb-item active">Our Talent</li></ol></nav>
    <h1>Our <span style="color:var(--gold)">Talent</span> Roster</h1>
    <p>Exceptional South African voices, ready to partner with your brand.</p>
  </div>
</section>

<section style="padding:4rem 0;">
  <div class="container">

    <!-- Filters -->
    <div class="admin-card mb-4">
      <div class="admin-card-body">
        <form method="GET" class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label">Search Talent</label>
            <div class="search-box">
              <i class="bi bi-search search-icon"></i>
              <input type="text" name="q" class="form-control" placeholder="Name, skill, category…" value="<?= e($search) ?>">
            </div>
          </div>
          <div class="col-md-3">
            <label class="form-label">Category</label>
            <select name="category" class="form-select">
              <option value="all">All Categories</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= e($c) ?>" <?= ($catFilter === $c) ? 'selected' : '' ?>><?= e($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Influencer Tier</label>
            <select name="tier" class="form-select">
              <option value="all">All Tiers</option>
              <?php foreach ($tiers as $key => $t): ?>
                <option value="<?= e($key) ?>" <?= ($tierFilter === $key) ? 'selected' : '' ?>><?= e($t['label']) ?> — <?= e($t['range']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary-brand w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button>
            <?php if ($catFilter !== 'all' || $tierFilter !== 'all' || $search): ?>
              <a href="<?= SITE_URL ?>/talent.php" class="btn btn-outline-secondary"><i class="bi bi-x"></i></a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>

    <!-- Results count -->
    <?php if ($talent): ?>
      <p class="text-muted mb-4 small"><strong><?= count($talent) ?></strong> talent member<?= count($talent) !== 1 ? 's' : '' ?> found</p>
    <?php endif; ?>

    <!-- Grid -->
    <div class="row g-4">
      <?php if ($talent): ?>
        <?php foreach ($talent as $t): ?>
        <div class="col-sm-6 col-lg-4"><?= renderTalentCard($t, 'list') ?></div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="col-12 text-center py-5">
          <i class="bi bi-person-x" style="font-size:3rem;color:var(--border);"></i>
          <h5 class="mt-3 text-muted">No talent found</h5>
          <p class="text-muted small">Try adjusting your search or filters, or <a href="<?= SITE_URL ?>/talent.php">view all talent</a>.</p>
        </div>
      <?php endif; ?>
    </div>

  </div>
</section>

<!-- CTA for talent -->
<section class="py-5 bg-light-rose">
  <div class="container text-center">
    <h4>Are you a South African creative looking for opportunities?</h4>
    <p class="text-muted mb-4">Apply to join the AfriAsante roster and unlock access to brand partnerships and campaigns.</p>
    <a href="<?= SITE_URL ?>/apply.php" class="btn btn-primary-brand">
      <i class="bi bi-person-plus-fill me-1"></i> Apply to Join the Agency
    </a>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
