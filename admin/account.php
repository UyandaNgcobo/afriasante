<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();
$pageTitle = 'My Account';
$me = getCurrentAdmin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    $row = dbFetchOne('SELECT password FROM admins WHERE id = ?', [$_SESSION['admin_id']]);

    if (!rateLimit('pw_change', 5, 900, hash('sha256', 'admin' . $_SESSION['admin_id']))) {
        $errors[] = 'Too many attempts. Please wait a few minutes and try again.';
    } elseif (!$row || !password_verify($current, $row['password'])) {
        $errors[] = 'Your current password is not correct.';
    } else {
        foreach (passwordProblems($new) as $p) $errors[] = $p;
        if ($new !== $confirm) $errors[] = 'The new passwords do not match.';
        if ($new === $current) $errors[] = 'Choose a password that is different from the current one.';
    }
    if (!$errors) {
        dbExecute('UPDATE admins SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
        session_regenerate_id(true);
        unset($_SESSION['must_change_pw']);
        setFlash('success', 'Your password has been changed.');
        header('Location: ' . SITE_URL . '/admin/index.php'); exit;
    }
}
require_once 'admin-header.php';
renderFlash();
?>
<div class="row justify-content-center"><div class="col-lg-6">
  <div class="admin-card"><div class="admin-card-header"><h6 class="mb-0"><i class="bi bi-shield-lock-fill me-2"></i>Change password</h6></div><div class="admin-card-body">
    <p class="text-muted small">Signed in as <strong><?= e($me['name'] ?? '') ?></strong> (<?= e($me['email'] ?? '') ?>).</p>
    <?php if (!empty($_SESSION['must_change_pw'])): ?><div class="alert alert-warning">You are using the original setup password. Please choose a new one to continue.</div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="POST" autocomplete="off">
<?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="p1">Current password</label><input id="p1" type="password" class="form-control" name="current_password" autocomplete="current-password" required></div>
      <div class="mb-3"><label class="form-label" for="p2">New password</label><input id="p2" type="password" class="form-control" name="new_password" autocomplete="new-password" minlength="10" required><div class="form-text">At least 10 characters with upper case, lower case and a number.</div></div>
      <div class="mb-4"><label class="form-label" for="p3">Confirm new password</label><input id="p3" type="password" class="form-control" name="confirm_password" autocomplete="new-password" required></div>
      <button class="btn btn-primary-brand" type="submit"><i class="bi bi-check2 me-1"></i> Update password</button>
    </form>
  </div></div>
</div></div>
<?php require_once 'admin-footer.php'; ?>
