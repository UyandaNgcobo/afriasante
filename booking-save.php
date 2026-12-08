<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}
csrf_guard(true);

if (honeypot_triggered()) { echo json_encode(['ok' => true]); exit; }
if (!rateLimit('booking', 8, 3600)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many requests. Please try again later.']);
    exit;
}

$name    = mb_substr(clean($_POST['bk_name']    ?? ''), 0, 150);
$company = mb_substr(clean($_POST['bk_company'] ?? ''), 0, 150);
$email   = sanitiseEmail($_POST['bk_email'] ?? '') ?: '';
$phone   = mb_substr(clean($_POST['bk_phone']   ?? ''), 0, 30);
$service = mb_substr(clean($_POST['bk_service'] ?? ''), 0, 200);
$talent  = mb_substr(clean($_POST['bk_talent']  ?? ''), 0, 150);
$message = mb_substr(clean($_POST['bk_message'] ?? ''), 0, 4000);

if ($name === '') { http_response_code(422); echo json_encode(['ok' => false, 'error' => 'Name is required.']); exit; }

dbInsert(
    "INSERT INTO bookings (client_name, client_email, client_phone, company, subject, message, talent_requested, status, created_at)
     VALUES (?,?,?,?,?,?,?,'new',NOW())",
    [$name, $email, $phone, $company, $service, $message, $talent]
);
echo json_encode(['ok' => true]);
