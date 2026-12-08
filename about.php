<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
$pageTitle = 'About Us';
$team = dbFetchAll("SELECT * FROM team_members WHERE status='active' ORDER BY sort_order ASC, id ASC");
require_once 'includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-3"><li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li><li class="breadcrumb-item active">About Us</li></ol></nav>
    <h1>About <span style="color:var(--gold)">AfriAsante</span></h1>
    <p>A 100% Black-owned South African agency celebrating African talent since day one.</p>
  </div>
</section>

<!-- Mission -->
<section style="padding:5rem 0;">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6 fade-up">
        <img src="<?= e(mediaUrl(setting('about_page_image'))) ?>" alt="The AfriAsante team" loading="lazy" width="700" height="480"
             style="border-radius:20px 4px 20px 4px;width:100%;height:480px;object-fit:cover;box-shadow:var(--shadow-lg);">
      </div>
      <div class="col-lg-6 fade-up">
        <span class="section-label">Founder's Note</span>
        <h2 class="section-title">We Identify, Nurture<br>&amp; <span>Empower</span> Good Talent</h2>
        <div class="title-underline"></div>
        <p class="text-muted" style="font-size:.95rem;line-height:1.9;">
          AfriAsante was founded by <strong>Wendy Shabangu</strong> and is supported by a team of highly experienced professionals from diverse backgrounds. Our agency's status as a 100% Black-owned agency reflects our commitment to diversity and inclusivity in the marketing and PR industry.
        </p>
        <p class="text-muted" style="font-size:.95rem;line-height:1.9;">
          The name <em>AfriAsante</em> carries significant meaning — emphasising gratitude and appreciation for African creativity. Our mission is to showcase African talent, enhance corporate brands through content creation and ensure that creativity is acknowledged and utilised effectively within the corporate industry.
        </p>
        <div class="d-flex gap-4 mt-4">
          <?php foreach ([1,2,3] as $__i): if (setting("stat_{$__i}_num") === '') continue; ?>
          <div>
            <div style="font-family:var(--ff-utility);font-size:2rem;color:var(--primary);"><?= e(setting("stat_{$__i}_num")) ?></div>
            <div style="font-size:.8rem;color:var(--muted);"><?= e(setting("stat_{$__i}_label")) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Values -->
<section class="py-5 bg-off-white">
  <div class="container">
    <div class="text-center mb-5 fade-up">
      <span class="section-label">What Drives Us</span>
      <h2 class="section-title">Our <span>Values</span></h2>
      <div class="title-underline centered"></div>
    </div>
    <div class="row g-4">
      <?php
        $values = [
          ['icon'=>'bi-award-fill', 'title'=>'Authenticity', 'desc'=>'We connect your brand with trusted voices who align with your values and resonate with your audience.'],
          ['icon'=>'bi-people-fill', 'title'=>'Wide Reach', 'desc'=>'Access to loyal and engaged audiences across TV, radio, digital, social media and live events.'],
          ['icon'=>'bi-stars', 'title'=>'Versatility', 'desc'=>'Campaigns, events, panel discussions, product launches, content creation, VO work and more.'],
          ['icon'=>'bi-shield-fill-check', 'title'=>'Professionalism', 'desc'=>'We handle negotiations, contracts, coordination and reporting for a seamless partnership experience.'],
          ['icon'=>'bi-graph-up-arrow', 'title'=>'Measurable Value', 'desc'=>'We strategically manage and negotiate collaborations that create measurable value for both the brand and the talent.'],
          ['icon'=>'bi-heart-fill', 'title'=>'African Pride', 'desc'=>'We celebrate African talent and connect them with brands that make a difference — from concept to execution.'],
        ];
        foreach ($values as $v):
      ?>
      <div class="col-md-6 col-lg-4 fade-up">
        <div class="service-card">
          <div class="service-icon"><i class="bi <?= $v['icon'] ?>"></i></div>
          <h4><?= $v['title'] ?></h4>
          <p><?= $v['desc'] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Team -->
<section style="padding:5rem 0;">
  <div class="container">
    <div class="text-center mb-5 fade-up">
      <span class="section-label">The People</span>
      <h2 class="section-title">Meet Our <span>Team</span></h2>
      <div class="title-underline centered"></div>
    </div>
    <div class="row g-4 justify-content-center">
      <?php foreach ($team as $m): ?>
      <div class="col-md-6 col-lg-4 fade-up"><?= renderTeamCard($m) ?></div>
      <?php endforeach; ?>
      <?php if (!$team): ?><div class="col-12 text-center text-muted">Our team profiles are being updated.</div><?php endif; ?>
    </div>
  </div>
</section>

<!-- Brands -->
<section class="py-5" style="background:var(--dark);">
  <div class="container">
    <div class="text-center mb-4">
      <h5 style="color:rgba(255,255,255,.5);font-family:var(--ff-body);font-size:.75rem;letter-spacing:4px;text-transform:uppercase;">Brands We've Worked With</h5>
    </div>
    <div class="row g-3 justify-content-center align-items-center">
      <?php foreach (settingLines('brands_list') as $b): ?>
      <div class="col-6 col-md-auto text-center brand-logo-item">
        <span style="font-family:var(--ff-utility);font-size:1.1rem;letter-spacing:2px;color:#fff;"><?= e($b) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-banner">
  <div class="container text-center">
    <h2 class="section-title" style="color:#fff;">Ready to <span>Collaborate?</span></h2>
    <p class="mt-3 mb-4" style="color:rgba(255,255,255,.65);font-size:1rem;max-width:520px;margin:1rem auto 2rem;">We would love to explore how our talent can add value to your brand through campaigns, events, activations and ambassadorships.</p>
    <div class="d-flex justify-content-center gap-3 flex-wrap">
      <a href="<?= e(whatsappUrl('Hello AfriAsante! I would like to schedule a meeting to discuss a collaboration.')) ?>" target="_blank" class="btn btn-gold btn-lg"><i class="bi bi-whatsapp me-1"></i> Schedule a Meeting</a>
      <a href="<?= SITE_URL ?>/contact.php" class="btn btn-outline-brand btn-lg" style="color:#fff!important;border-color:rgba(255,255,255,.3)">Contact Us</a>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
