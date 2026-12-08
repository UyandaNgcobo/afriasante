<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$slug = mb_substr(qs('slug'), 0, 200);
$c = dbFetchOne('SELECT * FROM campaigns WHERE slug = ?', [$slug]);
// Drafts are only visible to a signed-in admin (preview).
if (!$c || ($c['status'] !== 'published' && !isLoggedIn())) {
    http_response_code(404);
    $pageTitle = 'Campaign not found';
    require_once 'includes/header.php';
    echo '<section class="page-intro"><div class="container text-center"><h1 class="page-intro-title">Campaign not found</h1><p class="page-intro-sub">This campaign may have been moved or removed.</p><a class="btn btn-primary-brand" href="' . SITE_URL . '/campaigns.php">Browse all campaigns</a></div></section>';
    require_once 'includes/footer.php';
    exit;
}

[$c] = attachCampaignPeople([$c]);
$gallery = dbFetchAll('SELECT * FROM campaign_images WHERE campaign_id = ? ORDER BY sort_order, id', [$c['id']]);
$liked   = likedCampaignIds([(int)$c['id']]);
$reviews = fetchTestimonials('t.campaign_id = ?', [(int)$c['id']], 't.is_featured DESC, t.sort_order ASC, t.created_at DESC', 3);
$related = attachCampaignPeople(dbFetchAll("SELECT * FROM campaigns WHERE status='published' AND id <> ? ORDER BY (campaign_type = ?) DESC, COALESCE(start_date, created_at) DESC LIMIT 3", [$c['id'], (string)$c['campaign_type']]));
$relLiked = likedCampaignIds(array_map(fn($r) => (int)$r['id'], $related));

$pageTitle = $c['title'];
$pageDesc  = mb_substr($c['summary'] ?: strip_tags((string)$c['description']), 0, 160);
if (!empty($c['cover_image'])) $ogImage = mediaUrl($c['cover_image']);
$facts = array_filter([
    ['bi-building',       'Client',    $c['client_name']],
    ['bi-megaphone',      'Campaign',  $c['nature']],
    ['bi-calendar3',      'Timeline',  campaignDateLabel($c) . (!empty($c['is_ongoing']) && empty($c['timeline_label']) ? '' : '')],
    ['bi-geo-alt',        'Location',  $c['location']],
    ['bi-bullseye',       'Objective', $c['objective']],
], fn($f) => trim((string)$f[2]) !== '');
require_once 'includes/header.php';
?>

<?php if ($c['status'] !== 'published'): ?>
  <div class="alert alert-warning rounded-0 mb-0 text-center">Draft preview. Visitors cannot see this campaign until you publish it.</div>
<?php endif; ?>

<section class="campaign-hero">
  <?php if (!empty($c['cover_image']) && is_file(AF_ROOT . '/' . $c['cover_image'])): ?>
    <img class="campaign-hero-img" src="<?= e(mediaUrl($c['cover_image'])) ?>" alt="" width="1600" height="700">
  <?php endif; ?>
  <div class="campaign-hero-shade"></div>
  <div class="container campaign-hero-content">
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-3">
      <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/campaigns.php">Campaigns</a></li>
      <li class="breadcrumb-item active" aria-current="page"><?= e($c['title']) ?></li>
    </ol></nav>
    <div class="campaign-type campaign-type-light"><?= e(campaignTypeLabel($c)) ?></div>
    <h1><?= e($c['title']) ?></h1>
    <?php if (!empty($c['summary'])): ?><p class="campaign-hero-sub"><?= e($c['summary']) ?></p><?php endif; ?>
    <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
      <?= renderLikeButton($c, in_array((int)$c['id'], $liked, true)) ?>
      <button type="button" class="btn btn-sm campaign-share" data-copy-link="<?= e(campaignUrl($c)) ?>"><i class="bi bi-link-45deg me-1"></i>Copy link</button>
      <?php if (safeUrl($c['external_url'] ?? '')): ?>
        <a class="btn btn-sm campaign-share" href="<?= e(safeUrl($c['external_url'])) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i>See it live</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<section style="padding:4rem 0;">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <?php if (!empty($c['description'])): ?>
          <h2 class="section-title mb-3" style="font-size:1.8rem;">About this <span>campaign</span></h2>
          <div class="title-underline"></div>
          <div class="campaign-prose"><?= nl2br(e($c['description'])) ?></div>
        <?php endif; ?>

        <?php if (!empty($c['results'])): ?>
          <div class="campaign-results">
            <h3><i class="bi bi-graph-up-arrow me-2"></i>Results</h3>
            <ul>
              <?php foreach (preg_split('/\R/', $c['results']) as $line): if (trim($line) === '') continue; ?>
                <li><?= e(ltrim(trim($line), "-• ")) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <?php if ($gallery): ?>
          <h3 class="mt-5 mb-3" style="font-size:1.4rem;">Gallery</h3>
          <div class="campaign-gallery">
            <?php foreach ($gallery as $g): if (!is_file(AF_ROOT . '/' . $g['image'])) continue; ?>
              <a href="<?= e(mediaUrl($g['image'])) ?>" data-lightbox data-caption="<?= e($g['caption'] ?? '') ?>" aria-label="Open image<?= $g['caption'] ? ': ' . e($g['caption']) : '' ?>">
                <img src="<?= e(mediaUrl($g['image'])) ?>" alt="<?= e($g['caption'] ?: $c['title']) ?>" loading="lazy" width="400" height="300">
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <aside class="col-lg-4">
        <div class="campaign-facts">
          <h3>Campaign details</h3>
          <dl>
            <?php foreach ($facts as [$icon, $label, $val]): ?>
              <div><dt><i class="bi <?= e($icon) ?>" aria-hidden="true"></i> <?= e($label) ?></dt><dd><?= e($val) ?></dd></div>
            <?php endforeach; ?>
          </dl>
          <?php if ($c['people']): ?>
            <h3 class="mt-4">Talent involved</h3>
            <ul class="campaign-people">
              <?php foreach ($c['people'] as $p): ?>
                <li>
                  <?= !empty($p['photo']) ? '<img src="' . e(mediaUrl($p['photo'])) . '" alt="" width="36" height="36" loading="lazy">' : '<span class="cp-avatar-initials">' . e(initials($p['name'])) . '</span>' ?>
                  <?php if (!empty($p['talent_id'])): ?><a href="<?= SITE_URL ?>/talent-profile.php?id=<?= (int)$p['talent_id'] ?>"><?= e($p['name']) ?></a><?php else: ?><span><?= e($p['name']) ?></span><?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <a class="btn btn-primary-brand w-100 mt-4" target="_blank" rel="noopener" href="<?= e(whatsappUrl('Hello AfriAsante! I saw the "' . $c['title'] . '" campaign and would like to discuss something similar.')) ?>"><i class="bi bi-whatsapp me-1"></i> Plan a similar campaign</a>
        </div>
      </aside>
    </div>

    <?php if ($reviews): ?>
      <div class="mt-5 pt-4">
        <h3 class="mb-4" style="font-size:1.5rem;">What partners said about this campaign</h3>
        <div class="row g-4"><?php foreach ($reviews as $t): ?><div class="col-md-6 col-lg-4"><?= renderTestimonialCard($t, false) ?></div><?php endforeach; ?></div>
      </div>
    <?php endif; ?>

    <?php if ($related): ?>
      <div class="mt-5 pt-4">
        <h3 class="mb-4" style="font-size:1.5rem;">More campaigns</h3>
        <div class="row g-4"><?php foreach ($related as $r): ?><div class="col-md-6 col-lg-4"><?= renderCampaignCard($r, $relLiked) ?></div><?php endforeach; ?></div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
