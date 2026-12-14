<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id']) || ($_SESSION['account_role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Administrator access is required.']);
    exit;
}

$administrator = $db->prepare("SELECT account_status FROM users WHERE id = ? AND account_role = 'admin'");
$administrator->execute([(int) $_SESSION['user_id']]);
if ($administrator->fetchColumn() !== 'active') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'This administrator account is unavailable.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)
    || !isset($input['csrf_token'], $_SESSION['admin_csrf_token'])
    || !is_string($input['csrf_token'])
    || !hash_equals($_SESSION['admin_csrf_token'], $input['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Your admin session expired. Refresh the page and try again.']);
    exit;
}

$userId = filter_var($input['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$accountStatus = $input['account_status'] ?? '';
if ($userId === false || !in_array($accountStatus, ['active', 'suspended'], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid customer update.']);
    exit;
}

$update = $db->prepare("UPDATE users SET account_status = ? WHERE id = ? AND account_role = 'customer'");
$update->execute([$accountStatus, $userId]);
if ($update->rowCount() !== 1) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Customer was not found or already has that status.']);
    exit;
}

echo json_encode(['ok' => true, 'account_status' => $accountStatus]);
