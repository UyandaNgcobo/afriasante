<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$id     = (int)($_GET['id'] ?? 0);
$talent = dbFetchOne("SELECT * FROM talent WHERE id = ? AND status = 'active'", [$id], 'i');

if (!$talent) {
    header('Location: ' . SITE_URL . '/talent.php');
    exit;
}

$pageTitle = $talent['name'];
$pageDesc  = mb_substr($talent['bio'] ?? '', 0, 160);
$ogImage   = mediaUrl($talent['photo'] ?? '');

// Related talent
$related = dbFetchAll(
    "SELECT * FROM talent WHERE category = ? AND id != ? AND status = 'active' ORDER BY RAND() LIMIT 3",
    [$talent['category'], $id]
);

$talentCampaigns = attachCampaignPeople(dbFetchAll("SELECT c.* FROM campaigns c JOIN campaign_talent ct ON ct.campaign_id = c.id WHERE ct.talent_id = ? AND c.status='published' ORDER BY c.start_date DESC LIMIT 6", [$id]));
$tcLiked = likedCampaignIds(array_map(fn($c) => (int)$c['id'], $talentCampaigns));
require_once 'includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-2"><li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li><li class="breadcrumb-item"><a href="<?= SITE_URL ?>/talent.php">Talent</a></li><li class="breadcrumb-item active"><?= e($talent['name']) ?></li></ol></nav>
    <h1><?= e($talent['name']) ?></h1>
    <p><?= e($talent['category']) ?></p>
  </div>
</section>

<section style="padding:4rem 0;">
  <div class="container">
    <div class="row g-5">

      <!-- Profile Card -->
      <div class="col-lg-4">
        <div style="border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow-lg);">
          <img src="<?= e(mediaUrl($talent['photo'] ?? '')) ?>" alt="<?= e($talent['name']) ?>" class="profile-hero" width="600" height="700">
          <div class="profile-card">
            <h3 style="font-size:1.5rem;margin-bottom:.25rem;"><?= e($talent['name']) ?></h3>
            <p style="color:var(--primary);font-size:.85rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;"><?= e($talent['category']) ?></p>

            <div class="divider my-3"></div>

            <div class="d-flex flex-wrap gap-2 mb-3">
              <span class="badge" style="background:var(--light-rose);color:var(--primary);font-size:.78rem;"><?= getTierLabel($talent['tier'] ?? 'micro') ?></span>
              <?php if (!empty($talent['follower_count'])): ?>
                <span class="badge" style="background:var(--off-white);color:var(--dark);font-size:.78rem;"><i class="bi bi-people me-1"></i><?= number_format($talent['follower_count']) ?></span>
              <?php endif; ?>
            </div>

            <!-- Social links -->
            <?php if (!empty($talent['instagram']) || !empty($talent['tiktok']) || !empty($talent['youtube']) || !empty($talent['twitter'])): ?>
            <div class="profile-social d-flex gap-2 mb-4">
              <?php if (safeUrl($talent['instagram'] ?? '')): ?><a href="<?= e(safeUrl($talent['instagram'])) ?>" target="_blank" rel="noopener" title="Instagram"><i class="bi bi-instagram"></i></a><?php endif; ?>
              <?php if (safeUrl($talent['tiktok'] ?? '')): ?><a href="<?= e(safeUrl($talent['tiktok'])) ?>" target="_blank" rel="noopener" title="TikTok"><i class="bi bi-tiktok"></i></a><?php endif; ?>
              <?php if (safeUrl($talent['youtube'] ?? '')): ?><a href="<?= e(safeUrl($talent['youtube'])) ?>" target="_blank" rel="noopener" title="YouTube"><i class="bi bi-youtube"></i></a><?php endif; ?>
              <?php if (safeUrl($talent['twitter'] ?? '')): ?><a href="<?= e(safeUrl($talent['twitter'])) ?>" target="_blank" rel="noopener" title="X / Twitter"><i class="bi bi-twitter-x"></i></a><?php endif; ?>
            </div>
            <?php endif; ?>

            <a href="<?= e(whatsappUrl("Hello AfriAsante! I'm interested in booking {$talent['name']} for a campaign. Could you please share their rate card and availability?")) ?>" target="_blank" rel="noopener" class="btn btn-primary-brand w-100">
              <i class="bi bi-whatsapp me-1"></i> Book This Talent
            </a>
            <a href="<?= SITE_URL ?>/contact.php" class="btn btn-outline-brand w-100 mt-2">
              <i class="bi bi-envelope me-1"></i> Send Enquiry
            </a>
          </div>
        </div>
      </div>

      <!-- Profile Details -->
      <div class="col-lg-8">
        <span class="section-label">Profile</span>
        <h2 class="section-title mb-3">About <span><?= e($talent['name']) ?></span></h2>
        <div class="title-underline"></div>

        <p style="font-size:1rem;line-height:1.9;color:var(--charcoal);"><?= nl2br(e($talent['bio'])) ?></p>

        <?php if (!empty($talent['achievements'])): ?>
        <div class="mt-4">
          <h5 style="font-size:1rem;margin-bottom:1rem;color:var(--primary);">Key Highlights</h5>
          <ul style="padding-left:1.25rem;color:var(--charcoal);">
            <?php foreach (explode("\n", $talent['achievements']) as $ach): ?>
              <?php if (trim($ach)): ?><li style="margin-bottom:.5rem;font-size:.95rem;"><?= e(trim($ach)) ?></li><?php endif; ?>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>

        <?php if (!empty($talent['services'])): ?>
        <div class="mt-4">
          <h5 style="font-size:1rem;margin-bottom:1rem;">Services Offered</h5>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach (explode(',', $talent['services']) as $svc): ?>
              <span class="filter-chip active" style="cursor:default;"><?= e(trim($svc)) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Rate card teaser -->
        <div class="mt-5 p-4 rounded-3" style="background:var(--light-rose);border-left:4px solid var(--primary);">
          <div class="d-flex align-items-start gap-3">
            <i class="bi bi-file-earmark-text" style="font-size:1.5rem;color:var(--primary);flex-shrink:0;"></i>
            <div>
              <h6 style="margin-bottom:.35rem;">Rate Card Available on Request</h6>
              <p style="font-size:.875rem;color:var(--muted);margin:0;">Pricing is tailored to campaign type, duration and deliverables. Contact AfriAsante to receive this talent's full rate card.</p>
              <a href="<?= e(whatsappUrl("Hello! Please send me the rate card for {$talent['name']}.")) ?>" target="_blank" rel="noopener"
                 class="btn btn-primary-brand btn-sm mt-3">
                <i class="bi bi-whatsapp me-1"></i> Request Rate Card
              </a>
            </div>
          </div>
        </div>

        <?php if (safeUrl($talent['portfolio_url'] ?? '')): ?>
        <div class="mt-4">
          <a href="<?= e(safeUrl($talent['portfolio_url'])) ?>" target="_blank" rel="noopener" class="btn btn-outline-brand">
            <i class="bi bi-folder2-open me-1"></i> View Portfolio / Showreel
          </a>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($talentCampaigns): ?>
    <div class="mt-5 pt-4">
      <h4 class="mb-4">Campaigns with <?= e($talent['name']) ?></h4>
      <div class="row g-4">
        <?php foreach ($talentCampaigns as $c): ?><div class="col-md-6 col-lg-4"><?= renderCampaignCard($c, $tcLiked) ?></div><?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Related talent -->
    <?php if ($related): ?>
    <div class="mt-5 pt-4">
      <h4 class="mb-4">More <?= e($talent['category']) ?> Talent</h4>
      <div class="row g-4">
        <?php foreach ($related as $r): ?>
        <div class="col-md-4"><?= renderTalentCard($r, 'mini') ?></div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
