<?php
require_once __DIR__ . '/partials.php';
$__page = basename($_SERVER['PHP_SELF']);
$__nav = [
    ['index.php',        'Home',         ['index.php']],
    ['about.php',        'About',        ['about.php']],
    ['services.php',     'Services',     ['services.php']],
    ['talent.php',       'Our Talent',   ['talent.php', 'talent-profile.php']],
    ['campaigns.php',    'Campaigns',    ['campaigns.php', 'campaign.php']],
    ['testimonials.php', 'Testimonials', ['testimonials.php']],
    ['apply.php',        'Join Us',      ['apply.php']],
    ['contact.php',      'Contact',      ['contact.php']],
];
$__phone = setting('contact_phone', '071 980 3684');
$__email = setting('contact_email', 'info@afriasante.co.za');
$__ig    = setting('contact_instagram_url', 'https://www.instagram.com/afriasante_za');
$__web   = setting('contact_website', 'https://www.afriasante.co.za');
$__desc  = $pageDesc ?? 'AfriAsante Agency — Celebrating African Talent. We connect purpose-driven brands with influential voices.';
$__ttl   = (isset($pageTitle) ? $pageTitle . ' | ' : '') . SITE_NAME;
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($__ttl) ?></title>
  <meta name="description" content="<?= e($__desc) ?>" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="<?= e(SITE_NAME) ?>" />
  <meta property="og:title" content="<?= e($__ttl) ?>" />
  <meta property="og:description" content="<?= e($__desc) ?>" />
  <?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>" /><?php endif; ?>
  <?= csrf_meta() ?>
  <meta name="site-url" content="<?= e(SITE_URL) ?>" />

  <link rel="stylesheet" href="<?= assetUrl('assets/vendor/bootstrap/bootstrap.min.css') ?>" />
  <link rel="stylesheet" href="<?= assetUrl('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" />
  <link rel="stylesheet" href="<?= assetUrl('assets/css/fonts.css') ?>" />
  <link rel="stylesheet" href="<?= assetUrl('assets/css/style.css') ?>" />
</head>
<body>

<a class="visually-hidden-focusable skip-link" href="#main">Skip to content</a>

<!-- ── Top bar ─────────────────────────────── -->
<div class="topbar">
  <div class="container d-flex justify-content-between align-items-center">
    <span><i class="bi bi-telephone-fill me-1"></i> <?= e($__phone) ?></span>
    <span><i class="bi bi-envelope-fill me-1"></i> <?= e($__email) ?></span>
    <div class="d-none d-md-flex gap-3">
      <a href="<?= e($__ig) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
      <a href="<?= e(whatsappUrl()) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
      <a href="<?= e($__web) ?>" target="_blank" rel="noopener" aria-label="Website"><i class="bi bi-globe"></i></a>
    </div>
  </div>
</div>

<!-- ── Navigation ─────────────────────────── -->
<nav class="navbar navbar-expand-lg sticky-top" id="mainNav" aria-label="Main">
  <div class="container">
    <a class="navbar-brand" href="<?= SITE_URL ?>/">
      <span class="brand-afri">AFRI</span><span class="brand-asante">ASANTE</span>
      <small class="brand-sub d-block">AGENCY</small>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu" aria-controls="navMenu" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
        <?php foreach ($__nav as [$file, $label, $matches]): ?>
        <li class="nav-item"><a class="nav-link <?= in_array($__page, $matches, true) ? 'active' : '' ?>" href="<?= SITE_URL ?>/<?= $file === 'index.php' ? '' : $file ?>"><?= e($label) ?></a></li>
        <?php endforeach; ?>
        <li class="nav-item ms-lg-2">
          <a class="btn btn-primary-brand px-4" href="<?= e(whatsappUrl('Hello AfriAsante! I would like to make a booking enquiry.')) ?>" target="_blank" rel="noopener">
            <i class="bi bi-whatsapp me-1"></i> Book Now
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>
<main id="main">
