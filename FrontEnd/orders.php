<?php

declare(strict_types=1);

session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['account_role'] ?? 'customer') !== 'customer') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../BackEnd-Auth/db.php';

$statement = $db->prepare(
    'SELECT o.order_reference, o.payment_method, o.payment_status, o.fulfillment_status,
            o.total_amount, o.currency, o.created_at, o.tracking_carrier, o.tracking_number, o.tracking_url,
            COUNT(i.id) AS item_count
     FROM orders o
     LEFT JOIN order_items i ON i.order_id = o.id
     WHERE o.user_id = ?
     GROUP BY o.id, o.order_reference, o.payment_method, o.payment_status, o.fulfillment_status,
              o.total_amount, o.currency, o.created_at, o.tracking_carrier, o.tracking_number, o.tracking_url
     ORDER BY o.created_at DESC, o.id DESC'
);
$statement->execute([(int) $_SESSION['user_id']]);
$orders = $statement->fetchAll();

function orderStatusLabel(string $status): string
{
    return ucfirst(str_replace('_', ' ', $status));
}

function orderPaymentLabel(string $method): string
{
    $labels = [
        'cod' => 'Cash on Delivery',
        'gcash' => 'GCash',
        'card' => 'Credit/debit card',
    ];
    return $labels[$method] ?? 'Payment method';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Openbox — Order history</title>
<link rel="icon" type="image/png" href="../images/favicon.png">
<link rel="stylesheet" href="styles.css">
<style>
.orders-page{min-height:calc(100vh - 68px);padding:56px 0 88px;background:var(--blueprint);}
.orders-shell{max-width:1120px;margin:0 auto;padding:0 28px;}
.orders-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;margin-bottom:30px;flex-wrap:wrap;}
.orders-heading .label{font:500 11px 'Inter',sans-serif;letter-spacing:.12em;text-transform:uppercase;color:var(--accent);}
.orders-heading h1{margin:8px 0;font-size:clamp(30px,4vw,42px);}
.orders-heading p{margin:0;color:var(--line);font-size:14px;}
.orders-card{overflow:hidden;background:var(--surface);border:1px solid var(--line-dim);border-radius:var(--radius);box-shadow:var(--shadow);}
.orders-table{width:100%;border-collapse:collapse;text-align:left;}
.orders-table th,.orders-table td{padding:16px 18px;border-bottom:1px solid var(--line-dim);vertical-align:middle;}
.orders-table th{color:var(--line);font:500 11px 'Inter',sans-serif;letter-spacing:.06em;text-transform:uppercase;}
.orders-table td{color:var(--paper);font-size:13px;}
.orders-table tbody tr:last-child td{border-bottom:0;}
.order-ref{font-weight:600;white-space:nowrap;}
.order-sub{display:block;margin-top:4px;color:var(--line);font-size:11px;}
.status-pair{display:grid;gap:5px;white-space:nowrap;}
.status-label{color:var(--line);font-size:11px;}
.order-total{font-weight:700;white-space:nowrap;}
.order-link,.orders-back{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:0 13px;border:1px solid var(--line-dim);border-radius:var(--radius-sm);color:var(--accent);font:600 12px 'Inter',sans-serif;text-decoration:none;white-space:nowrap;}
.order-link:hover,.orders-back:hover{border-color:var(--accent);background:var(--accent-soft);}
.orders-empty{text-align:center;padding:58px 24px;}
.orders-empty h2{margin:0 0 8px;font-size:22px;}
.orders-empty p{margin:0 auto 22px;color:var(--line);font-size:14px;}
.orders-empty .orders-back{border-color:var(--accent);background:var(--accent);color:#fff;}
.orders-help{margin:15px 0 0;color:var(--line);font-size:12px;line-height:1.5;}
@media(max-width:760px){
  .orders-shell{padding:0 16px}
  .orders-card{overflow:visible;background:transparent;border:0;box-shadow:none}
  .orders-table,.orders-table tbody{display:block;width:100%}
  .orders-table thead{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}
  .orders-table tr{display:grid;grid-template-columns:1fr auto;gap:10px;margin-bottom:12px;padding:16px;background:var(--surface);border:1px solid var(--line-dim);border-radius:var(--radius);box-shadow:var(--shadow)}
  .orders-table td{display:block;padding:0;border:0}
  .orders-table td:nth-child(1){grid-column:1}
  .orders-table td:nth-child(2){grid-column:2;grid-row:1}
  .orders-table td:nth-child(3){grid-column:1}
  .orders-table td:nth-child(4){grid-column:2;grid-row:2;text-align:right}
  .orders-table td:nth-child(5){grid-column:1/-1;justify-self:start}
}
</style>
</head>
<body>
<nav class="top">
  <div class="wrap">
    <?php $storeNavBase = '../'; $storeNavActive = ''; require __DIR__ . '/store-nav-links.php'; ?>
    <div class="auth">
      <a href="cart.php" class="nav-cart" aria-label="View cart" title="View cart"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg><span id="ordersCartCount">0</span></a>
      <button class="auth-trigger logged-in" id="ordersAccountButton" type="button" aria-haspopup="menu" aria-expanded="false">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
        <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Customer', ENT_QUOTES, 'UTF-8'); ?>
      </button>
      <div class="user-menu" id="ordersUserMenu" role="menu">
        <a href="account.php" class="user-menu-link" role="menuitem">My Account</a>
        <a href="orders.php" class="user-menu-link" role="menuitem" aria-current="page">Order history</a>
        <a href="password.php" class="user-menu-link" role="menuitem">Password</a>
        <button type="button" id="ordersLogout" role="menuitem">Log out</button>
      </div>
    </div>
  </div>
</nav>
<main class="orders-page">
  <div class="orders-shell">
    <header class="orders-heading">
      <div><span class="label">Your account</span><h1>Order history</h1><p>Review your orders, payment status, and delivery progress.</p></div>
      <a class="orders-back" href="account.php">Back to my account</a>
    </header>
    <?php if ($orders === []): ?>
      <section class="orders-card orders-empty">
        <h2>No orders yet</h2>
        <p>When you place an order, you’ll find its receipt and delivery status here.</p>
        <a class="orders-back" href="../index.php#catalog">Explore the catalog</a>
      </section>
    <?php else: ?>
      <section class="orders-card">
        <table class="orders-table">
          <thead><tr><th>Order</th><th>Placed</th><th>Payment & delivery</th><th>Total</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($orders as $order): ?>
            <tr>
              <td><span class="order-ref"><?php echo htmlspecialchars($order['order_reference'], ENT_QUOTES, 'UTF-8'); ?></span><span class="order-sub"><?php echo (int) $order['item_count']; ?> item<?php echo (int) $order['item_count'] === 1 ? '' : 's'; ?></span></td>
              <td><?php echo htmlspecialchars(date('M j, Y', strtotime($order['created_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
              <td><span class="status-pair"><span><?php echo htmlspecialchars(orderPaymentLabel($order['payment_method']), ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars(orderStatusLabel($order['payment_status']), ENT_QUOTES, 'UTF-8'); ?></span><span class="status-label">Delivery: <?php echo htmlspecialchars(orderStatusLabel($order['fulfillment_status']), ENT_QUOTES, 'UTF-8'); ?></span><?php if (!empty($order['tracking_number'])): ?><span class="status-label">Demo tracking: <?php echo htmlspecialchars(trim(($order['tracking_carrier'] ?? 'Demo Courier') . ' ' . $order['tracking_number']), ENT_QUOTES, 'UTF-8'); ?> (simulated)</span><?php endif; ?></span></td>
              <td class="order-total"><?php echo $order['currency'] === 'PHP' ? '₱' : '$'; ?><?php echo number_format((float) $order['total_amount'], 2); ?></td>
              <td><a class="order-link" href="payment-success.php?ref=<?php echo rawurlencode($order['order_reference']); ?>">View order</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </section>
      <p class="orders-help">Opening an order also checks the current payment status with Stripe or PayMongo.</p>
    <?php endif; ?>
  </div>
</main>
<script>
(function(){
  var email = <?php echo json_encode($_SESSION['user_email'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
  var key = 'openbox-cart-' + String(email || '').toLowerCase();
  var count = document.getElementById('ordersCartCount');
  try {
    var items = JSON.parse(localStorage.getItem(key) || '[]');
    count.textContent = items.reduce(function(total,item){ return total + Number(item.quantity || 1); }, 0);
  } catch (error) {
    count.textContent = '0';
  }

  var accountButton = document.getElementById('ordersAccountButton');
  var userMenu = document.getElementById('ordersUserMenu');
  accountButton.addEventListener('click', function(event){
    event.stopPropagation();
    userMenu.classList.toggle('open');
    accountButton.setAttribute('aria-expanded', userMenu.classList.contains('open') ? 'true' : 'false');
  });
  document.addEventListener('click', function(event){
    if (!event.target.closest('.auth')) {
      userMenu.classList.remove('open');
      accountButton.setAttribute('aria-expanded', 'false');
    }
  });
  document.getElementById('ordersLogout').addEventListener('click', function(){
    fetch('../BackEnd-Auth/logout.php', {method:'POST'})
      .finally(function(){ window.location.href = '../index.php'; });
  });
})();
</script>
</body>
</html>
