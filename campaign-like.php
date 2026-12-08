<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok' => false]); exit; }
csrf_guard(true);

$id = (int)($_POST['id'] ?? 0);
$c  = dbFetchOne("SELECT id FROM campaigns WHERE id = ? AND status = 'published'", [$id]);
if (!$c) { http_response_code(404); echo json_encode(['ok' => false, 'error' => 'Campaign not found.']); exit; }
if (!rateLimit('campaign_like', 60, 3600)) { http_response_code(429); echo json_encode(['ok' => false, 'error' => 'Too many likes. Please try again later.']); exit; }

$voter = voterHash();
$liked = dbTransaction(function () use ($id, $voter) {
    $exists = dbFetchOne('SELECT id FROM campaign_likes WHERE campaign_id = ? AND voter_hash = ? FOR UPDATE', [$id, $voter]);
    if ($exists) {
        dbExecute('DELETE FROM campaign_likes WHERE id = ?', [$exists['id']]);
        dbExecute('UPDATE campaigns SET likes_count = GREATEST(likes_count - 1, 0) WHERE id = ?', [$id]);
        return false;
    }
    dbExecute('INSERT IGNORE INTO campaign_likes (campaign_id, voter_hash, created_at) VALUES (?,?,?)', [$id, $voter, date('Y-m-d H:i:s')]);
    dbExecute('UPDATE campaigns SET likes_count = likes_count + 1 WHERE id = ?', [$id]);
    return true;
});
echo json_encode(['ok' => true, 'liked' => $liked, 'count' => (int) dbValue('SELECT likes_count FROM campaigns WHERE id = ?', [$id], 0)]);
