<?php
/**
 * Reusable, database-driven UI components.
 * New sections must render through helpers like these and never hardcode content in HTML.
 */
require_once __DIR__ . '/functions.php';

// ── Stars ─────────────────────────────────────
function renderStars(int $rating, string $class = ''): string {
    $rating = max(0, min(5, $rating));
    $h = '<span class="af-stars ' . e($class) . '" role="img" aria-label="Rated ' . $rating . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) $h .= '<i class="bi ' . ($i <= $rating ? 'bi-star-fill' : 'bi-star') . '" aria-hidden="true"></i>';
    return $h . '</span>';
}

// ── Talent card (same markup/CSS as the original design) ──
// $variant: 'home' (Instagram + View Profile), 'list' (all socials + followers), 'mini' (related talent)
function renderTalentCard(array $t, string $variant = 'list'): string {
    $url   = SITE_URL . '/talent-profile.php?id=' . (int)$t['id'];
    $photo = mediaUrl($t['photo'] ?? '');
    ob_start(); ?>
<div class="talent-card position-relative">
  <div class="talent-card-img">
    <img src="<?= e($photo) ?>" alt="<?= e($t['name']) ?>" loading="lazy" width="400" height="320">
    <span class="talent-tier-badge"><?= e(getTierLabel($t['tier'] ?? 'micro')) ?></span>
    <?php if ($variant !== 'mini'): ?>
    <div class="talent-overlay">
      <div class="talent-overlay-links">
        <?php if ($variant === 'home'): ?>
          <?php if (safeUrl($t['instagram'] ?? '')): ?><a href="<?= e(safeUrl($t['instagram'])) ?>" target="_blank" rel="noopener"><i class="bi bi-instagram me-1"></i> Instagram</a><?php endif; ?>
          <a href="<?= e($url) ?>">View Profile</a>
        <?php else: ?>
          <?php if (safeUrl($t['instagram'] ?? '')): ?><a href="<?= e(safeUrl($t['instagram'])) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a><?php endif; ?>
          <?php if (safeUrl($t['tiktok'] ?? '')): ?><a href="<?= e(safeUrl($t['tiktok'])) ?>" target="_blank" rel="noopener" aria-label="TikTok"><i class="bi bi-tiktok"></i></a><?php endif; ?>
          <?php if (safeUrl($t['youtube'] ?? '')): ?><a href="<?= e(safeUrl($t['youtube'])) ?>" target="_blank" rel="noopener" aria-label="YouTube"><i class="bi bi-youtube"></i></a><?php endif; ?>
          <a href="<?= e($url) ?>"><i class="bi bi-eye me-1"></i> View</a>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <div class="talent-card-body">
    <div class="talent-card-cat"><?= e($t['category'] ?? '') ?></div>
    <div class="talent-card-name"><a href="<?= e($url) ?>" class="stretched-link card-name-link"><?= e($t['name']) ?></a></div>
    <?php if ($variant !== 'mini'): ?>
      <div class="talent-card-bio"><?= e($t['bio'] ?? '') ?></div>
      <?php if ($variant === 'list' && !empty($t['follower_count'])): ?>
        <div class="mt-2 d-flex align-items-center gap-1" style="font-size:.8rem;color:var(--muted);">
          <i class="bi bi-people text-primary-brand"></i> <?= number_format((int)$t['follower_count']) ?> followers
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<?php return ob_get_clean();
}

// ── Team card (About page) ────────────────────
function renderTeamCard(array $m): string {
    ob_start(); ?>
<div class="team-card">
  <img src="<?= e(mediaUrl($m['photo'] ?? '')) ?>" alt="<?= e($m['name']) ?>" loading="lazy" width="400" height="280">
  <div class="team-card-body">
    <h5><?= e($m['name']) ?></h5>
    <p class="team-role"><?= e($m['role']) ?></p>
    <?php if (!empty($m['bio'])): ?><p class="team-bio"><?= e($m['bio']) ?></p><?php endif; ?>
  </div>
</div>
<?php return ob_get_clean();
}

// ── Campaigns ─────────────────────────────────

/** Adds ['people' => [...], 'people_total' => n] to each campaign row (roster talent first, then named guests). */
function attachCampaignPeople(array $campaigns): array {
    if (!$campaigns) return $campaigns;
    $ids = array_map(fn($c) => (int)$c['id'], $campaigns);
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $rows = dbFetchAll("SELECT ct.campaign_id, t.id, t.name, t.photo FROM campaign_talent ct JOIN talent t ON t.id = ct.talent_id
                        WHERE ct.campaign_id IN ($in) AND t.status = 'active' ORDER BY ct.sort_order, t.name", $ids);
    $by = [];
    foreach ($rows as $r) $by[$r['campaign_id']][] = ['name' => $r['name'], 'photo' => $r['photo'], 'talent_id' => (int)$r['id']];
    foreach ($campaigns as &$c) {
        $people = $by[$c['id']] ?? [];
        foreach (array_filter(array_map('trim', explode(',', (string)($c['talent_names'] ?? '')))) as $n) $people[] = ['name' => $n, 'photo' => null, 'talent_id' => 0];
        $c['people'] = $people;
        $c['people_total'] = count($people);
    }
    return $campaigns;
}

/** Set of campaign ids the current visitor has already liked. */
function likedCampaignIds(array $campaignIds): array {
    if (!$campaignIds) return [];
    $in = implode(',', array_fill(0, count($campaignIds), '?'));
    $rows = dbFetchAll("SELECT campaign_id FROM campaign_likes WHERE voter_hash = ? AND campaign_id IN ($in)", array_merge([voterHash()], $campaignIds));
    return array_column($rows, 'campaign_id');
}

/** Anonymous, stable-enough visitor id for like de-duplication (IP + browser). No personal data is stored. */
function voterHash(): string {
    return hash('sha256', clientIp() . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|afriasante-likes');
}

function campaignUrl(array $c): string {
    return SITE_URL . '/campaign.php?slug=' . rawurlencode($c['slug']);
}

function campaignTypeLabel(array $c): string {
    $t = trim((string)($c['campaign_type'] ?? ''));
    if ($t === '') return 'Campaign';
    return preg_match('/campaign$/i', $t) ? $t : $t . ' Campaign';
}

function campaignDateLabel(array $c): string {
    if (!empty($c['timeline_label'])) return $c['timeline_label'];
    if (empty($c['start_date'])) return '';
    $s = date('F Y', strtotime($c['start_date']));
    if (!empty($c['is_ongoing'])) return $s . ' – Present';
    if (!empty($c['end_date']) && date('Ym', strtotime($c['end_date'])) !== date('Ym', strtotime($c['start_date']))) return $s . ' – ' . date('F Y', strtotime($c['end_date']));
    return $s;
}

function renderAvatarStack(array $people, int $show = 3): string {
    $h = '<div class="cp-avatars" aria-label="' . e(count($people)) . ' talent involved">';
    foreach (array_slice($people, 0, $show) as $p) {
        $h .= !empty($p['photo'])
            ? '<img src="' . e(mediaUrl($p['photo'])) . '" alt="' . e($p['name']) . '" title="' . e($p['name']) . '" loading="lazy" width="32" height="32">'
            : '<span class="cp-avatar-initials" title="' . e($p['name']) . '">' . e(initials($p['name'])) . '</span>';
    }
    if (count($people) > $show) $h .= '<span class="cp-avatar-more">+' . (count($people) - $show) . '</span>';
    return $h . '</div>';
}

function renderLikeButton(array $c, bool $liked): string {
    return '<button type="button" class="cp-like' . ($liked ? ' is-liked' : '') . '" data-campaign-like="' . (int)$c['id'] . '"'
         . ' aria-pressed="' . ($liked ? 'true' : 'false') . '" aria-label="' . ($liked ? 'Unlike' : 'Like') . ' ' . e($c['title']) . '">'
         . '<i class="bi ' . ($liked ? 'bi-heart-fill' : 'bi-heart') . '" aria-hidden="true"></i> <span class="cp-like-count">' . (int)$c['likes_count'] . '</span></button>';
}

function renderCampaignCard(array $c, array $likedIds = []): string {
    $url = campaignUrl($c);
    ob_start(); ?>
<article class="campaign-card position-relative">
  <div class="campaign-card-img">
    <?php if (!empty($c['cover_image']) && is_file(AF_ROOT . '/' . $c['cover_image'])): ?>
      <img src="<?= e(mediaUrl($c['cover_image'])) ?>" alt="<?= e($c['title']) ?>" loading="lazy" width="600" height="320">
    <?php else: ?>
      <div class="campaign-cover-fallback" aria-hidden="true"><span><?= e(initials($c['client_name'] ?: $c['title'])) ?></span></div>
    <?php endif; ?>
    <?php if (!empty($c['is_featured'])): ?><span class="campaign-featured-badge"><i class="bi bi-star-fill me-1"></i>Featured</span><?php endif; ?>
  </div>
  <div class="campaign-card-body">
    <div class="campaign-type"><?= e(campaignTypeLabel($c)) ?></div>
    <h3 class="campaign-title"><a href="<?= e($url) ?>" class="stretched-link card-name-link"><?= e($c['title']) ?></a></h3>
    <p class="campaign-summary"><?= e($c['summary'] ?: ($c['nature'] ?? '')) ?></p>
    <div class="campaign-card-foot">
      <?= renderLikeButton($c, in_array((int)$c['id'], $likedIds, true)) ?>
      <?php if (!empty($c['people'])): ?><?= renderAvatarStack($c['people']) ?><?php endif; ?>
      <span class="campaign-view">View Campaign <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </div>
  </div>
</article>
<?php return ob_get_clean();
}

// ── Testimonials ──────────────────────────────
function renderTestimonialCard(array $t, bool $showCampaign = true): string {
    $byline = trim(($t['author_role'] ?? '') . (($t['author_role'] ?? '') && ($t['company'] ?? '') ? ', ' : '') . ($t['company'] ?? ''));
    ob_start(); ?>
<figure class="testimonial-card<?= !empty($t['is_featured']) ? ' is-featured' : '' ?>">
  <i class="bi bi-quote testimonial-mark" aria-hidden="true"></i>
  <?= renderStars((int)$t['rating']) ?>
  <blockquote class="testimonial-quote"><?= nl2br(e($t['quote'])) ?></blockquote>
  <figcaption class="testimonial-author">
    <?php if (!empty($t['photo']) && is_file(AF_ROOT . '/' . $t['photo'])): ?>
      <img src="<?= e(mediaUrl($t['photo'])) ?>" alt="<?= e($t['author_name']) ?>" loading="lazy" width="52" height="52">
    <?php else: ?>
      <span class="testimonial-initials" aria-hidden="true"><?= e(initials($t['author_name'])) ?></span>
    <?php endif; ?>
    <span>
      <strong><?= e($t['author_name']) ?></strong>
      <?php if ($byline): ?><small><?= e($byline) ?></small><?php endif; ?>
      <?php if ($showCampaign && !empty($t['campaign_title'])): ?>
        <small class="testimonial-campaign"><a href="<?= e(SITE_URL . '/campaign.php?slug=' . rawurlencode($t['campaign_slug'])) ?>"><?= e($t['campaign_title']) ?></a></small>
      <?php endif; ?>
    </span>
  </figcaption>
</figure>
<?php return ob_get_clean();
}

/** Published testimonials with their linked campaign title/slug. */
function fetchTestimonials(string $where = '', array $params = [], string $order = 't.is_featured DESC, t.sort_order ASC, t.created_at DESC', int $limit = 0, int $offset = 0): array {
    $sql = "SELECT t.*, c.title AS campaign_title, c.slug AS campaign_slug
            FROM testimonials t LEFT JOIN campaigns c ON c.id = t.campaign_id AND c.status = 'published'
            WHERE t.status = 'published'" . ($where ? " AND $where" : '') . " ORDER BY $order"
         . ($limit ? ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset : '');
    return dbFetchAll($sql, $params);
}
