<?php

declare(strict_types=1);

session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}
$reference = trim((string) ($_GET['ref'] ?? ''));
if ($reference === '' || strlen($reference) > 40) {
    http_response_code(400);
    exit('Invalid order reference.');
}
$customerEmail = $_SESSION['user_email'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Openbox — Order status</title>
<link rel="icon" type="image/png" href="../images/favicon.png">
<link rel="stylesheet" href="styles.css">
<style>
.receipt-wrap{max-width:700px;margin:0 auto;padding:70px 20px 90px;}
.receipt-card{padding:32px;background:var(--surface);border:1px solid var(--line-dim);border-radius:var(--radius);box-shadow:var(--shadow);}
.receipt-card .label{font:500 11px 'Inter',sans-serif;letter-spacing:.12em;text-transform:uppercase;color:var(--accent);}
.receipt-card h1{margin:12px 0;font-size:clamp(28px,4vw,40px);}
.receipt-message{color:var(--line);line-height:1.6;}
.receipt-number{margin:22px 0;padding:16px;background:var(--blueprint);border-radius:var(--radius-sm);font-size:13px;}
.receipt-number strong{display:block;margin-top:5px;color:var(--paper);font:600 19px 'Inter',sans-serif;}
.receipt-list{display:grid;gap:12px;padding:18px 0;border-top:1px solid var(--line-dim);border-bottom:1px solid var(--line-dim);}
.receipt-item,.receipt-total{display:flex;justify-content:space-between;gap:15px;color:var(--paper);font-size:13px;}
.receipt-item small{display:block;margin-top:4px;color:var(--line);}
.receipt-total{padding-top:16px;font-weight:700;font-size:16px;}
.receipt-meta{display:grid;gap:13px;margin:20px 0;color:var(--line);font-size:13px;line-height:1.5;}
.receipt-meta strong{display:block;color:var(--paper);margin-bottom:3px;}
.receipt-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:24px;}
.receipt-actions a{display:inline-flex;justify-content:center;align-items:center;min-height:44px;padding:0 18px;border-radius:var(--radius-sm);background:var(--accent);color:#fff;text-decoration:none;font:600 13px 'Inter',sans-serif;}
.receipt-actions a.secondary{background:transparent;border:1px solid var(--line-dim);color:var(--paper);}
.receipt-error{color:var(--error);}
</style>
</head>
<body>
<nav class="top"><div class="wrap">
  <?php $storeNavBase = '../'; $storeNavActive = ''; require __DIR__ . '/store-nav-links.php'; ?>
  <div class="auth"><a class="auth-trigger logged-in" href="account.php">My Account</a></div>
</div></nav>
<main class="section">
  <div class="receipt-wrap">
    <section class="receipt-card" aria-live="polite">
      <span class="label" id="receiptLabel">Checking order</span>
      <h1 id="receiptTitle">Confirming your order…</h1>
      <p class="receipt-message" id="receiptMessage">We’re securely checking the payment status with your payment provider. Please keep this page open.</p>
      <div id="receiptDetails"></div>
      <div class="receipt-actions" id="receiptActions" hidden>
        <a href="../index.php#catalog">Continue shopping</a>
        <a class="secondary" href="orders.php">Order history</a>
        <a class="secondary" href="account.php">My account</a>
      </div>
    </section>
  </div>
</main>
<script>
(function(){
  var reference = <?php echo json_encode($reference, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
  var customerEmail = <?php echo json_encode($customerEmail, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
  function escapeHTML(value){
    var element = document.createElement('span');
    element.textContent = String(value || '');
    return element.innerHTML;
  }
  function money(value,currency){
    return (currency === 'PHP' ? '₱' : '$') + Number(value || 0).toFixed(2);
  }
  fetch('../BackEnd-Auth/confirm-checkout.php',{
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body:JSON.stringify({reference:reference})
  }).then(function(response){
    return response.json().then(function(data){
      if (!response.ok || !data.ok) throw new Error(data.message || 'Could not load order details.');
      return data.order;
    });
  }).then(function(order){
    var paid = order.payment_status === 'paid';
    var cod = order.payment_method === 'cod' && order.payment_status === 'unpaid';
    var pending = order.payment_status === 'pending';
    var failed = order.payment_status === 'failed';
    document.getElementById('receiptLabel').textContent = paid ? 'Payment confirmed' : cod ? 'Order placed' : pending ? 'Payment processing' : 'Payment not completed';
    document.getElementById('receiptTitle').textContent = paid ? 'Thanks, your order is confirmed.' : cod ? 'Thanks, we’ve received your order.' : pending ? 'We’re still confirming your payment.' : 'We couldn’t confirm this payment.';
    var receiptMessage;
    if (paid) {
      receiptMessage = order.receipt_email_sent
        ? 'Payment is confirmed. Your order receipt was emailed to ' + order.customer_email + '.'
        : 'Payment is confirmed. Your receipt is shown below, but we could not send the receipt email. Please contact support with your order reference.';
    } else if (cod) {
      receiptMessage = Number(order.total) === 0
        ? 'Your order is fully covered by the gift card.'
        : 'Your order is placed. Please pay the courier when it arrives.';
      receiptMessage += order.receipt_email_sent
        ? ' The receipt was emailed to ' + order.customer_email + '.'
        : ' Your receipt is shown below, but we could not send the receipt email.';
    } else if (pending) {
      receiptMessage = 'The payment provider has not confirmed payment yet. Your cart has been kept; refresh this page in a moment to check again.';
    } else {
      receiptMessage = 'The payment was not completed. Your cart is still available so you can try checkout again.';
    }
    document.getElementById('receiptMessage').textContent = receiptMessage;
    if (failed) document.getElementById('receiptMessage').classList.add('receipt-error');
    var shipping = order.shipping_address || {};
    var address = [shipping.address1,shipping.address2,shipping.city,shipping.region,shipping.postal_code,shipping.country].filter(Boolean).join(', ');
    var tracking = '';
    if (order.tracking_number) {
      var trackingText = escapeHTML(order.tracking_carrier || 'Demo Courier') + ': ' + escapeHTML(order.tracking_number);
      tracking = '<div><strong>Demo tracking</strong>' + trackingText + ' (simulated; not connected to a real courier)</div>';
    }
    var items = (order.items || []).map(function(item){
      return '<div class="receipt-item"><span>' + escapeHTML(item.product_name) + '<small>Qty ' + Number(item.quantity) + ' · ' + money(item.unit_price,order.currency) + ' each</small></span><strong>' + money(Number(item.unit_price)*Number(item.quantity),order.currency) + '</strong></div>';
    }).join('');
    document.getElementById('receiptDetails').innerHTML =
      '<div class="receipt-number">Order reference<strong>' + escapeHTML(order.reference) + '</strong></div>' +
      '<div class="receipt-list">' + items +
      '<div class="receipt-item"><span>Subtotal</span><strong>' + money(order.subtotal,order.currency) + '</strong></div>' +
      '<div class="receipt-item"><span>Standard delivery</span><strong>' + money(order.shipping,order.currency) + '</strong></div>' +
      '<div class="receipt-item"><span>Tax</span><strong>' + money(order.tax,order.currency) + '</strong></div>' +
      '<div class="receipt-item"><span>Discounts & gift card</span><strong>−' + money(order.discount,order.currency) + '</strong></div>' +
      '<div class="receipt-total"><span>Total</span><strong>' + money(order.total,order.currency) + '</strong></div></div>' +
      '<div class="receipt-meta"><div><strong>Delivery to</strong>' + escapeHTML(order.customer_name) + '<br>' + escapeHTML(address) + '</div>' +
      '<div><strong>Contact for updates</strong>' + escapeHTML(order.customer_email) + ' · ' + escapeHTML(order.customer_phone) + '</div>' +
      '<div><strong>Payment</strong>' + (order.payment_method === 'cod' ? 'Cash on Delivery' : order.payment_method === 'gcash' ? 'GCash' : 'Credit/debit card') +
      (cod ? (Number(order.total) > 0 ? ' · Pay the courier on delivery' : ' · Covered by gift card') : paid ? ' · Paid' : ' · Pending confirmation') + '</div>' +
      '<div><strong>Delivery method</strong>' + escapeHTML(order.shipping_method) + '</div>' +
      (tracking || '<div><strong>Demo tracking</strong>Simulated tracking details will be added after dispatch. This project is not connected to a real courier.</div>') + '</div>';
    document.getElementById('receiptActions').hidden = false;
    if (paid || cod) {
      if (customerEmail) localStorage.removeItem('openbox-cart-' + customerEmail.toLowerCase());
    }
  }).catch(function(error){
    document.getElementById('receiptLabel').textContent = 'Order status unavailable';
    document.getElementById('receiptTitle').textContent = 'We couldn’t load your order.';
    document.getElementById('receiptMessage').textContent = error.message + ' Your cart has not been cleared.';
    document.getElementById('receiptMessage').classList.add('receipt-error');
    document.getElementById('receiptActions').hidden = false;
  });
})();
</script>
</body>
</html>
