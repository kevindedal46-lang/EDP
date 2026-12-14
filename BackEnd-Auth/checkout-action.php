<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}
if (empty($_SESSION['user_id']) || ($_SESSION['account_role'] ?? 'customer') !== 'customer') {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Please sign in as a customer before checkout.']);
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../Seller/product_data.php';
require_once __DIR__ . '/stripe-config.php';
require_once __DIR__ . '/paymongo-config.php';
require_once __DIR__ . '/checkout-logic.php';

$account = $db->prepare("SELECT account_status, account_role FROM users WHERE id = ? LIMIT 1");
$account->execute([(int) $_SESSION['user_id']]);
$currentAccount = $account->fetch();
if (!$currentAccount || $currentAccount['account_role'] !== 'customer' || $currentAccount['account_status'] !== 'active') {
    $_SESSION = [];
    session_destroy();
    checkoutFail('This customer account is unavailable. Please contact an administrator.', 403);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    checkoutFail('Invalid checkout request.');
}
if (
    !isset($input['csrf_token'], $_SESSION['checkout_csrf_token'])
    || !is_string($input['csrf_token'])
    || !hash_equals($_SESSION['checkout_csrf_token'], $input['csrf_token'])
) {
    checkoutFail('Your checkout session expired. Refresh the page and try again.', 403);
}

$paymentMethod = (string) ($input['payment_method'] ?? '');
if (!in_array($paymentMethod, ['cod', 'gcash', 'card'], true)) {
    checkoutFail('Choose Cash on Delivery, GCash, or credit/debit card.');
}

try {
    [$items, $subtotal] = checkoutLoadItems($db, $input['items'] ?? null);
    $quote = checkoutQuote($db, $input, $items, $subtotal, $paymentMethod);
    if (($input['action'] ?? '') === 'quote') {
        echo json_encode([
            'ok' => true,
            'quote' => [
                'items' => array_map(static function (array $item) use ($quote): array {
                    $unitPrice = $quote['currency'] === 'PHP'
                        ? round($item['price'] * $quote['exchange_rate'], 2)
                        : $item['price'];
                    return [
                        'name' => $item['name'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $unitPrice,
                        'line_total' => round($unitPrice * $item['quantity'], 2),
                    ];
                }, $items),
                'subtotal' => $quote['display_subtotal'],
                'shipping' => $quote['display_shipping'],
                'tax' => 0,
                'discount' => $quote['display_discount'],
                'total' => $quote['display_total'],
                'currency' => $quote['currency'],
                'exchange_rate' => $quote['exchange_rate'],
                'exchange_rate_updated_at' => $quote['exchange_rate_updated_at'],
            ],
        ]);
        exit;
    }
    if (($input['action'] ?? '') !== 'place') {
        checkoutFail('Invalid checkout action.');
    }

    $name = checkoutRequireText($input, 'customer_name', 'Full name', 120);
    $email = checkoutRequireText($input, 'customer_email', 'Email address', 255);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        checkoutFail('Enter a valid email address.');
    }
    $phone = checkoutRequireText($input, 'customer_phone', 'Phone number', 40);
    $shippingAddress = checkoutNormalizeAddress($input['shipping_address'] ?? null, 'Shipping address');
    $billingAddress = checkoutNormalizeAddress($input['billing_address'] ?? null, 'Billing address');
    if ($paymentMethod === 'gcash' && !in_array(strtolower($shippingAddress['country']), ['philippines', 'ph', 'phl'], true)) {
        checkoutFail('GCash is currently available for delivery addresses in the Philippines only.');
    }

    $reference = 'OB-' . gmdate('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $paymentStatus = $quote['total'] <= 0
        ? 'paid'
        : ($paymentMethod === 'cod' ? 'unpaid' : 'pending');
    $db->beginTransaction();

    if ($quote['gift_card_id'] !== null) {
        $giftCardStatement = $db->prepare('SELECT balance FROM gift_cards WHERE id = ? AND active = 1 FOR UPDATE');
        $giftCardStatement->execute([$quote['gift_card_id']]);
        $giftCardBalance = $giftCardStatement->fetchColumn();
        if ($giftCardBalance === false) {
            throw new RuntimeException('Gift card is no longer active.');
        }
        $reservedStatement = $db->prepare(
            'SELECT COALESCE(SUM(amount), 0) FROM gift_card_reservations
             WHERE gift_card_id = ? AND redeemed_at IS NULL AND expires_at > NOW()'
        );
        $reservedStatement->execute([$quote['gift_card_id']]);
        $available = max(0.0, (float) $giftCardBalance - (float) $reservedStatement->fetchColumn());
        $beforeGift = max(0.0, $quote['subtotal'] + $quote['shipping'] - $quote['discount']);
        $quote['gift_card_amount'] = min($beforeGift, $available);
        $quote['total'] = max(0.0, round($beforeGift - $quote['gift_card_amount'], 2));
        if ($quote['currency'] === 'PHP') {
            $quote['display_gift_card_amount'] = round($quote['gift_card_amount'] * $quote['exchange_rate'], 2);
            $quote['display_discount'] = round(($quote['discount'] + $quote['gift_card_amount']) * $quote['exchange_rate'], 2);
            $quote['display_total'] = round($quote['total'] * $quote['exchange_rate'], 2);
        } else {
            $quote['display_gift_card_amount'] = $quote['gift_card_amount'];
            $quote['display_discount'] = round($quote['discount'] + $quote['gift_card_amount'], 2);
            $quote['display_total'] = $quote['total'];
        }
    }

    $insertOrder = $db->prepare(
        'INSERT INTO orders
         (order_reference, user_id, payment_method, payment_status, customer_name, customer_email, customer_phone,
          shipping_address, billing_address, shipping_method, subtotal, shipping_amount, tax_amount, discount_amount,
          gift_card_amount, total_amount, currency, promo_code, stock_committed)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, 1)'
    );
    $insertOrder->execute([
        $reference,
        (int) $_SESSION['user_id'],
        $paymentMethod,
        $paymentStatus,
        $name,
        strtolower($email),
        $phone,
        json_encode($shippingAddress),
        json_encode($billingAddress),
        'Standard delivery',
        $quote['display_subtotal'],
        $quote['display_shipping'],
        $quote['display_promo_discount'],
        $quote['display_gift_card_amount'],
        $quote['display_total'],
        $quote['currency'],
        $quote['promo_code'],
    ]);
    $orderId = (int) $db->lastInsertId();

    $insertItem = $db->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($items as $item) {
        $reserveStock = $db->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
        $reserveStock->execute([$item['quantity'], $item['id'], $item['quantity']]);
        if ($reserveStock->rowCount() !== 1) {
            throw new RuntimeException($item['name'] . ' is no longer available in the requested quantity.');
        }
        $unitPrice = $quote['currency'] === 'PHP'
            ? round($item['price'] * $quote['exchange_rate'], 2)
            : $item['price'];
        $insertItem->execute([$orderId, $item['id'], $item['name'], $unitPrice, $item['quantity']]);
    }

    if ($quote['gift_card_id'] !== null && $quote['gift_card_amount'] > 0) {
        if ($paymentMethod === 'cod') {
            $updateCard = $db->prepare('UPDATE gift_cards SET balance = balance - ? WHERE id = ? AND balance >= ?');
            $updateCard->execute([$quote['gift_card_amount'], $quote['gift_card_id'], $quote['gift_card_amount']]);
            if ($updateCard->rowCount() !== 1) {
                throw new RuntimeException('Gift card balance changed during checkout. Please review your order again.');
            }
            $reservation = $db->prepare(
                'INSERT INTO gift_card_reservations (gift_card_id, order_id, amount, expires_at, redeemed_at)
                 VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 10 YEAR), NOW())'
            );
            $reservation->execute([$quote['gift_card_id'], $orderId, $quote['gift_card_amount']]);
        } else {
            $reservation = $db->prepare(
                'INSERT INTO gift_card_reservations (gift_card_id, order_id, amount, expires_at)
                 VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))'
            );
            $reservation->execute([$quote['gift_card_id'], $orderId, $quote['gift_card_amount']]);
        }
    }
    $db->commit();

    if ($paymentMethod === 'cod' || $quote['total'] <= 0) {
        if ($quote['total'] <= 0 && $paymentMethod !== 'cod') {
            $db->beginTransaction();
            $reservationStatement = $db->prepare(
                'SELECT gift_card_id, amount FROM gift_card_reservations WHERE order_id = ? AND redeemed_at IS NULL FOR UPDATE'
            );
            $reservationStatement->execute([$orderId]);
            foreach ($reservationStatement->fetchAll() as $reservation) {
                $updateCard = $db->prepare('UPDATE gift_cards SET balance = balance - ? WHERE id = ? AND balance >= ?');
                $updateCard->execute([$reservation['amount'], $reservation['gift_card_id'], $reservation['amount']]);
                if ($updateCard->rowCount() !== 1) {
                    throw new RuntimeException('Gift card balance could not be redeemed.');
                }
                $redeem = $db->prepare('UPDATE gift_card_reservations SET redeemed_at = NOW() WHERE order_id = ? AND gift_card_id = ?');
                $redeem->execute([$orderId, $reservation['gift_card_id']]);
            }
            $markPaid = $db->prepare('UPDATE orders SET payment_status = \'paid\' WHERE id = ?');
            $markPaid->execute([$orderId]);
            $db->commit();
        }
        $receiptEmailSent = checkoutSendReceipt($db, $orderId);
        echo json_encode([
            'ok' => true,
            'reference' => $reference,
            'receipt_email_sent' => $receiptEmailSent,
            'url' => appBaseUrl() . '/FrontEnd/payment-success.php?ref=' . rawurlencode($reference),
        ]);
        exit;
    }

    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL is required for online checkout.');
    }
    if ($paymentMethod === 'card') {
        $secretKey = stripeSecretKey();
        if ($secretKey === '' || (strpos($secretKey, 'sk_test_') !== 0 && strpos($secretKey, 'sk_live_') !== 0)) {
            throw new RuntimeException('Stripe is not configured yet.');
        }
        $params = [
            'mode' => 'payment',
            'payment_method_types[0]' => 'card',
            'customer_email' => strtolower($email),
            'success_url' => appBaseUrl() . '/FrontEnd/payment-success.php?ref=' . rawurlencode($reference),
            'cancel_url' => appBaseUrl() . '/BackEnd-Auth/cancel-checkout.php?ref=' . rawurlencode($reference),
            'metadata[user_id]' => (string) $_SESSION['user_id'],
            'metadata[order_reference]' => $reference,
            'line_items[0][price_data][currency]' => 'usd',
            'line_items[0][price_data][product_data][name]' => 'Openbox order ' . $reference,
            'line_items[0][price_data][unit_amount]' => (int) round($quote['total'] * 100),
            'line_items[0][quantity]' => 1,
        ];
        $curl = curl_init('https://api.stripe.com/v1/checkout/sessions');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $secretKey . ':',
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_POSTFIELDS => http_build_query($params),
            CURLOPT_TIMEOUT => 20,
        ]);
    } else {
        $secretKey = paymongoSecretKey();
        if (strpos($secretKey, 'sk_test_') !== 0) {
            throw new RuntimeException('Set PAYMONGO_SECRET_KEY to a PayMongo test secret key (sk_test_...).');
        }
        $attributes = [
            'line_items' => [[
                'name' => 'Openbox order ' . $reference,
                'amount' => (int) round($quote['display_total'] * 100),
                'currency' => 'PHP',
                'quantity' => 1,
            ]],
            'payment_method_types' => ['gcash'],
            'success_url' => appBaseUrl() . '/FrontEnd/payment-success.php?ref=' . rawurlencode($reference),
            'cancel_url' => appBaseUrl() . '/BackEnd-Auth/cancel-checkout.php?ref=' . rawurlencode($reference),
            'reference_number' => $reference,
            'metadata' => [
                'user_id' => (string) $_SESSION['user_id'],
                'usd_to_php_rate' => (string) $quote['exchange_rate'],
                'exchange_rate_updated_at' => gmdate('c', $quote['exchange_rate_updated_at']),
            ],
        ];
        $curl = curl_init('https://api.paymongo.com/v2/checkout_sessions');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $secretKey . ':',
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['data' => ['attributes' => $attributes]]),
            CURLOPT_TIMEOUT => 20,
        ]);
    }

    $providerResponse = curl_exec($curl);
    $curlError = curl_error($curl);
    $providerStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($providerResponse === false || $curlError !== '') {
        throw new RuntimeException('Unable to reach the payment provider. Please try again.');
    }
    $providerData = json_decode($providerResponse, true);
    $sessionId = $paymentMethod === 'card'
        ? ($providerData['id'] ?? null)
        : ($providerData['data']['id'] ?? null);
    $checkoutUrl = $paymentMethod === 'card'
        ? ($providerData['url'] ?? null)
        : ($providerData['data']['attributes']['checkout_url'] ?? null);
    if ($providerStatus < 200 || $providerStatus >= 300 || !is_string($sessionId) || !is_string($checkoutUrl)) {
        $message = $paymentMethod === 'card'
            ? ($providerData['error']['message'] ?? 'Stripe could not create a checkout session.')
            : ($providerData['errors'][0]['detail'] ?? 'PayMongo could not create a GCash checkout session.');
        if ($paymentMethod === 'gcash') {
            $paymongoError = $providerData['errors'][0] ?? null;
            $errorCode = is_array($paymongoError)
                ? ($paymongoError['code'] ?? $paymongoError['type'] ?? 'unknown')
                : 'unknown';
            $errorCode = is_scalar($errorCode) ? (string) $errorCode : 'unknown';
            error_log('PayMongo checkout creation failed (HTTP ' . $providerStatus . ', code ' . $errorCode . '): ' . $message);
            if ($providerStatus === 401) {
                $message = 'PayMongo rejected the API credentials. Check that PAYMONGO_SECRET_KEY is your active PayMongo test secret key, not a Stripe key, and that your PayMongo account is activated.';
            }
        }
        throw new RuntimeException($message);
    }
    $saveSession = $db->prepare('UPDATE orders SET payment_provider_session_id = ? WHERE id = ?');
    $saveSession->execute([$sessionId, $orderId]);

    echo json_encode(['ok' => true, 'reference' => $reference, 'url' => $checkoutUrl]);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    if (isset($orderId) && $orderId > 0) {
        $failOrder = $db->prepare('UPDATE orders SET payment_status = \'failed\' WHERE id = ? AND payment_status = \'pending\'');
        $failOrder->execute([$orderId]);
        $release = $db->prepare('DELETE FROM gift_card_reservations WHERE order_id = ? AND redeemed_at IS NULL');
        $release->execute([$orderId]);
        if ($failOrder->rowCount() === 1) {
            $restoreStock = $db->prepare('UPDATE products p JOIN order_items i ON i.product_id = p.id SET p.stock = p.stock + i.quantity WHERE i.order_id = ?');
            $restoreStock->execute([$orderId]);
            $markStockReleased = $db->prepare('UPDATE orders SET stock_committed = 0 WHERE id = ?');
            $markStockReleased->execute([$orderId]);
        }
    }
    error_log('Checkout error (' . get_class($e) . '): ' . $e->getMessage());
    http_response_code(502);
    echo json_encode([
        'ok' => false,
        'message' => $e instanceof RuntimeException ? $e->getMessage() : 'We could not complete checkout. Please try again.',
    ]);
}
