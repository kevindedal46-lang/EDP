<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/mail-config.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function sendVerificationEmail(string $email, string $name, string $verificationUrl): void
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mail->addAddress($email, $name);
    $mail->isHTML(true);
    $mail->Subject = 'Verify your Openbox email address';
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($verificationUrl, ENT_QUOTES, 'UTF-8');
    $mail->Body = '<p>Hi ' . $safeName . ',</p>'
        . '<p>Click the button below to verify your Openbox email address.</p>'
        . '<p><a href="' . $safeUrl . '" style="display:inline-block;padding:12px 18px;background:#2F5D50;color:#fff;text-decoration:none;border-radius:6px;">Verify email</a></p>'
        . '<p>This link expires in 24 hours. If you did not create this account, you can ignore this email.</p>';
    $mail->AltBody = "Hi {$name},\n\nVerify your Openbox email address here:\n{$verificationUrl}\n\nThis link expires in 24 hours.";
    $mail->send();
}

function sendOrderReceiptEmail(
    string $email,
    string $name,
    string $reference,
    array $items,
    float $subtotal,
    float $shipping,
    float $tax,
    float $discount,
    float $total,
    string $currency,
    string $paymentMethod,
    string $shippingAddress
): void {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;
    $mail->Timeout = 10;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mail->addAddress($email, $name);
    $mail->isHTML(true);
    $mail->Subject = 'Openbox order receipt ' . $reference;
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeReference = htmlspecialchars($reference, ENT_QUOTES, 'UTF-8');
    $safeAddress = htmlspecialchars($shippingAddress, ENT_QUOTES, 'UTF-8');
    $symbol = $currency === 'PHP' ? '₱' : '$';
    $formatAmount = static function (float $amount) use ($symbol): string {
        return $symbol . number_format($amount, 2);
    };
    $rows = '';
    $textItems = [];
    foreach ($items as $item) {
        $itemName = (string) ($item['product_name'] ?? '');
        $quantity = (int) ($item['quantity'] ?? 0);
        $unitPrice = (float) ($item['unit_price'] ?? 0);
        $rows .= '<tr><td style="padding:8px;border-bottom:1px solid #ddd;">'
            . htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') . ' × ' . $quantity
            . '</td><td style="padding:8px;border-bottom:1px solid #ddd;text-align:right;">'
            . htmlspecialchars($formatAmount($unitPrice * $quantity), ENT_QUOTES, 'UTF-8') . '</td></tr>';
        $textItems[] = $itemName . ' x ' . $quantity . ' — ' . $formatAmount($unitPrice * $quantity);
    }
    $paymentLabel = $paymentMethod === 'cod' && $total > 0
        ? 'Cash on Delivery — pay the courier when your order arrives'
        : ($paymentMethod === 'cod'
            ? 'Gift card — paid'
            : ($paymentMethod === 'gcash' ? 'GCash — paid' : 'Credit/debit card — paid'));
    $mail->Body = '<div style="font-family:Arial,sans-serif;color:#242824;max-width:620px;margin:auto;">'
        . '<h1 style="font-size:22px;">Your Openbox order receipt</h1>'
        . '<p>Hi ' . $safeName . ',</p><p>Your order <strong>' . $safeReference . '</strong> has been recorded.</p>'
        . '<table style="width:100%;border-collapse:collapse;">' . $rows . '</table>'
        . '<p>Subtotal: ' . htmlspecialchars($formatAmount($subtotal), ENT_QUOTES, 'UTF-8') . '<br>'
        . 'Shipping: ' . htmlspecialchars($formatAmount($shipping), ENT_QUOTES, 'UTF-8') . '<br>'
        . 'Tax: ' . htmlspecialchars($formatAmount($tax), ENT_QUOTES, 'UTF-8') . '<br>'
        . 'Discounts and gift card: −' . htmlspecialchars($formatAmount($discount), ENT_QUOTES, 'UTF-8') . '<br>'
        . '<strong>Total: ' . htmlspecialchars($formatAmount($total), ENT_QUOTES, 'UTF-8') . '</strong></p>'
        . '<p>Payment: ' . htmlspecialchars($paymentLabel, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p>Deliver to: ' . $safeAddress . '</p>'
        . '<p>We will contact you using the details provided at checkout when delivery information is available.</p></div>';
    $mail->AltBody = "Openbox order receipt {$reference}\n\n"
        . implode("\n", $textItems) . "\n\n"
        . 'Subtotal: ' . $formatAmount($subtotal) . "\n"
        . 'Shipping: ' . $formatAmount($shipping) . "\n"
        . 'Tax: ' . $formatAmount($tax) . "\n"
        . 'Discounts and gift card: -' . $formatAmount($discount) . "\n"
        . 'Total: ' . $formatAmount($total) . "\n"
        . "Payment: {$paymentLabel}\nDeliver to: {$shippingAddress}";
    $mail->send();
}

function sendOrderTrackingEmail(
    string $email,
    string $name,
    string $reference,
    string $fulfillmentStatus,
    string $carrier,
    string $trackingNumber,
    string $trackingUrl
): void {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;
    $mail->Timeout = 10;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mail->addAddress($email, $name);
    $mail->isHTML(true);
    $mail->Subject = 'Openbox order update ' . $reference;

    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeReference = htmlspecialchars($reference, ENT_QUOTES, 'UTF-8');
    $safeStatus = htmlspecialchars(ucfirst($fulfillmentStatus), ENT_QUOTES, 'UTF-8');
    $safeCarrier = htmlspecialchars($carrier, ENT_QUOTES, 'UTF-8');
    $safeTrackingNumber = htmlspecialchars($trackingNumber, ENT_QUOTES, 'UTF-8');
    $trackingInfo = '';
    $textTracking = '';
    if ($trackingNumber !== '') {
        $trackingInfo = '<p><strong>Carrier:</strong> ' . $safeCarrier . '<br>'
            . '<strong>Demo tracking number:</strong> ' . $safeTrackingNumber . '</p>'
            . '<p><em>This tracking information is simulated for the school project and is not connected to a real courier.</em></p>';
        $textTracking = "\nDemo carrier: {$carrier}\nDemo tracking number: {$trackingNumber}"
            . "\nThis tracking information is simulated and is not connected to a real courier.";
    }
    if ($trackingUrl !== '' && $carrier !== 'Demo Courier' && strtolower((string) parse_url($trackingUrl, PHP_URL_SCHEME)) === 'https') {
        $safeTrackingUrl = htmlspecialchars($trackingUrl, ENT_QUOTES, 'UTF-8');
        $trackingInfo .= '<p><a href="' . $safeTrackingUrl . '" style="display:inline-block;padding:12px 18px;background:#2F5D50;color:#fff;text-decoration:none;border-radius:6px;">Track your order</a></p>';
        $textTracking .= "\nTrack your order: {$trackingUrl}";
    }

    $mail->Body = '<div style="font-family:Arial,sans-serif;color:#242824;max-width:620px;margin:auto;">'
        . '<h1 style="font-size:22px;">Your Openbox order has been updated</h1>'
        . '<p>Hi ' . $safeName . ',</p>'
        . '<p>Order <strong>' . $safeReference . '</strong> is now <strong>' . $safeStatus . '</strong>.</p>'
        . $trackingInfo
        . '<p>Visit your <a href="' . htmlspecialchars(APP_BASE_URL . '/FrontEnd/orders.php', ENT_QUOTES, 'UTF-8') . '">order history</a> to check the latest details.</p>'
        . '</div>';
    $mail->AltBody = "Hi {$name},\n\nOrder {$reference} is now {$fulfillmentStatus}."
        . $textTracking
        . "\n\nView your order history: " . APP_BASE_URL . '/FrontEnd/orders.php';
    $mail->send();
}
