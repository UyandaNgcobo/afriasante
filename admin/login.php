<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/admin/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!$email || !$password) {
        $error = 'Please enter your email and password.';
    } else {
        $res = attemptAdminLogin($email, $password);
        if ($res['ok']) {
            header('Location: ' . SITE_URL . '/admin/index.php');
            exit;
        }
        $error = $res['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Login — AfriAsante</title>
  <meta name="robots" content="noindex, nofollow" />
  <link rel="stylesheet" href="<?= assetUrl('assets/vendor/bootstrap/bootstrap.min.css') ?>" />
  <link rel="stylesheet" href="<?= assetUrl('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" />
  <link rel="stylesheet" href="<?= assetUrl('assets/css/fonts.css') ?>" />
  <link rel="stylesheet" href="<?= assetUrl('assets/css/style.css') ?>" />
  <style>
    body { background: #0e0e0e; display:flex; align-items:center; justify-content:center; min-height:100vh; }
    .login-wrap { width: 100%; max-width: 420px; padding: 1.5rem; }
    .login-card { background: #fff; border-radius: 20px; padding: 2.5rem; box-shadow: 0 20px 60px rgba(0,0,0,.4); }
    .login-bg-dot {
      position: fixed; inset: 0; pointer-events: none;
      background-image: radial-gradient(rgba(139,10,60,.15) 1px, transparent 1px);
      background-size: 30px 30px;
    }
  </style>
</head>
<body>
<div class="login-bg-dot"></div>
<div class="login-wrap">
  <div class="text-center mb-4">
    <span class="brand-afri" style="font-size:2rem;color:var(--primary);">AFRI</span><span class="brand-asante" style="font-size:2rem;color:#fff;">ASANTE</span>
    <div style="font-size:.6rem;letter-spacing:4px;color:var(--gold);text-transform:uppercase;margin-top:2px;">Admin Portal</div>
  </div>

  <div class="login-card">
    <h5 class="mb-1">Welcome back</h5>
    <p class="text-muted mb-4" style="font-size:.875rem;">Sign in to manage the AfriAsante platform.</p>

    <?php if ($error): ?>
      <div class="alert alert-danger mb-3" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate autocomplete="on">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="username" autofocus required>
      </div>
      <div class="mb-4">
        <label class="form-label">Password</label>
        <div class="position-relative">
          <input type="password" name="password" id="pwdInput" class="form-control" autocomplete="current-password" required>
          <button type="button" data-toggle-password="#pwdInput" aria-label="Show or hide password" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--muted);cursor:pointer;">
            <i class="bi bi-eye"></i>
          </button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary-brand w-100 btn-lg">
        <i class="bi bi-lock-fill me-2"></i> Sign In
      </button>
    </form>

    <div class="text-center mt-4">
      <a href="<?= SITE_URL ?>/" style="font-size:.8rem;color:var(--muted);">← Back to website</a>
    </div>
  </div>
</div>
<script src="<?= assetUrl('assets/vendor/jquery/jquery.min.js') ?>"></script>
<script src="<?= assetUrl('assets/js/main.js') ?>"></script>
</body>
</html>
