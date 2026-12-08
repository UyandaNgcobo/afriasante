<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$pageTitle = 'Home';
$pageDesc  = 'AfriAsante Agency — Celebrating African Talent. We connect purpose-driven brands with influential voices.';

// Featured talent (all content is managed in the admin panel)
$featuredTalent = dbFetchAll(
    "SELECT * FROM talent WHERE status='active' ORDER BY is_featured DESC, created_at DESC LIMIT 6"
);

// Latest campaigns + testimonials + founder(s)
$homeCampaigns = attachCampaignPeople(dbFetchAll("SELECT * FROM campaigns WHERE status='published' ORDER BY is_featured DESC, sort_order ASC, start_date DESC, id DESC LIMIT 3"));
$homeLiked     = likedCampaignIds(array_map(fn($c) => (int)$c['id'], $homeCampaigns));
$homeReviews   = fetchTestimonials('', [], 't.is_featured DESC, t.sort_order ASC, t.created_at DESC', 3);
$founders      = dbFetchAll("SELECT * FROM team_members WHERE status='active' AND show_on_home=1 ORDER BY sort_order ASC, id ASC LIMIT 2");

// Fetch services
$services = dbFetchAll("SELECT * FROM services WHERE status='active' ORDER BY sort_order ASC LIMIT 6");

// Stats (editable in Admin > Site Settings)
$stats = [];
foreach ([1,2,3,4] as $i) $stats[] = ['num' => setting("stat_{$i}_num"), 'label' => setting("stat_{$i}_label")];
$stats = array_values(array_filter($stats, fn($x) => $x['num'] !== ''));

require_once 'includes/header.php';
?>

<!-- ── Preloader ─────────────────────────────── -->
<div id="preloader"><div class="preloader-ring"></div></div>

<!-- ══════════════════════════════════════════════
     HERO
══════════════════════════════════════════════ -->
<section class="hero">
  <div class="hero-grid-accent"></div>
  <div class="container">
    <div class="row align-items-center">

      <div class="col-lg-6">
        <div class="hero-content">
          <p class="hero-eyebrow">Celebrating African Talent</p>
          <h1 class="hero-title">
            Where <span class="accent">Talent</span><br>
            Meets <span class="stroke">Opportunity</span>
          </h1>
          <p class="hero-sub">
            AfriAsante connects purpose-driven brands with influential South African voices who inspire, educate and authentically engage communities.
          </p>
          <div class="d-flex flex-wrap gap-3">
            <a href="<?= SITE_URL ?>/talent.php" class="btn btn-primary-brand btn-lg">
              <i class="bi bi-person-badge"></i> Browse Talent
            </a>
            <a href="<?= e(whatsappUrl('Hello AfriAsante! I am a brand looking to collaborate with your talent.')) ?>"
               target="_blank" class="btn btn-outline-brand btn-lg" style="color:#fff!important;border-color:rgba(255,255,255,.4)">
              <i class="bi bi-whatsapp"></i> Enquire Now
            </a>
          </div>

          <div class="hero-stats">
            <?php foreach ($stats as $s): ?>
            <div>
              <div class="hero-stat-num"><?= e($s['num']) ?></div>
              <div class="hero-stat-label"><?= e($s['label']) ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="col-lg-6 hero-img-wrap">
        <div class="hero-img-frame">
          <img src="<?= e(mediaUrl(setting('home_hero_image') ?: ($featuredTalent[0]['photo'] ?? ''))) ?>" alt="AfriAsante Agency" width="900" height="1002">
        </div>
        <div class="hero-badge">
          <div class="hero-badge-icon"><i class="bi bi-star-fill"></i></div>
          <div class="hero-badge-text">
            <strong>100% South African</strong>
            <span>Owned Agency</span>
          </div>
        </div>
      </div>

    </div>
  </div>

  <div class="scroll-indicator">
    <span>Scroll</span>
    <div class="scroll-dot"></div>
  </div>
</section>

<!-- ══════════════════════════════════════════════
     TRUSTED BY
══════════════════════════════════════════════ -->
<section class="py-4 bg-off-white">
  <div class="container">
    <p class="text-center text-muted small mb-3" style="letter-spacing:3px;text-transform:uppercase;font-size:.72rem;">Brands We've Worked With</p>
    <div class="row justify-content-center align-items-center g-3">
      <?php
        $brands = settingLines('brands_list');
        foreach ($brands as $b):
      ?>
        <div class="col-4 col-sm-3 col-md-auto text-center">
          <span style="font-family:var(--ff-utility);font-size:1rem;letter-spacing:2px;color:var(--muted);white-space:nowrap;"><?= e($b) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════════════════
     ABOUT SNAPSHOT
══════════════════════════════════════════════ -->
<section class="py-6" style="padding:5rem 0;">
  <div class="container">
    <div class="row align-items-center g-5">

      <div class="col-lg-5 fade-up">
        <div style="position:relative;">
          <img src="<?= e(mediaUrl(setting('home_about_image'))) ?>" alt="The AfriAsante team at work" loading="lazy" width="700" height="480" style="border-radius:20px 4px 20px 4px;width:100%;height:480px;object-fit:cover;box-shadow:var(--shadow-lg);">
          <div style="position:absolute;bottom:-20px;right:-20px;background:var(--primary);color:#fff;border-radius:16px;padding:1.5rem;max-width:200px;box-shadow:var(--shadow-lg);">
            <div style="font-family:var(--ff-utility);font-size:2.2rem;line-height:1;"><?= e(setting('stat_1_num', '10+')) ?></div>
            <div style="font-size:.8rem;opacity:.8;margin-top:.25rem;">Years Connecting Brands with Talent</div>
          </div>
        </div>
      </div>

      <div class="col-lg-7 fade-up">
        <span class="section-label">About AfriAsante</span>
        <h2 class="section-title">We <span>Identify, Nurture</span><br>&amp; Empower Good Talent</h2>
        <div class="title-underline"></div>
        <p class="text-muted mb-4" style="font-size:1rem;line-height:1.9;">
          AfriAsante is a forward-thinking, 100% Black-owned South African talent management and brand marketing agency.
          Founded by Wendy Shabangu, we celebrate African talent and connect them with brands that make a difference.
          We manage strategy, negotiations and campaign execution — ensuring mutually beneficial partnerships and measurable results.
        </p>

        <div class="row g-4">
          <div class="col-sm-6">
            <div class="feature-block">
              <div class="feature-block-icon"><i class="bi bi-people-fill"></i></div>
              <div class="feature-block-text">
                <h5>For Businesses</h5>
                <p>Discover and book authentic South African talent for your next campaign, event or brand activation.</p>
              </div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="feature-block">
              <div class="feature-block-icon"><i class="bi bi-star-fill"></i></div>
              <div class="feature-block-text">
                <h5>For Talent</h5>
                <p>Join our growing roster and gain access to brand partnerships, campaigns and professional opportunities.</p>
              </div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="feature-block">
              <div class="feature-block-icon"><i class="bi bi-stars"></i></div>
              <div class="feature-block-text">
                <h5>Strategic Partnerships</h5>
                <p>We build partnerships that deliver impact, elevate your brand and create meaningful connections.</p>
              </div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="feature-block">
              <div class="feature-block-icon"><i class="bi bi-graph-up-arrow"></i></div>
              <div class="feature-block-text">
                <h5>Measurable Results</h5>
                <p>From concept to execution, we ensure campaigns meet your KPIs and brand objectives.</p>
              </div>
            </div>
          </div>
        </div>

        <a href="<?= SITE_URL ?>/about.php" class="btn btn-primary-brand mt-4">
          Learn More About Us <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>

    </div>
  </div>
</section>

<!-- ══════════════════════════════════════════════
     SERVICES
══════════════════════════════════════════════ -->
<section class="py-5 bg-off-white">
  <div class="container">
    <div class="text-center mb-5 fade-up">
      <span class="section-label">What We Offer</span>
      <h2 class="section-title">Our <span>Services</span></h2>
      <div class="title-underline centered"></div>
      <p class="text-muted mx-auto" style="max-width:560px;font-size:.95rem;">From brand activations to influencer campaigns, we offer a full suite of talent management and marketing services.</p>
    </div>

    <div class="row g-4">
      <?php if ($services): ?>
        <?php foreach ($services as $svc): ?>
        <div class="col-md-6 col-lg-4 fade-up">
          <div class="service-card">
            <div class="service-icon"><i class="bi <?= e(preg_match('/^bi-[a-z0-9-]+$/', $svc['icon'] ?? '') ? $svc['icon'] : 'bi-star') ?>"></i></div>
            <h4><?= e($svc['name']) ?></h4>
            <p><?= e($svc['description']) ?></p>
          </div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="col-12 text-center text-muted py-4">Our services are being updated. Please check back soon.</div>
      <?php endif; ?>
    </div>

    <div class="text-center mt-5">
      <a href="<?= SITE_URL ?>/services.php" class="btn btn-outline-brand">
        View All Services <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════════════════
     STATS STRIP
══════════════════════════════════════════════ -->
<section class="stats-strip">
  <div class="container">
    <div class="row g-4 text-center">
      <?php foreach ($stats as $st): ?>
      <div class="col-6 col-md-3 stat-item">
        <div class="stat-number" data-target="<?= (int)preg_replace('/\D/', '', $st['num']) ?>"><?= e($st['num']) ?></div>
        <div class="stat-label"><?= e($st['label']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════════════════
     FEATURED TALENT

══════════════════════════════════════════════ -->
<section style="padding:5rem 0;">
  <div class="container">
    <div class="text-center mb-5 fade-up">
      <span class="section-label">Meet the Roster</span>
      <h2 class="section-title">Our <span>Featured</span> Talent</h2>
      <div class="title-underline centered"></div>
      <p class="text-muted mx-auto" style="max-width:560px;font-size:.95rem;">Explore our roster of exceptional South African talent.</p>
    </div>

    <div class="row g-4">
      <?php if ($featuredTalent): ?>
        <?php foreach ($featuredTalent as $t): ?>
        <div class="col-md-6 col-lg-4 fade-up"><?= renderTalentCard($t, 'home') ?></div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="col-12 text-center text-muted py-4">Our roster is being updated. Please check back soon.</div>
      <?php endif; ?>
    </div>

    <div class="text-center mt-5">
      <a href="<?= SITE_URL ?>/talent.php" class="btn btn-primary-brand btn-lg">
        <i class="bi bi-people-fill me-1"></i> View Full Roster
      </a>
    </div>
  </div>
</section>

<?php if ($founders): ?>
<!-- ══════════════════════════════════════════════
     FOUNDER
══════════════════════════════════════════════ -->
<section class="founder-section">
  <div class="container">
    <?php foreach ($founders as $f): ?>
    <div class="row align-items-center g-5 fade-up">
      <div class="col-lg-4 col-md-5">
        <div class="founder-photo"><img src="<?= e(mediaUrl($f['photo_home'] ?: $f['photo'])) ?>" alt="<?= e($f['name']) ?>, <?= e($f['role']) ?>" loading="lazy" width="500" height="600"></div>
      </div>
      <div class="col-lg-8 col-md-7">
        <span class="section-label"><?= e($f['role']) ?></span>
        <h2 class="section-title"><?= e($f['name']) ?></h2>
        <div class="title-underline"></div>
        <p class="text-muted" style="font-size:1rem;line-height:1.9;"><?= nl2br(e($f['bio'])) ?></p>
        <a href="<?= SITE_URL ?>/about.php" class="btn btn-outline-brand mt-2">Meet the Team <i class="bi bi-arrow-right ms-1"></i></a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($homeCampaigns): ?>
<!-- ══════════════════════════════════════════════
     CAMPAIGNS
══════════════════════════════════════════════ -->
<section class="py-5 bg-off-white">
  <div class="container">
    <div class="text-center mb-5 fade-up">
      <span class="section-label">Our Work</span>
      <h2 class="section-title">Recent <span>Campaigns</span></h2>
      <div class="title-underline centered"></div>
    </div>
    <div class="row g-4">
      <?php foreach ($homeCampaigns as $c): ?>
        <div class="col-md-6 col-lg-4 fade-up"><?= renderCampaignCard($c, $homeLiked) ?></div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-5"><a href="<?= SITE_URL ?>/campaigns.php" class="btn btn-outline-brand">All Campaigns <i class="bi bi-arrow-right ms-1"></i></a></div>
  </div>
</section>
<?php endif; ?>

<?php if ($homeReviews): ?>
<!-- ══════════════════════════════════════════════
     TESTIMONIALS
══════════════════════════════════════════════ -->
<section style="padding:5rem 0;">
  <div class="container">
    <div class="text-center mb-5 fade-up">
      <span class="section-label">Kind Words</span>
      <h2 class="section-title">What Our <span>Partners</span> Say</h2>
      <div class="title-underline centered"></div>
    </div>
    <div class="row g-4">
      <?php foreach ($homeReviews as $t): ?>
        <div class="col-md-6 col-lg-4 fade-up"><?= renderTestimonialCard($t) ?></div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-5"><a href="<?= SITE_URL ?>/testimonials.php" class="btn btn-outline-brand">Read More Testimonials <i class="bi bi-arrow-right ms-1"></i></a></div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════════════════════════════════════════
     HOW IT WORKS
══════════════════════════════════════════════ -->
<section class="py-5 bg-light-rose">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-5 fade-up">
        <span class="section-label">How It Works</span>
        <h2 class="section-title">Simple Steps to<br><span>Your Campaign</span></h2>
        <div class="title-underline"></div>
        <p class="text-muted" style="font-size:.95rem;">Whether you're a brand looking for talent or a talent looking for opportunities, our process is straightforward.</p>
        <a href="<?= e(whatsappUrl('Hello AfriAsante! I would like to start a campaign enquiry.')) ?>"
           target="_blank" class="btn btn-primary-brand mt-3">
          <i class="bi bi-whatsapp me-1"></i> Start Your Enquiry
        </a>
      </div>
      <div class="col-lg-7 fade-up">
        <div class="process-step">
          <div class="process-num">1</div>
          <div class="process-text">
            <h5>Browse &amp; Discover</h5>
            <p>Explore our talent roster and services. Filter by category, tier or industry to find the perfect match for your brand.</p>
          </div>
        </div>
        <div class="process-step">
          <div class="process-num">2</div>
          <div class="process-text">
            <h5>Submit Your Enquiry</h5>
            <p>Tell us about your campaign, brand and objectives via our enquiry form or WhatsApp. No detail is too small.</p>
          </div>
        </div>
        <div class="process-step">
          <div class="process-num">3</div>
          <div class="process-text">
            <h5>We Match &amp; Negotiate</h5>
            <p>AfriAsante handles all negotiations, contracts and coordination — from concept through to execution.</p>
          </div>
        </div>
        <div class="process-step">
          <div class="process-num">4</div>
          <div class="process-text">
            <h5>Campaign Goes Live</h5>
            <p>Your campaign launches with full support from our team. We track results and report on performance.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════════════════
     CTA — JOIN AS TALENT
══════════════════════════════════════════════ -->
<section class="cta-banner">
  <div class="container text-center">
    <div class="fade-up">
      <span class="section-label">For Talent</span>
      <h2 class="section-title" style="color:#fff;">Are You a South African<br><span>Creative or Influencer?</span></h2>
      <div class="title-underline centered" style="margin:1rem auto 1.5rem;"></div>
      <p class="text-muted mx-auto mb-4" style="max-width:520px;font-size:1rem;color:rgba(255,255,255,.65)!important;">
        Join the AfriAsante roster and gain access to brand partnerships, advertising campaigns, sponsorships and professional opportunities within your industry.
      </p>
      <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="<?= SITE_URL ?>/apply.php" class="btn btn-gold btn-lg">
          <i class="bi bi-person-plus-fill me-1"></i> Apply to Join
        </a>
        <a href="<?= SITE_URL ?>/talent.php" class="btn btn-outline-brand btn-lg" style="color:#fff!important;border-color:rgba(255,255,255,.3)">
          View the Roster
        </a>
      </div>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
