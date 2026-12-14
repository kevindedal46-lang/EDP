<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}
if (empty($_SESSION['user_id']) || ($_SESSION['account_role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Administrator access is required.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid request.']);
    exit;
}
if (
    !isset($input['csrf_token'], $_SESSION['order_tracking_csrf'])
    || !is_string($input['csrf_token'])
    || !hash_equals($_SESSION['order_tracking_csrf'], $input['csrf_token'])
) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Your admin session expired. Refresh and try again.']);
    exit;
}

$reference = trim((string) ($input['order_reference'] ?? ''));
$status = trim((string) ($input['fulfillment_status'] ?? ''));
$retryNotification = ($input['retry_notification'] ?? false) === true;
$allowedStatuses = ['pending', 'processing', 'shipped', 'delivered'];
if ($reference === '' || strlen($reference) > 40 || !in_array($status, $allowedStatuses, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Order reference or fulfillment status is invalid.']);
    exit;
}
require_once __DIR__ . '/db.php';
$administrator = $db->prepare("SELECT account_status FROM users WHERE id = ? AND account_role = 'admin'");
$administrator->execute([(int) $_SESSION['user_id']]);
if ($administrator->fetchColumn() !== 'active') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'This administrator account is unavailable.']);
    exit;
}

$statement = $db->prepare(
    'SELECT id, customer_name, customer_email, order_reference, payment_method, payment_status,
            fulfillment_status, tracking_carrier, tracking_number, tracking_url
     FROM orders WHERE order_reference = ? LIMIT 1'
);
$statement->execute([$reference]);
$order = $statement->fetch();
if (!$order) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Order was not found.']);
    exit;
}
if (
    $order['payment_status'] !== 'paid'
    && !($order['payment_method'] === 'cod' && $order['payment_status'] === 'unpaid')
) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'message' => 'Fulfillment can only be updated after online payment is confirmed.']);
    exit;
}

$carrier = '';
$trackingNumber = '';
$trackingUrl = '';
if ($status === 'shipped' || $status === 'delivered') {
    $carrier = 'Demo Courier';
    $demoReference = preg_replace('/[^A-Za-z0-9]/', '', $reference);
    $trackingNumber = 'DEMO-' . ($demoReference !== '' ? $demoReference : 'ORDER');
}

$notificationAttempted = $retryNotification
    || $order['fulfillment_status'] !== $status
    || ($order['tracking_carrier'] ?? '') !== $carrier
    || ($order['tracking_number'] ?? '') !== $trackingNumber
    || ($order['tracking_url'] ?? '') !== $trackingUrl;

$update = $db->prepare(
    'UPDATE orders SET fulfillment_status = ?, tracking_carrier = ?, tracking_number = ?, tracking_url = ?
     WHERE id = ?'
);
$update->execute([
    $status,
    $carrier !== '' ? $carrier : null,
    $trackingNumber !== '' ? $trackingNumber : null,
    $trackingUrl !== '' ? $trackingUrl : null,
    (int) $order['id'],
]);

$notificationSent = false;
if ($notificationAttempted) {
    try {
        require_once __DIR__ . '/mailer.php';
        sendOrderTrackingEmail(
            $order['customer_email'],
            $order['customer_name'],
            $reference,
            $status,
            $carrier,
            $trackingNumber,
            $trackingUrl
        );
        $notificationSent = true;
    } catch (Throwable $e) {
        error_log('Order tracking email failed for ' . $reference . ': ' . $e->getMessage());
    }
}

echo json_encode([
    'ok' => true,
    'notification_attempted' => $notificationAttempted,
    'notification_sent' => $notificationSent,
]);
