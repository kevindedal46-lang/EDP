<?php

declare(strict_types=1);

require __DIR__ . '/seller_data.php';

if (empty($_SESSION['order_tracking_csrf'])) {
    $_SESSION['order_tracking_csrf'] = bin2hex(random_bytes(32));
}

$statement = $db->query(
    'SELECT o.order_reference, o.customer_name, o.customer_email, o.customer_phone,
            o.shipping_address, o.payment_method, o.payment_status, o.fulfillment_status,
            o.total_amount, o.currency, o.tracking_carrier, o.tracking_number, o.tracking_url,
            o.created_at,
            (SELECT COALESCE(SUM(i.quantity), 0) FROM order_items i WHERE i.order_id = o.id) AS item_count
     FROM orders o
     ORDER BY o.created_at DESC, o.id DESC
     LIMIT 100'
);
$orders = $statement->fetchAll();
$fulfillmentLabels = [
    'pending' => 'Pending',
    'processing' => 'Processing',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Openbox Admin — Order tracking</title>
<link rel="icon" type="image/png" href="../images/favicon.png">
<link rel="stylesheet" href="../FrontEnd/styles.css">
<link rel="stylesheet" href="../Seller/seller_page.css">
<link rel="stylesheet" href="../Admin/admin.css">
<style>
.seller-orders-intro{margin:8px 0 24px;color:var(--line);font-size:14px;line-height:1.5}
.seller-order-list{display:grid;gap:18px}
.seller-order-card{padding:20px;background:var(--surface);border:1px solid var(--line-dim);border-radius:var(--radius);box-shadow:var(--shadow)}
.seller-order-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;padding-bottom:15px;border-bottom:1px solid var(--line-dim)}
.seller-order-head h2{margin:0 0 5px;font-size:18px}
.seller-order-meta{color:var(--line);font-size:12px;line-height:1.6}
.seller-order-total{color:var(--paper);font-weight:700;white-space:nowrap}
.seller-order-body{display:grid;grid-template-columns:minmax(0,1fr) minmax(300px,1fr);gap:20px;padding-top:16px}
.seller-order-address{color:var(--line);font-size:12px;line-height:1.6;white-space:pre-line}
.seller-order-address strong{display:block;margin-bottom:4px;color:var(--paper)}
.tracking-form{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.tracking-form label{display:grid;gap:5px;color:var(--line);font-size:11px}
.tracking-form select{box-sizing:border-box;width:100%;min-height:38px;padding:8px 10px;border:1px solid var(--line-dim);border-radius:var(--radius-sm);background:var(--blueprint);color:var(--paper);font:12px 'Inter',sans-serif}
.tracking-form button{justify-self:start;min-height:38px;padding:0 14px;border:0;border-radius:var(--radius-sm);background:var(--accent);color:#fff;font:600 12px 'Inter',sans-serif;cursor:pointer}
.tracking-form button.tracking-retry{border:1px solid var(--line-dim);background:transparent;color:var(--accent)}
.tracking-form button:disabled{opacity:.6;cursor:wait}
.tracking-feedback{grid-column:1/-1;min-height:16px;margin:0;color:var(--ok);font-size:12px}
.tracking-feedback.error{color:var(--error)}
.tracking-demo-note{grid-column:1/-1;margin:0;color:var(--line);font-size:12px;line-height:1.5}
.seller-orders-empty{padding:30px;color:var(--line);text-align:center}
@media(max-width:700px){.seller-order-body{grid-template-columns:1fr}.tracking-form{grid-template-columns:1fr}}
</style>
</head>
<body>
<?php adminNav('orders'); ?>
<main class="seller-page-main">
  <span class="seller-page-kicker">Admin workspace / Orders</span>
  <h1 class="seller-page-title">Orders & tracking.</h1>
  <p class="seller-orders-intro">Update fulfillment status using simulated tracking details for this school project. No real courier service or tracking link is used. Customers receive an email when shipment status changes.</p>
  <section class="seller-order-list" aria-label="Customer orders">
    <?php if ($orders === []): ?>
      <div class="seller-page-panel seller-orders-empty">No customer orders have been placed yet.</div>
    <?php else: ?>
      <?php foreach ($orders as $order): ?>
        <?php
          $address = json_decode($order['shipping_address'], true);
          $address = is_array($address) ? $address : [];
          $addressText = implode(', ', array_filter([
              $address['address1'] ?? '',
              $address['address2'] ?? '',
              $address['city'] ?? '',
              $address['region'] ?? '',
              $address['postal_code'] ?? '',
              $address['country'] ?? '',
          ], static function (string $part): bool { return $part !== ''; }));
          $currencySymbol = $order['currency'] === 'PHP' ? '₱' : '$';
          $currentStatus = $order['fulfillment_status'];
          $locked = $order['payment_status'] !== 'paid'
              && !($order['payment_method'] === 'cod' && $order['payment_status'] === 'unpaid');
        ?>
        <article class="seller-order-card">
          <header class="seller-order-head">
            <div>
              <h2><?php echo htmlspecialchars($order['order_reference'], ENT_QUOTES, 'UTF-8'); ?></h2>
              <div class="seller-order-meta">
                <?php echo htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8'); ?>
                · <?php echo htmlspecialchars($order['customer_email'], ENT_QUOTES, 'UTF-8'); ?>
                · <?php echo htmlspecialchars($order['customer_phone'], ENT_QUOTES, 'UTF-8'); ?><br>
                <?php echo (int) $order['item_count']; ?> item<?php echo (int) $order['item_count'] === 1 ? '' : 's'; ?>
                · <?php echo htmlspecialchars(ucfirst($order['payment_method']), ENT_QUOTES, 'UTF-8'); ?>
                · Payment <?php echo htmlspecialchars(ucfirst($order['payment_status']), ENT_QUOTES, 'UTF-8'); ?>
                · <?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($order['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
              </div>
            </div>
            <strong class="seller-order-total"><?php echo $currencySymbol . number_format((float) $order['total_amount'], 2); ?></strong>
          </header>
          <div class="seller-order-body">
            <div class="seller-order-address"><strong>Ship to</strong><?php echo htmlspecialchars($addressText, ENT_QUOTES, 'UTF-8'); ?></div>
            <form class="tracking-form">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['order_tracking_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
              <input type="hidden" name="order_reference" value="<?php echo htmlspecialchars($order['order_reference'], ENT_QUOTES, 'UTF-8'); ?>">
              <label>Status
                <select name="fulfillment_status" <?php echo $locked ? 'disabled' : ''; ?>>
                  <?php foreach ($fulfillmentLabels as $value => $label): ?>
                    <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $currentStatus === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <p class="tracking-demo-note">Shipped/delivered statuses automatically use Demo Courier with a DEMO tracking number. These details do not track a real package.</p>
              <button type="submit" <?php echo $locked ? 'disabled' : ''; ?>>Save tracking</button>
              <button class="tracking-retry" type="button" <?php echo $locked ? 'disabled' : ''; ?>>Resend customer email</button>
              <p class="tracking-feedback" role="status" aria-live="polite"><?php echo $locked ? 'Updates are available after online payment is confirmed.' : ''; ?></p>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>
<script>
document.querySelectorAll('.tracking-form').forEach(function(form){
  form.querySelector('.tracking-retry').addEventListener('click', function(){
    form.dataset.retryNotification = 'true';
    form.requestSubmit();
  });
  form.addEventListener('submit', function(event){
    event.preventDefault();
    var button = form.querySelector('button[type="submit"]');
    var feedback = form.querySelector('.tracking-feedback');
    button.disabled = true;
    button.textContent = 'Saving…';
    feedback.classList.remove('error');
    feedback.textContent = '';
    fetch('../BackEnd-Auth/update-order-tracking.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({
        csrf_token:form.elements.csrf_token.value,
        order_reference:form.elements.order_reference.value,
        fulfillment_status:form.elements.fulfillment_status.value,
        retry_notification:form.dataset.retryNotification === 'true'
      })
    }).then(function(response){
      return response.json().then(function(data){
        if (!response.ok || !data.ok) throw new Error(data.message || 'Could not save tracking details.');
        if (data.notification_sent) {
          feedback.textContent = 'Order updated. Customer tracking email sent.';
          form.dataset.retryNotification = 'false';
        } else if (data.notification_attempted) {
          feedback.textContent = 'Order updated, but the customer email could not be sent. Retry the email when the mail service is available.';
          form.dataset.retryNotification = 'true';
        } else {
          feedback.textContent = 'Order tracking updated.';
          form.dataset.retryNotification = 'false';
        }
      });
    }).catch(function(error){
      feedback.classList.add('error');
      feedback.textContent = error.message;
    }).finally(function(){
      button.disabled = false;
      button.textContent = 'Save tracking';
    });
  });
});
</script>
</body>
</html>
