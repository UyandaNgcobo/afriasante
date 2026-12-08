<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

const TESTIMONIALS_PER_PAGE = 9;
$page  = max(1, (int)qs('page', '1'));
$total = (int) dbValue("SELECT COUNT(*) FROM testimonials WHERE status = 'published'", [], 0);
$pg    = paginate($total, TESTIMONIALS_PER_PAGE, $page);
$items = fetchTestimonials('', [], 't.is_featured DESC, t.sort_order ASC, t.created_at DESC', TESTIMONIALS_PER_PAGE, $pg['offset']);

if (qs('ajax') === '1') {
    header('Content-Type: application/json');
    $h = ''; foreach ($items as $t) $h .= '<div class="col-md-6 col-lg-4 fade-up">' . renderTestimonialCard($t) . '</div>';
    echo json_encode(['html' => $h, 'has_more' => $pg['current'] < $pg['pages']]);
    exit;
}

// Summary numbers come from the real published reviews
$avg   = (float) dbValue("SELECT AVG(rating) FROM testimonials WHERE status = 'published'", [], 0);
$spot  = fetchTestimonials("t.is_featured = 1", [], 't.sort_order ASC, t.created_at DESC', 1)[0] ?? null;
$camps = dbFetchAll("SELECT id, title FROM campaigns WHERE status='published' ORDER BY title");

// Visitor submission (held for admin approval, never published automatically)
$errors = []; $submitted = false; $old = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $old = $_POST;
    $name    = mb_substr(clean($_POST['author_name'] ?? ''), 0, 150);
    $role    = mb_substr(clean($_POST['author_role'] ?? ''), 0, 150);
    $company = mb_substr(clean($_POST['company'] ?? ''), 0, 150);
    $email   = sanitiseEmail($_POST['email'] ?? '') ?: '';
    $quote   = clean($_POST['quote'] ?? '');
    $rating  = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $campId  = (int)($_POST['campaign_id'] ?? 0);
    if ($campId && !dbFetchOne("SELECT id FROM campaigns WHERE id = ? AND status='published'", [$campId])) $campId = 0;

    if ($name === '')            $errors[] = 'Please tell us your name.';
    elseif (!preg_match("/^\\p{L}[\\p{L} '\u{2019}.\\-]*$/u", $name)) $errors[] = 'Your name may only contain letters (no numbers or symbols).';
    if ($email === '')           $errors[] = 'A valid email address is required (it is never shown publicly).';
    if (mb_strlen($quote) < 20)  $errors[] = 'Please write at least a couple of sentences (20 characters minimum).';
    if (mb_strlen($quote) > 1200) $errors[] = 'Please keep your testimonial under 1200 characters.';

    if (honeypot_triggered() && !$errors) {
        $submitted = true;
    } elseif (!$errors && !rateLimit('testimonial', 3, 86400)) {
        $errors[] = 'You have already sent several testimonials today. Thank you, please try again tomorrow.';
    } elseif (!$errors) {
        dbInsert("INSERT INTO testimonials (author_name, author_role, company, quote, rating, campaign_id, source, email, status, created_at)
                  VALUES (?,?,?,?,?,?,'visitor',?,'pending',NOW())", [$name, $role, $company, $quote, $rating, $campId ?: null, $email]);
        $submitted = true; $old = [];
    }
}

$pageTitle = 'Testimonials';
$pageDesc  = 'Hear from the brands, partners and talent who have worked with AfriAsante.';
require_once 'includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-3"><li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li><li class="breadcrumb-item active">Testimonials</li></ol></nav>
    <h1>Client <span style="color:var(--gold)">Testimonials</span></h1>
    <p>The brands, partners and talent we have worked with, in their own words.</p>
    <?php if ($total): ?>
      <div class="rating-summary mt-3" aria-label="Average rating <?= number_format($avg, 1) ?> out of 5 from <?= (int)$total ?> reviews">
        <?= renderStars((int)round($avg)) ?>
        <strong><?= number_format($avg, 1) ?></strong><span>from <?= (int)$total ?> review<?= $total === 1 ? '' : 's' ?></span>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php if ($spot): ?>
<section class="testimonial-spotlight">
  <div class="container">
    <div class="spotlight-inner fade-up">
      <i class="bi bi-quote" aria-hidden="true"></i>
      <blockquote><?= nl2br(e($spot['quote'])) ?></blockquote>
      <div class="spotlight-author">
        <?php if (!empty($spot['photo']) && is_file(AF_ROOT . '/' . $spot['photo'])): ?><img src="<?= e(mediaUrl($spot['photo'])) ?>" alt="" width="56" height="56"><?php else: ?><span class="testimonial-initials" aria-hidden="true"><?= e(initials($spot['author_name'])) ?></span><?php endif; ?>
        <span><strong><?= e($spot['author_name']) ?></strong><small><?= e(trim($spot['author_role'] . ($spot['author_role'] && $spot['company'] ? ', ' : '') . $spot['company'])) ?></small></span>
        <?= renderStars((int)$spot['rating']) ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="testimonials-section">
  <div class="container">
    <?php if ($items): ?>
      <div class="row g-4" id="testimonialGrid">
        <?php foreach ($items as $t): ?><div class="col-md-6 col-lg-4 fade-up"><?= renderTestimonialCard($t) ?></div><?php endforeach; ?>
      </div>
      <?php if ($pg['current'] < $pg['pages']): ?>
        <div class="text-center mt-5"><a href="?page=<?= $pg['current'] + 1 ?>" id="loadMoreTestimonials" data-page="<?= (int)$pg['current'] ?>" data-url="<?= SITE_URL ?>/testimonials.php" class="btn btn-primary-brand btn-lg">Load More <i class="bi bi-arrow-right ms-1"></i></a></div>
      <?php endif; ?>
    <?php else: ?>
      <div class="campaign-empty"><i class="bi bi-chat-quote" aria-hidden="true"></i><h4>Testimonials are on their way</h4><p class="text-muted">Worked with AfriAsante? Be the first to share your experience below.</p></div>
    <?php endif; ?>
  </div>
</section>

<section class="py-5 bg-light-rose" id="share">
  <div class="container">
    <div class="row justify-content-center"><div class="col-lg-8">
      <div class="contact-card">
        <?php if ($submitted): ?>
          <div class="text-center py-4">
            <div class="success-badge"><i class="bi bi-check-circle-fill"></i></div>
            <h3>Thank you</h3>
            <p class="text-muted">Your testimonial has been received. Our team reviews every submission before it appears on the site.</p>
          </div>
        <?php else: ?>
          <h3 class="mb-1">Share your experience</h3>
          <p class="text-muted mb-4">Worked with AfriAsante as a brand, partner or talent? Tell us how it went.</p>
          <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
          <form method="POST" action="<?= SITE_URL ?>/testimonials.php#share" novalidate>
            <?= csrf_field() ?><?= honeypot_field() ?>
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label" for="t_name">Your name <span class="text-danger">*</span></label><input id="t_name" class="form-control" name="author_name" value="<?= e($old['author_name'] ?? '') ?>" maxlength="150" data-only="letters" title="Letters only" required></div>
              <div class="col-md-6"><label class="form-label" for="t_email">Email <span class="text-danger">*</span></label><input id="t_email" type="email" class="form-control" name="email" value="<?= e($old['email'] ?? '') ?>" required><div class="form-text">Never shown publicly.</div></div>
              <div class="col-md-6"><label class="form-label" for="t_role">Your role</label><input id="t_role" class="form-control" name="author_role" value="<?= e($old['author_role'] ?? '') ?>" maxlength="150" placeholder="e.g. Marketing Manager"></div>
              <div class="col-md-6"><label class="form-label" for="t_co">Company / brand</label><input id="t_co" class="form-control" name="company" value="<?= e($old['company'] ?? '') ?>" maxlength="150"></div>
              <?php if ($camps): ?>
              <div class="col-12"><label class="form-label" for="t_camp">Campaign you worked on</label>
                <select id="t_camp" class="form-select" name="campaign_id"><option value="0">Not listed / general</option>
                  <?php foreach ($camps as $cp): ?><option value="<?= (int)$cp['id'] ?>" <?= ((int)($old['campaign_id'] ?? 0) === (int)$cp['id']) ? 'selected' : '' ?>><?= e($cp['title']) ?></option><?php endforeach; ?>
                </select></div>
              <?php endif; ?>
              <div class="col-12"><span class="form-label d-block" id="ratingLabel">Your rating</span>
                <div class="star-input" role="radiogroup" aria-labelledby="ratingLabel">
                  <?php $cur = (int)($old['rating'] ?? 5); for ($i = 1; $i <= 5; $i++): ?>
                    <input type="radio" class="visually-hidden" id="rate<?= $i ?>" name="rating" value="<?= $i ?>" <?= $cur === $i ? 'checked' : '' ?>>
                    <label for="rate<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>"><i class="bi <?= $i <= $cur ? 'bi-star-fill' : 'bi-star' ?>"></i><span class="visually-hidden"><?= $i ?> star<?= $i > 1 ? 's' : '' ?></span></label>
                  <?php endfor; ?>
                </div></div>
              <div class="col-12"><label class="form-label" for="t_quote">Your testimonial <span class="text-danger">*</span></label><textarea id="t_quote" class="form-control" name="quote" rows="5" maxlength="1200" required><?= e($old['quote'] ?? '') ?></textarea></div>
              <div class="col-12"><button class="btn btn-primary-brand btn-lg" type="submit"><i class="bi bi-send-fill me-2"></i>Submit testimonial</button></div>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div></div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
