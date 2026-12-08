<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

const CAMPAIGNS_PER_PAGE = 6;

$sorts = [
    'newest' => ['Newest first',  'c.is_featured DESC, COALESCE(c.start_date, c.created_at) DESC, c.id DESC'],
    'oldest' => ['Oldest first',  'COALESCE(c.start_date, c.created_at) ASC, c.id ASC'],
    'liked'  => ['Most liked',    'c.likes_count DESC, c.id DESC'],
    'az'     => ['A to Z',        'c.title ASC'],
];

$q      = mb_substr(trim(qs('q')), 0, 100);
$type   = mb_substr(qs('type'), 0, 100);
$year   = (int)qs('year');
$loc    = mb_substr(qs('location'), 0, 150);
$sort   = array_key_exists(qs('sort'), $sorts) ? qs('sort') : 'newest';
$page   = max(1, (int)qs('page', '1'));

$where = ["c.status = 'published'"]; $params = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = "(c.title LIKE ? OR c.client_name LIKE ? OR c.summary LIKE ? OR c.description LIKE ? OR c.nature LIKE ? OR c.objective LIKE ? OR c.campaign_type LIKE ? OR c.location LIKE ? OR c.talent_names LIKE ?
                 OR EXISTS (SELECT 1 FROM campaign_talent ct JOIN talent t ON t.id = ct.talent_id WHERE ct.campaign_id = c.id AND t.name LIKE ?))";
    array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like);
}
if ($type !== '') { $where[] = 'c.campaign_type = ?'; $params[] = $type; }
if ($loc !== '')  { $where[] = 'c.location = ?';      $params[] = $loc; }
if ($year > 1900 && $year < 2200) {
    $where[] = "(c.start_date IS NOT NULL AND YEAR(c.start_date) <= ? AND COALESCE(YEAR(c.end_date), IF(c.is_ongoing = 1, YEAR(CURDATE()), YEAR(c.start_date))) >= ?)";
    array_push($params, $year, $year);
}
$whereSql = implode(' AND ', $where);

$total = (int) dbValue("SELECT COUNT(*) FROM campaigns c WHERE $whereSql", $params, 0);
$pg    = paginate($total, CAMPAIGNS_PER_PAGE, $page);
$rows  = attachCampaignPeople(dbFetchAll(
    "SELECT c.* FROM campaigns c WHERE $whereSql ORDER BY {$sorts[$sort][1]} LIMIT " . CAMPAIGNS_PER_PAGE . " OFFSET " . (int)$pg['offset'], $params));
$liked = likedCampaignIds(array_map(fn($c) => (int)$c['id'], $rows));

$cardsHtml = '';
foreach ($rows as $c) $cardsHtml .= '<div class="col-md-6 col-lg-4 fade-up">' . renderCampaignCard($c, $liked) . '</div>';
$countLabel = $total === 0 ? 'No campaigns found' : ($total . ' campaign' . ($total === 1 ? '' : 's') . ' found');

// AJAX: used by live search, filters and "Load more"
if (qs('ajax') === '1') {
    header('Content-Type: application/json');
    echo json_encode(['html' => $cardsHtml, 'count' => $total, 'count_label' => $countLabel, 'has_more' => $pg['current'] < $pg['pages'], 'page' => $pg['current']]);
    exit;
}

// Filter options (only values that exist on published campaigns)
$types = array_column(dbFetchAll("SELECT DISTINCT campaign_type FROM campaigns WHERE status='published' AND campaign_type <> '' ORDER BY campaign_type"), 'campaign_type');
$locs  = array_column(dbFetchAll("SELECT DISTINCT location FROM campaigns WHERE status='published' AND location <> '' ORDER BY location"), 'location');
$yr    = dbFetchOne("SELECT MIN(YEAR(start_date)) a, MAX(GREATEST(YEAR(start_date), COALESCE(YEAR(end_date), IF(is_ongoing = 1, YEAR(CURDATE()), 0)))) b FROM campaigns WHERE status='published' AND start_date IS NOT NULL");
$years = ($yr && $yr['a']) ? range((int)$yr['b'], (int)$yr['a']) : [];

$pageTitle = 'Campaigns';
$pageDesc  = 'Explore AfriAsante campaigns that connected exceptional South African talent with leading brands.';
$activeFilters = ($q !== '' || $type !== '' || $year || $loc !== '');
require_once 'includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-3"><li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li><li class="breadcrumb-item active">Campaigns</li></ol></nav>
    <h1>Our <span style="color:var(--gold)">Campaigns</span></h1>
    <p>Explore our past and ongoing campaigns that have connected exceptional talent with leading brands to create impact and drive results.</p>
  </div>
</section>

<section class="campaigns-section">
  <div class="container">

    <form id="campaignFilters" class="campaign-filters" action="<?= SITE_URL ?>/campaigns.php" method="GET" role="search" aria-label="Search and filter campaigns">
      <div class="campaign-search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <label for="cpSearch" class="visually-hidden">Search campaigns</label>
        <input id="cpSearch" type="search" name="q" value="<?= e($q) ?>" placeholder="Search by campaign, brand, talent or keyword" autocomplete="off" maxlength="100">
      </div>
      <div class="campaign-selects">
        <label class="cp-select"><i class="bi bi-grid-fill" aria-hidden="true"></i><span class="visually-hidden">Type of campaign</span>
          <select name="type"><option value="">Types of Campaigns</option>
            <?php foreach ($types as $t): ?><option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
          </select></label>
        <label class="cp-select"><i class="bi bi-calendar3" aria-hidden="true"></i><span class="visually-hidden">Year of campaign</span>
          <select name="year"><option value="">Date of Campaign</option>
            <?php foreach ($years as $y): ?><option value="<?= (int)$y ?>" <?= $year === (int)$y ? 'selected' : '' ?>><?= (int)$y ?></option><?php endforeach; ?>
          </select></label>
        <?php if ($locs): ?>
        <label class="cp-select"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span class="visually-hidden">Location of campaign</span>
          <select name="location"><option value="">Location of Campaign</option>
            <?php foreach ($locs as $l): ?><option value="<?= e($l) ?>" <?= $loc === $l ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
          </select></label>
        <?php endif; ?>
        <label class="cp-select"><i class="bi bi-sort-down" aria-hidden="true"></i><span class="visually-hidden">Sort campaigns</span>
          <select name="sort"><?php foreach ($sorts as $k => $s): ?><option value="<?= e($k) ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($s[0]) ?></option><?php endforeach; ?></select></label>
      </div>
      <noscript><button class="btn btn-primary-brand mt-2" type="submit">Search</button></noscript>
    </form>

    <div class="campaign-meta">
      <p id="campaignCount" class="mb-0" aria-live="polite"><?= e($countLabel) ?></p>
      <a href="<?= SITE_URL ?>/campaigns.php" id="campaignClear" class="campaign-clear <?= $activeFilters ? '' : 'd-none' ?>"><i class="bi bi-x-circle me-1"></i>Clear filters</a>
    </div>

    <div class="row g-4" id="campaignGrid" aria-busy="false"><?= $cardsHtml ?></div>

    <div id="campaignEmpty" class="campaign-empty <?= $total ? 'd-none' : '' ?>">
      <i class="bi bi-search" aria-hidden="true"></i>
      <h4>No campaigns match your search</h4>
      <p class="text-muted">Try a different keyword or clear the filters.</p>
    </div>

    <div class="text-center mt-5">
      <a href="?page=<?= $pg['current'] + 1 ?>" id="loadMoreCampaigns" data-page="<?= (int)$pg['current'] ?>" class="btn btn-primary-brand btn-lg <?= $pg['current'] < $pg['pages'] ? '' : 'd-none' ?>">
        Load More Campaigns <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
      </a>
    </div>
  </div>
</section>

<section class="cta-banner">
  <div class="container text-center">
    <h2 class="section-title" style="color:#fff;">Have a campaign in mind?</h2>
    <p class="mx-auto my-3" style="max-width:520px;">Tell us about your brand and goals. We will match you with the right talent and manage the campaign from concept to delivery.</p>
    <div class="d-flex justify-content-center gap-3 flex-wrap">
      <a href="<?= e(whatsappUrl('Hello AfriAsante! I would like to start a campaign.')) ?>" target="_blank" rel="noopener" class="btn btn-gold btn-lg"><i class="bi bi-whatsapp me-1"></i> Start a Campaign</a>
      <a href="<?= SITE_URL ?>/contact.php" class="btn btn-outline-brand btn-lg" style="color:#fff!important;border-color:rgba(255,255,255,.3)">Contact Us</a>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
