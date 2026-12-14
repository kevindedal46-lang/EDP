<?php

declare(strict_types=1);

session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/db.php';

$reference = trim((string) ($_GET['ref'] ?? ''));
if ($reference !== '' && strlen($reference) <= 40) {
    $statement = $db->prepare(
        'SELECT id FROM orders WHERE order_reference = ? AND user_id = ? AND payment_status = \'pending\' LIMIT 1'
    );
    $statement->execute([$reference, (int) $_SESSION['user_id']]);
    $orderId = $statement->fetchColumn();
    if ($orderId !== false) {
        $db->beginTransaction();
        $update = $db->prepare('UPDATE orders SET payment_status = \'failed\', stock_committed = 0 WHERE id = ? AND payment_status = \'pending\'');
        $update->execute([(int) $orderId]);
        if ($update->rowCount() === 1) {
            $restoreStock = $db->prepare(
                'UPDATE products p JOIN order_items i ON i.product_id = p.id SET p.stock = p.stock + i.quantity WHERE i.order_id = ?'
            );
            $restoreStock->execute([(int) $orderId]);
            $release = $db->prepare('DELETE FROM gift_card_reservations WHERE order_id = ? AND redeemed_at IS NULL');
            $release->execute([(int) $orderId]);
        }
        $db->commit();
    }
}
header('Location: ../FrontEnd/cart.php');
exit;
