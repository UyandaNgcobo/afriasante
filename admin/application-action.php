<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();   // also verifies the CSRF token on POST

// State changes are POST-only (a link or image tag on another site can never trigger them).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . SITE_URL . '/admin/applications.php');
    exit;
}

$id     = (int)($_POST['id'] ?? 0);
$action = oneOf($_POST['action'] ?? '', ['approve', 'reject', 'pending'], '');
$app    = dbFetchOne("SELECT * FROM talent_applications WHERE id = ?", [$id]);

if (!$app || $action === '') {
    header('Location: ' . SITE_URL . '/admin/applications.php');
    exit;
}

if ($action === 'approve') {
    if ($app['status'] === 'approved') {
        setFlash('info', "\"{$app['name']}\" is already on the roster.");
    } else {
        $talentId = dbInsert(
            "INSERT INTO talent (name, email, phone, category, tier, bio, services, instagram, tiktok, youtube, twitter, follower_count, photo, status, is_featured, created_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'active',0,NOW())",
            [$app['name'], $app['email'], $app['phone'], $app['category'],
             array_key_exists($app['tier'], getTiers()) ? $app['tier'] : 'micro',
             $app['bio'], $app['services'],
             safeUrl($app['instagram']), safeUrl($app['tiktok']), safeUrl($app['youtube']), safeUrl($app['twitter']),
             (int)$app['follower_count'], $app['photo']]
        );
        if ($talentId) {
            dbExecute("UPDATE talent_applications SET status='approved' WHERE id=?", [$id]);
            setFlash('success', "\"{$app['name']}\" approved and added to the talent roster!");
        } else {
            setFlash('error', 'Failed to add talent. Please try again.');
        }
    }
} elseif ($action === 'reject') {
    dbExecute("UPDATE talent_applications SET status='rejected' WHERE id=?", [$id]);
    setFlash('info', "\"{$app['name']}\" application rejected.");
} else {
    dbExecute("UPDATE talent_applications SET status='pending' WHERE id=?", [$id]);
    setFlash('info', "Application reset to pending.");
}

header('Location: ' . SITE_URL . '/admin/applications.php');
exit;
