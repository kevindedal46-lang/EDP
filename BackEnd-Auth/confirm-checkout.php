<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user_id'])) {
    http_response_code($_SERVER['REQUEST_METHOD'] === 'POST' ? 401 : 405);
    echo json_encode(['ok' => false, 'message' => 'Please sign in to view this order.']);
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/stripe-config.php';
require_once __DIR__ . '/paymongo-config.php';
require_once __DIR__ . '/checkout-logic.php';

$input = json_decode(file_get_contents('php://input'), true);
$reference = is_array($input) ? trim((string) ($input['reference'] ?? '')) : '';
if ($reference === '' || strlen($reference) > 40) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Order reference is invalid.']);
    exit;
}

$statement = $db->prepare('SELECT * FROM orders WHERE order_reference = ? AND user_id = ? LIMIT 1');
$statement->execute([$reference, (int) $_SESSION['user_id']]);
$order = $statement->fetch();
if (!$order) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Order was not found.']);
    exit;
}

if ($order['payment_status'] === 'pending' && !empty($order['payment_provider_session_id'])) {
    if (!function_exists('curl_init')) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'PHP cURL is required to verify this payment.']);
        exit;
    }
    $isPaid = false;
    $isExpired = false;
    if ($order['payment_method'] === 'card') {
        $secretKey = stripeSecretKey();
        if ($secretKey === '') {
            http_response_code(500);
            echo json_encode(['ok' => false, 'message' => 'Stripe is not configured for payment verification.']);
            exit;
        }
        $curl = curl_init('https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($order['payment_provider_session_id']));
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $secretKey . ':',
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_TIMEOUT => 15,
        ]);
        $providerResponse = curl_exec($curl);
        $curlError = curl_error($curl);
        $providerStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        $providerData = is_string($providerResponse) ? json_decode($providerResponse, true) : null;
        if ($providerResponse === false || $curlError !== '' || $providerStatus < 200 || $providerStatus >= 300) {
            http_response_code(502);
            echo json_encode(['ok' => false, 'message' => 'Unable to verify payment with Stripe yet.']);
            exit;
        }
        if (($providerData['metadata']['order_reference'] ?? '') !== $reference) {
            http_response_code(502);
            echo json_encode(['ok' => false, 'message' => 'Stripe session does not match this order.']);
            exit;
        }
        $isPaid = ($providerData['payment_status'] ?? '') === 'paid';
        $isExpired = ($providerData['status'] ?? '') === 'expired';
    } elseif ($order['payment_method'] === 'gcash') {
        $secretKey = paymongoSecretKey();
        if (strpos($secretKey, 'sk_test_') !== 0) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'message' => 'PayMongo test key is not configured for payment verification.']);
            exit;
        }
        $curl = curl_init('https://api.paymongo.com/v1/checkout_sessions/' . rawurlencode($order['payment_provider_session_id']));
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $secretKey . ':',
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_TIMEOUT => 15,
        ]);
        $providerResponse = curl_exec($curl);
        $curlError = curl_error($curl);
        $providerStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        $providerData = is_string($providerResponse) ? json_decode($providerResponse, true) : null;
        if ($providerResponse === false || $curlError !== '' || $providerStatus < 200 || $providerStatus >= 300) {
            $providerError = is_array($providerData) ? ($providerData['errors'][0]['detail'] ?? 'No error detail returned.') : 'Invalid response body.';
            error_log(
                'PayMongo checkout verification failed for order ' . $reference
                . ' (HTTP ' . $providerStatus . ', cURL ' . $curlError . '): ' . $providerError
            );
            http_response_code(502);
            echo json_encode(['ok' => false, 'message' => 'Unable to verify payment with PayMongo yet.']);
            exit;
        }
        $attributes = $providerData['data']['attributes'] ?? [];
        if (($attributes['reference_number'] ?? '') !== $reference) {
            http_response_code(502);
            echo json_encode(['ok' => false, 'message' => 'PayMongo session does not match this order.']);
            exit;
        }
        $isPaid = ($attributes['status'] ?? '') === 'paid';
        foreach (($attributes['payments'] ?? []) as $payment) {
            if (($payment['attributes']['status'] ?? '') === 'paid') {
                $isPaid = true;
                break;
            }
        }
        $isExpired = in_array(($attributes['status'] ?? ''), ['expired', 'cancelled', 'canceled'], true);
    }

    if ($isPaid) {
        try {
            $db->beginTransaction();
            $lockOrder = $db->prepare('SELECT payment_status FROM orders WHERE id = ? FOR UPDATE');
            $lockOrder->execute([(int) $order['id']]);
            if ($lockOrder->fetchColumn() === 'pending') {
                $reservationStatement = $db->prepare(
                    'SELECT gift_card_id, amount FROM gift_card_reservations WHERE order_id = ? AND redeemed_at IS NULL FOR UPDATE'
                );
                $reservationStatement->execute([(int) $order['id']]);
                foreach ($reservationStatement->fetchAll() as $reservation) {
                    $updateCard = $db->prepare('UPDATE gift_cards SET balance = balance - ? WHERE id = ? AND balance >= ?');
                    $updateCard->execute([$reservation['amount'], $reservation['gift_card_id'], $reservation['amount']]);
                    if ($updateCard->rowCount() !== 1) {
                        throw new RuntimeException('Reserved gift card balance could not be redeemed for order ' . $reference);
                    }
                    $redeem = $db->prepare(
                        'UPDATE gift_card_reservations SET redeemed_at = NOW() WHERE order_id = ? AND gift_card_id = ?'
                    );
                    $redeem->execute([(int) $order['id'], (int) $reservation['gift_card_id']]);
                }
                $markPaid = $db->prepare('UPDATE orders SET payment_status = \'paid\' WHERE id = ?');
                $markPaid->execute([(int) $order['id']]);
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Checkout payment confirmation failed for ' . $reference . ': ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'message' => 'Payment was confirmed, but the order needs support review. Contact support with your order reference.']);
            exit;
        }
    } elseif ($isExpired) {
        $db->beginTransaction();
        $markExpired = $db->prepare(
            'UPDATE orders SET payment_status = \'failed\', stock_committed = 0 WHERE id = ? AND payment_status = \'pending\''
        );
        $markExpired->execute([(int) $order['id']]);
        if ($markExpired->rowCount() === 1) {
            $restoreStock = $db->prepare(
                'UPDATE products p JOIN order_items i ON i.product_id = p.id SET p.stock = p.stock + i.quantity WHERE i.order_id = ?'
            );
            $restoreStock->execute([(int) $order['id']]);
            $release = $db->prepare('DELETE FROM gift_card_reservations WHERE order_id = ? AND redeemed_at IS NULL');
            $release->execute([(int) $order['id']]);
        }
        $db->commit();
    }
}

$statement->execute([$reference, (int) $_SESSION['user_id']]);
$order = $statement->fetch();
$itemsStatement = $db->prepare('SELECT product_name, unit_price, quantity FROM order_items WHERE order_id = ?');
$itemsStatement->execute([(int) $order['id']]);
$orderItems = $itemsStatement->fetchAll();
$receiptEmailSent = false;
if ($order['payment_status'] === 'paid' || $order['payment_method'] === 'cod') {
    $receiptEmailSent = checkoutSendReceipt($db, (int) $order['id']);
}

echo json_encode([
    'ok' => true,
    'order' => [
        'reference' => $order['order_reference'],
        'customer_name' => $order['customer_name'],
        'customer_email' => $order['customer_email'],
        'customer_phone' => $order['customer_phone'],
        'shipping_address' => json_decode($order['shipping_address'], true),
        'payment_method' => $order['payment_method'],
        'payment_status' => $order['payment_status'],
        'receipt_email_sent' => $receiptEmailSent,
        'fulfillment_status' => $order['fulfillment_status'],
        'shipping_method' => $order['shipping_method'],
        'tracking_carrier' => $order['tracking_carrier'],
        'tracking_number' => $order['tracking_number'],
        'tracking_url' => $order['tracking_url'],
        'subtotal' => (float) $order['subtotal'],
        'shipping' => (float) $order['shipping_amount'],
        'tax' => (float) $order['tax_amount'],
        'discount' => (float) $order['discount_amount'] + (float) $order['gift_card_amount'],
        'total' => (float) $order['total_amount'],
        'currency' => $order['currency'],
        'items' => $orderItems,
    ],
]);
