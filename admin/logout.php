<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Logging out is a POST with a CSRF token so a third-party page cannot sign an admin out.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    logoutAdmin();
}
header('Location: ' . SITE_URL . '/admin/' . (isLoggedIn() ? 'index.php' : 'login.php'));
exit;
