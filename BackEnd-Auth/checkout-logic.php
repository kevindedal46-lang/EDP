<?php

function checkoutFail(string $message, int $status = 400): void
{
    http_response_code($status);
    echo json_encode(['ok' => false, 'message' => $message]);
    exit;
}

function checkoutRequireText(array $input, string $key, string $label, int $maxLength): string
{
    $value = trim((string) ($input[$key] ?? ''));
    if ($value === '' || strlen($value) > $maxLength) {
        checkoutFail($label . ' is required and must be no more than ' . $maxLength . ' characters.');
    }
    return $value;
}

function checkoutNormalizeAddress($address, string $label): array
{
    if (!is_array($address)) {
        checkoutFail($label . ' is incomplete.');
    }

    $normalized = [
        'address1' => trim((string) ($address['address1'] ?? '')),
        'address2' => trim((string) ($address['address2'] ?? '')),
        'city' => trim((string) ($address['city'] ?? '')),
        'region' => trim((string) ($address['region'] ?? '')),
        'postal_code' => trim((string) ($address['postal_code'] ?? '')),
        'country' => trim((string) ($address['country'] ?? '')),
    ];
    foreach (['address1', 'city', 'region', 'postal_code', 'country'] as $key) {
        if ($normalized[$key] === '' || strlen($normalized[$key]) > 120) {
            checkoutFail($label . ' needs a street address, city, region, postal code, and country.');
        }
    }
    if (strlen($normalized['address2']) > 120) {
        checkoutFail($label . ' apartment/unit must be no more than 120 characters.');
    }

    return $normalized;
}

function checkoutLoadItems(PDO $db, $items): array
{
    if (!is_array($items) || $items === [] || count($items) > 50) {
        checkoutFail('Your cart is empty or contains too many different items.');
    }

    $products = getProducts($db);
    $productMap = [];
    foreach ($products as $product) {
        $productMap[$product['name']] = $product;
    }

    $normalizedItems = [];
    $subtotal = 0.0;
    foreach ($items as $item) {
        $name = trim((string) ($item['name'] ?? ''));
        $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($name === '' || $quantity === false || $quantity < 1 || $quantity > 20 || !isset($productMap[$name])) {
            checkoutFail('One or more cart items are invalid.');
        }

        $product = $productMap[$name];
        if ($quantity > (int) $product['stock']) {
            checkoutFail($name . ' does not have enough stock.', 409);
        }
        $price = (float) $product['price'];
        $subtotal += $price * $quantity;
        $normalizedItems[] = [
            'id' => (int) $product['id'],
            'name' => $product['name'],
            'price' => $price,
            'quantity' => $quantity,
        ];
    }

    return [$normalizedItems, round($subtotal, 2)];
}

function checkoutSendReceipt(PDO $db, int $orderId): bool
{
    $statement = $db->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $statement->execute([$orderId]);
    $order = $statement->fetch();
    if (!$order || !empty($order['receipt_email_sent_at'])) {
        return $order !== false;
    }

    $itemsStatement = $db->prepare('SELECT product_name, unit_price, quantity FROM order_items WHERE order_id = ?');
    $itemsStatement->execute([$orderId]);
    $items = $itemsStatement->fetchAll();
    $address = json_decode($order['shipping_address'], true);
    $address = is_array($address) ? $address : [];
    $addressText = implode(', ', array_filter([
        $address['address1'] ?? '',
        $address['address2'] ?? '',
        $address['city'] ?? '',
        $address['region'] ?? '',
        $address['postal_code'] ?? '',
        $address['country'] ?? '',
    ], static function (string $part): bool {
        return $part !== '';
    }));

    try {
        require_once __DIR__ . '/mailer.php';
        sendOrderReceiptEmail(
            $order['customer_email'],
            $order['customer_name'],
            $order['order_reference'],
            $items,
            (float) $order['subtotal'],
            (float) $order['shipping_amount'],
            (float) $order['tax_amount'],
            (float) $order['discount_amount'] + (float) $order['gift_card_amount'],
            (float) $order['total_amount'],
            $order['currency'],
            $order['payment_method'],
            $addressText
        );
        $sent = $db->prepare('UPDATE orders SET receipt_email_sent_at = NOW() WHERE id = ? AND receipt_email_sent_at IS NULL');
        $sent->execute([$orderId]);
        return true;
    } catch (Throwable $e) {
        error_log('Order receipt email failed for ' . $order['order_reference'] . ': ' . $e->getMessage());
        return false;
    }
}

function checkoutUsdToPhpRate(): array
{
    // FX providers may keep the last business-day rate over weekends and holidays.
    $maxRateAgeSeconds = 4 * 86400;
    $cache = $_SESSION['checkout_usd_php_rate'] ?? null;
    $cacheIsUsable = is_array($cache)
        && isset($cache['rate'], $cache['updated_at'], $cache['fetched_at'])
        && is_numeric($cache['rate'])
        && (float) $cache['rate'] > 0
        && is_numeric($cache['updated_at'])
        && is_numeric($cache['fetched_at'])
        && (int) $cache['updated_at'] <= time()
        && time() - (int) $cache['updated_at'] <= $maxRateAgeSeconds
        && (int) $cache['fetched_at'] <= time();

    if ($cacheIsUsable && time() - (int) $cache['fetched_at'] < 1800) {
        return [
            'rate' => (float) $cache['rate'],
            'updated_at' => (int) $cache['updated_at'],
        ];
    }

    if (!function_exists('curl_init')) {
        if ($cacheIsUsable) {
            return ['rate' => (float) $cache['rate'], 'updated_at' => (int) $cache['updated_at']];
        }
        checkoutFail('PHP cURL is required to retrieve the USD to PHP rate.', 500);
    }

    $providers = [
        [
            'url' => 'https://open.er-api.com/v6/latest/USD',
            'name' => 'open.er-api.com',
        ],
        [
            'url' => 'https://api.frankfurter.dev/v1/latest?from=USD&to=PHP',
            'name' => 'api.frankfurter.dev',
        ],
    ];
    foreach ($providers as $provider) {
        $curl = curl_init($provider['url']);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $response = curl_exec($curl);
        $errorNumber = curl_errno($curl);
        $error = curl_error($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($response === false || $errorNumber !== 0 || $status < 200 || $status >= 300) {
            error_log($provider['name'] . ' USD/PHP rate request failed (HTTP ' . $status . ', cURL ' . $errorNumber . '): ' . $error);
            continue;
        }

        $rateData = json_decode($response, true);
        $rate = $rateData['rates']['PHP'] ?? null;
        if ($provider['name'] === 'open.er-api.com') {
            $updatedAt = $rateData['time_last_update_unix'] ?? null;
            $hasValidFormat = is_array($rateData)
                && ($rateData['result'] ?? '') === 'success'
                && ($rateData['base_code'] ?? '') === 'USD';
        } else {
            $rateDate = $rateData['date'] ?? '';
            $updatedAt = is_string($rateDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rateDate)
                ? strtotime($rateDate . ' 00:00:00 UTC')
                : false;
            $hasValidFormat = is_array($rateData) && ($rateData['base'] ?? '') === 'USD';
        }
        if (
            $hasValidFormat
            && is_numeric($rate)
            && (float) $rate > 0
            && is_numeric($updatedAt)
            && (int) $updatedAt <= time()
            && time() - (int) $updatedAt <= $maxRateAgeSeconds
        ) {
            $_SESSION['checkout_usd_php_rate'] = [
                'rate' => (float) $rate,
                'updated_at' => (int) $updatedAt,
                'fetched_at' => time(),
            ];
            return ['rate' => (float) $rate, 'updated_at' => (int) $updatedAt];
        }
        error_log($provider['name'] . ' returned an invalid or outdated USD/PHP rate response.');
    }

    if ($cacheIsUsable) {
        return ['rate' => (float) $cache['rate'], 'updated_at' => (int) $cache['updated_at']];
    }

    checkoutFail('Could not retrieve a current USD to PHP rate. Please try again shortly.', 502);
}

function checkoutQuote(PDO $db, array $input, array $items, float $subtotal, string $paymentMethod): array
{
    $shipping = $subtotal >= 50 ? 0.0 : 6.0;
    $tax = 0.0;
    $promoCode = strtoupper(trim((string) ($input['promo_code'] ?? '')));
    $discount = 0.0;
    if ($promoCode !== '') {
        $statement = $db->prepare(
            'SELECT discount_type, discount_value, minimum_subtotal, max_discount
             FROM promo_codes
             WHERE UPPER(code) = ? AND active = 1
               AND (starts_at IS NULL OR starts_at <= NOW())
               AND (expires_at IS NULL OR expires_at > NOW())
             LIMIT 1'
        );
        $statement->execute([$promoCode]);
        $promo = $statement->fetch();
        if (!$promo) {
            checkoutFail('That promo code is invalid or expired.');
        }
        if ($subtotal < (float) $promo['minimum_subtotal']) {
            checkoutFail('Your order does not meet the minimum subtotal for that promo code.');
        }
        $discount = $promo['discount_type'] === 'percent'
            ? $subtotal * (float) $promo['discount_value'] / 100
            : (float) $promo['discount_value'];
        if ($promo['max_discount'] !== null) {
            $discount = min($discount, (float) $promo['max_discount']);
        }
        $discount = min($subtotal, round($discount, 2));
    }

    $beforeGiftCard = max(0.0, round($subtotal + $shipping + $tax - $discount, 2));
    $giftCardCode = strtoupper(trim((string) ($input['gift_card_code'] ?? '')));
    $giftCardId = null;
    $giftCardAmount = 0.0;
    if ($giftCardCode !== '') {
        if (strlen($giftCardCode) > 100) {
            checkoutFail('That gift card code is invalid.');
        }
        $hash = hash('sha256', $giftCardCode);
        $statement = $db->prepare('SELECT id, balance FROM gift_cards WHERE code_hash = ? AND active = 1 LIMIT 1');
        $statement->execute([$hash]);
        $giftCard = $statement->fetch();
        if (!$giftCard) {
            checkoutFail('That gift card code is invalid or inactive.');
        }
        $availableStatement = $db->prepare(
            'SELECT COALESCE(SUM(amount), 0) FROM gift_card_reservations
             WHERE gift_card_id = ? AND redeemed_at IS NULL AND expires_at > NOW()'
        );
        $availableStatement->execute([(int) $giftCard['id']]);
        $availableBalance = max(0.0, (float) $giftCard['balance'] - (float) $availableStatement->fetchColumn());
        if ($availableBalance <= 0) {
            checkoutFail('That gift card has no available balance.');
        }
        $giftCardId = (int) $giftCard['id'];
        $giftCardAmount = min($beforeGiftCard, $availableBalance);
    }

    $total = max(0.0, round($beforeGiftCard - $giftCardAmount, 2));
    $currency = $paymentMethod === 'gcash' ? 'PHP' : 'USD';
    $rate = null;
    $rateUpdatedAt = null;
    if ($paymentMethod === 'gcash') {
        $exchangeRate = checkoutUsdToPhpRate();
        $rate = $exchangeRate['rate'];
        $rateUpdatedAt = $exchangeRate['updated_at'];
    }

    return [
        'items' => $items,
        'subtotal' => round($subtotal, 2),
        'shipping' => $shipping,
        'tax' => $tax,
        'discount' => $discount,
        'promo_code' => $promoCode !== '' ? $promoCode : null,
        'gift_card_id' => $giftCardId,
        'gift_card_code' => $giftCardCode !== '' ? $giftCardCode : null,
        'gift_card_amount' => round($giftCardAmount, 2),
        'total' => $total,
        'currency' => $currency,
        'exchange_rate' => $rate !== null ? (float) $rate : null,
        'exchange_rate_updated_at' => $rateUpdatedAt !== null ? (int) $rateUpdatedAt : null,
        'display_total' => $currency === 'PHP' ? round($total * (float) $rate, 2) : $total,
        'display_subtotal' => $currency === 'PHP' ? round($subtotal * (float) $rate, 2) : $subtotal,
        'display_shipping' => $currency === 'PHP' ? round($shipping * (float) $rate, 2) : $shipping,
        'display_discount' => $currency === 'PHP' ? round(($discount + $giftCardAmount) * (float) $rate, 2) : round($discount + $giftCardAmount, 2),
        'display_promo_discount' => $currency === 'PHP' ? round($discount * (float) $rate, 2) : $discount,
        'display_gift_card_amount' => $currency === 'PHP' ? round($giftCardAmount * (float) $rate, 2) : $giftCardAmount,
    ];
}
