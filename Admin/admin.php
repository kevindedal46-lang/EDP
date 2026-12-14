<?php

require_once __DIR__ . '/admin_data.php';

$lowStockThreshold = ADMIN_LOW_STOCK_THRESHOLD;
$lowStockCountStatement = $db->prepare('SELECT COUNT(*) FROM products WHERE stock <= ?');
$lowStockCountStatement->execute([$lowStockThreshold]);
$lowStockCount = (int) $lowStockCountStatement->fetchColumn();

$lowStockStatement = $db->prepare(
    'SELECT name, stock FROM products WHERE stock <= ? ORDER BY stock ASC, name ASC LIMIT 6'
);
$lowStockStatement->execute([$lowStockThreshold]);
$lowStockProducts = $lowStockStatement->fetchAll();

$revenueStatement = $db->query(
    "SELECT currency, COALESCE(SUM(total_amount),0) AS total
     FROM orders
     WHERE payment_status='paid' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
     GROUP BY currency"
);
$weeklyRevenue = $revenueStatement->fetchAll();

$stats = [
    'customers' => (int) $db->query("SELECT COUNT(*) FROM users WHERE account_role = 'customer'")->fetchColumn(),
    'orders_today' => (int) $db->query('SELECT COUNT(*) FROM orders WHERE created_at >= CURDATE()')->fetchColumn(),
    'low_stock' => $lowStockCount,
    'awaiting_fulfillment' => (int) $db->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status IN ('pending', 'processing')")->fetchColumn(),
];
$recentOrders = $db->query(
    'SELECT order_reference, customer_name, total_amount, currency, payment_method, payment_status, fulfillment_status, created_at
     FROM orders ORDER BY created_at DESC, id DESC LIMIT 6'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Openbox Admin Dashboard</title>
<link rel="stylesheet" href="../FrontEnd/styles.css">
<link rel="stylesheet" href="../Seller/seller_page.css">
<link rel="stylesheet" href="admin.css">
</head>
<body>
<?php adminNav('dashboard'); ?>
<main class="seller-page-main">
  <span class="seller-page-kicker">Admin workspace</span>
  <h1 class="seller-page-title">Website overview</h1>
  <p class="seller-page-subtitle">Manage the store catalog, orders, and customer accounts.</p>
  <section class="ob-stat-grid" aria-label="Store overview">
    <article class="ob-stat"><span>Customers</span><strong><?php echo number_format($stats['customers']); ?></strong></article>
    <article class="ob-stat"><span>Orders today</span><strong><?php echo number_format($stats['orders_today']); ?></strong></article>
    <article class="ob-stat">
      <span>Paid revenue · 7 days</span>
      <?php if ($weeklyRevenue): ?>
        <div class="ob-stat__lines">
          <?php foreach ($weeklyRevenue as $revenue): ?>
            <div><?php echo adminHtml(adminCurrencySymbol((string) ($revenue['currency'] ?? ''))); ?><?php echo number_format((float) $revenue['total'], 2); ?></div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <strong><?php echo adminHtml('—'); ?></strong>
      <?php endif; ?>
    </article>
    <a class="ob-stat" href="inventory.php"><span>Low-stock products</span><strong><?php echo number_format($stats['low_stock']); ?></strong></a>
    <a class="ob-stat" href="orders.php"><span>To fulfill</span><strong><?php echo number_format($stats['awaiting_fulfillment']); ?></strong></a>
  </section>
  <nav class="admin-actions" aria-label="Admin actions">
    <a class="ob-btn ob-btn--primary" href="products.php">Manage products</a>
    <a class="ob-btn ob-btn--secondary" href="customers.php">Manage customers</a>
    <a class="ob-btn ob-btn--secondary" href="orders.php">Review orders</a>
  </nav>
  <div class="ob-dashboard-grid">
    <section class="ob-panel">
      <h2>Recent orders</h2>
      <?php if ($recentOrders): ?>
        <div class="ob-table-wrap">
        <table class="ob-table">
          <caption class="sr-only">Recent orders</caption>
          <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Total</th><th scope="col">Payment method</th><th scope="col">Payment</th><th scope="col">Delivery</th><th scope="col">Date</th></tr></thead>
          <tbody>
          <?php foreach ($recentOrders as $order):
            $paymentStatus = strtolower(trim((string) $order['payment_status']));
            $deliveryStatus = strtolower(trim((string) $order['fulfillment_status']));
            $paymentMethod = strtolower(trim((string) $order['payment_method']));
            $paymentMethodLabel = $paymentMethod === 'gcash' ? 'GCash'
              : ($paymentMethod === 'card' ? 'Card'
              : ($paymentMethod === 'cod' ? 'Cash on delivery' : 'Unknown'));
            $paymentVariant = in_array($paymentStatus, ['paid'], true) ? 'success'
              : (in_array($paymentStatus, ['failed', 'cancelled'], true) ? 'danger'
              : (in_array($paymentStatus, ['pending', 'processing'], true) ? 'warning' : 'neutral'));
            $deliveryVariant = in_array($deliveryStatus, ['delivered'], true) ? 'success'
              : (in_array($deliveryStatus, ['failed', 'cancelled'], true) ? 'danger'
              : (in_array($deliveryStatus, ['pending', 'processing'], true) ? 'warning' : 'neutral'));
          ?>
            <tr>
              <td><?php echo adminHtml($order['order_reference']); ?></td>
              <td><?php echo adminHtml($order['customer_name']); ?></td>
              <td><?php echo adminHtml(adminCurrencySymbol((string) $order['currency'])); ?><?php echo number_format((float) $order['total_amount'], 2); ?></td>
              <td><span class="ob-badge ob-badge--neutral"><?php echo adminHtml($paymentMethodLabel); ?></span></td>
              <td><span class="ob-badge ob-badge--<?php echo adminHtml($paymentVariant); ?>"><?php echo adminHtml(ucfirst($paymentStatus)); ?></span></td>
              <td><span class="ob-badge ob-badge--<?php echo adminHtml($deliveryVariant); ?>"><?php echo adminHtml(ucfirst($deliveryStatus)); ?></span></td>
              <td><?php echo adminHtml(date('M j, Y', strtotime($order['created_at']))); ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      <?php else: ?>
        <p class="ob-empty">No orders have been placed yet.</p>
      <?php endif; ?>
    </section>
    <section class="ob-panel">
      <h2>Low-stock products</h2>
      <div class="ob-stock-list">
        <?php if ($lowStockProducts): foreach ($lowStockProducts as $product): ?>
          <div class="ob-stock-item"><span><?php echo adminHtml($product['name']); ?></span><strong><?php echo (int) $product['stock']; ?> left</strong></div>
        <?php endforeach; else: ?>
          <p class="ob-empty">No low-stock products.</p>
        <?php endif; ?>
      </div>
    </section>
  </div>
</main>
</body>
</html>
