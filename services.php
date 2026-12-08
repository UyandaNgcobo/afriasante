<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
$pageTitle = 'Our Services';
$services  = dbFetchAll("SELECT * FROM services WHERE status='active' ORDER BY sort_order ASC");
require_once 'includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-3"><li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li><li class="breadcrumb-item active">Services</li></ol></nav>
    <h1>Our <span style="color:var(--gold)">Services</span></h1>
    <p>A full suite of talent management and brand marketing services to elevate your brand.</p>
  </div>
</section>

<!-- Services Grid -->
<section style="padding:5rem 0;">
  <div class="container">
    <div class="text-center mb-5 fade-up">
      <span class="section-label">What We Offer</span>
      <h2 class="section-title">Full-Service <span>Brand &amp; Talent</span> Management</h2>
      <div class="title-underline centered"></div>
      <p class="text-muted mx-auto" style="max-width:560px;">From influencer campaigns to brand activations, voice-over work to social media management — we do it all.</p>
    </div>

    <div class="row g-4">
      <?php if ($services): ?>
        <?php foreach ($services as $s): ?>
        <div class="col-md-6 col-lg-4 fade-up">
          <div class="service-card">
            <div class="service-icon"><i class="bi <?= e(preg_match('/^bi-[a-z0-9-]+$/', $s['icon'] ?? '') ? $s['icon'] : 'bi-star') ?>"></i></div>
            <h4><?= e($s['name']) ?></h4>
            <p><?= nl2br(e($s['description'])) ?></p>
            <a href="<?= e(whatsappUrl("Hello AfriAsante! I would like to enquire about your {$s['name']} service.")) ?>" target="_blank" rel="noopener"
               class="mt-3 d-inline-flex align-items-center gap-1" style="font-size:.85rem;font-weight:600;color:var(--primary);">
              Enquire <i class="bi bi-arrow-right"></i>
            </a>
          </div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="col-12 text-center text-muted py-4">Our services are being updated. Please check back soon.</div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Influencer Tiers -->
<section class="py-5 bg-off-white">
  <div class="container">
    <div class="text-center mb-5 fade-up">
      <span class="section-label">Influencer Tiers</span>
      <h2 class="section-title">Find the Right <span>Tier</span> for Your Budget</h2>
      <div class="title-underline centered"></div>
      <p class="text-muted mx-auto" style="max-width:520px;">We provide brand influencers across all tiers depending on the nature of your project and campaign objectives.</p>
    </div>
    <div class="row g-3">
      <?php
        $icons = ['nano'=>'🌱','micro'=>'🌿','mid_tier'=>'🌳','macro'=>'🚀','mega'=>'⭐','elite'=>'👑'];
        foreach (getTiers() as $key => $t):
      ?>
      <div class="col-6 col-md-4 col-lg-2 fade-up">
        <div class="tier-card">
          <div class="tier-icon"><?= $icons[$key] ?></div>
          <div class="tier-name"><?= $t['label'] ?></div>
          <div class="tier-range mt-1"><?= $t['range'] ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Client Benefits -->
<section style="padding:5rem 0;">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-5 fade-up">
        <span class="section-label">Why Choose Us</span>
        <h2 class="section-title">The <span>AfriAsante</span> Advantage</h2>
        <div class="title-underline"></div>
        <p class="text-muted" style="font-size:.95rem;line-height:1.9;">Our unique combination of values and services sets us apart in the competitive world of marketing and PR.</p>
        <a href="<?= e(whatsappUrl('Hello AfriAsante! I am interested in your services. Can we chat?')) ?>" target="_blank" rel="noopener" class="btn btn-primary-brand mt-3">
          <i class="bi bi-whatsapp me-1"></i> Talk to Us
        </a>
      </div>
      <div class="col-lg-7 fade-up">
        <div class="row g-3">
          <?php
            $benefits = [
              ['icon'=>'bi-award-fill','title'=>'Credibility & Trust','desc'=>'Our talent have loyal, engaged audiences who trust their recommendations.'],
              ['icon'=>'bi-bullseye','title'=>'Targeted Marketing','desc'=>'Reach exactly the right audience for your brand — by age, region, interest and more.'],
              ['icon'=>'bi-currency-exchange','title'=>'Cost-Effective','desc'=>'Flexible pricing across all influencer tiers to fit every campaign budget.'],
              ['icon'=>'bi-bar-chart-fill','title'=>'Measurable ROI','desc'=>'We report on reach, engagement, impressions and campaign performance.'],
              ['icon'=>'bi-globe2','title'=>'Multi-Platform','desc'=>'TV, radio, Instagram, TikTok, YouTube, podcasts and live events.'],
              ['icon'=>'bi-shield-fill-check','title'=>'Full Coordination','desc'=>'We handle negotiations, contracts and logistics from start to finish.'],
            ];
            foreach ($benefits as $b):
          ?>
          <div class="col-md-6">
            <div class="feature-block">
              <div class="feature-block-icon"><i class="bi <?= $b['icon'] ?>"></i></div>
              <div class="feature-block-text">
                <h5><?= $b['title'] ?></h5>
                <p><?= $b['desc'] ?></p>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="cta-banner">
  <div class="container text-center">
    <h2 class="section-title" style="color:#fff;">Let's Create <span>Impact</span> Together</h2>
    <p class="mt-3 mb-4" style="color:rgba(255,255,255,.65);max-width:520px;margin:1rem auto 2rem;">We'd love to schedule a meeting to discuss how our talent can bring your brand story to life.</p>
    <div class="d-flex justify-content-center gap-3 flex-wrap">
      <a href="<?= SITE_URL ?>/contact.php" class="btn btn-gold btn-lg"><i class="bi bi-envelope me-1"></i> Send an Enquiry</a>
      <a href="<?= e(whatsappUrl('Hello! I would like to learn more about AfriAsante services.')) ?>" target="_blank" rel="noopener" class="btn btn-outline-brand btn-lg" style="color:#fff!important;border-color:rgba(255,255,255,.3)"><i class="bi bi-whatsapp me-1"></i> WhatsApp Us</a>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
