<?php

declare(strict_types=1);

session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['account_role'] ?? 'customer') !== 'customer') {
    header('Location: ../index.php');
    exit;
}
if (empty($_SESSION['checkout_csrf_token'])) {
    $_SESSION['checkout_csrf_token'] = bin2hex(random_bytes(32));
}
$name = $_SESSION['user_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Openbox — Checkout</title>
<link rel="icon" type="image/png" href="../images/favicon.png">
<link rel="stylesheet" href="styles.css">
<style>
.checkout-page{min-height:calc(100vh - 68px);padding:52px 0 88px;background:var(--blueprint);}
[hidden]{display:none!important;}
.checkout-shell{max-width:1120px;margin:0 auto;padding:0 28px;}
.checkout-heading{margin-bottom:30px;}
.checkout-heading .label,.checkout-step-kicker{font:500 11px 'Inter',sans-serif;letter-spacing:.12em;text-transform:uppercase;color:var(--accent);}
.checkout-heading h1{margin-top:8px;font-size:clamp(30px,4vw,42px);}
.checkout-layout{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:32px;align-items:start;}
.checkout-main,.checkout-summary{background:var(--surface);border:1px solid var(--line-dim);border-radius:var(--radius);box-shadow:var(--shadow);padding:28px;}
.checkout-progress{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:0 0 28px;padding:0;list-style:none;}
.checkout-progress li{border-top:3px solid var(--line-dim);padding-top:9px;color:var(--line);font:500 11px 'Inter',sans-serif;}
.checkout-progress li.active,.checkout-progress li.done{border-color:var(--accent);color:var(--accent);}
.checkout-step{display:none;}
.checkout-step.active{display:block;}
.checkout-step h2,.checkout-summary h2{margin:7px 0 8px;font-size:23px;}
.checkout-step-intro,.checkout-summary-note{margin:0 0 20px;color:var(--line);font-size:13px;line-height:1.55;}
.checkout-fields{display:grid;grid-template-columns:1fr 1fr;gap:15px;}
.checkout-field{min-width:0;}
.checkout-field.full{grid-column:1/-1;}
.checkout-field label{display:block;margin-bottom:6px;color:var(--paper);font-size:12px;font-weight:600;}
.checkout-field input,.checkout-field select{box-sizing:border-box;width:100%;min-height:44px;padding:10px 12px;border:1px solid var(--line-dim);border-radius:var(--radius-sm);background:var(--blueprint);color:var(--paper);font:14px 'Inter',sans-serif;}
.checkout-field input:focus,.checkout-field select:focus{outline:2px solid var(--accent);outline-offset:1px;}
.checkout-field input[readonly]{opacity:.8;}
.checkout-toggle{display:flex;align-items:flex-start;gap:10px;margin:16px 0;color:var(--paper);font-size:13px;line-height:1.5;}
.checkout-toggle input{margin-top:3px;accent-color:var(--accent);}
.payment-options{display:grid;gap:10px;}
.payment-option{display:flex;align-items:flex-start;gap:12px;padding:15px;border:1px solid var(--line-dim);border-radius:var(--radius-sm);cursor:pointer;}
.payment-option:has(input:checked){border-color:var(--accent);background:var(--accent-soft);}
.payment-option input{margin-top:3px;accent-color:var(--accent);}
.payment-option strong{display:block;color:var(--paper);font-size:14px;}
.payment-option small{display:block;margin-top:4px;color:var(--line);font-size:12px;line-height:1.4;}
.checkout-nav{display:flex;justify-content:space-between;gap:12px;margin-top:26px;padding-top:20px;border-top:1px solid var(--line-dim);}
.checkout-btn{min-height:44px;padding:0 20px;border:1px solid var(--accent);border-radius:var(--radius-sm);background:var(--accent);color:#fff;font:600 13px 'Inter',sans-serif;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;}
.checkout-btn:hover{background:var(--accent-dim);}
.checkout-btn.secondary{border-color:var(--line-dim);background:transparent;color:var(--paper);}
.checkout-btn:disabled{opacity:.6;cursor:wait;}
.checkout-message{min-height:20px;margin:14px 0 0;color:var(--error);font-size:13px;}
.code-row{display:flex;gap:8px;}
.code-row input{flex:1;}
.code-row button{padding:0 15px;}
.code-status{min-height:20px;margin:7px 0 0;color:var(--ok);font-size:12px;}
.summary-lines{display:grid;gap:12px;margin-top:18px;}
.summary-line{display:flex;justify-content:space-between;gap:12px;color:var(--line);font-size:13px;}
.summary-line strong{color:var(--paper);text-align:right;}
.summary-total{margin-top:6px;padding-top:16px;border-top:1px solid var(--line-dim);font-weight:700;font-size:15px;}
.summary-total strong{font-size:22px;}
.summary-items{display:grid;gap:11px;padding-bottom:16px;border-bottom:1px solid var(--line-dim);}
.summary-item{display:flex;justify-content:space-between;gap:14px;color:var(--paper);font-size:12px;}
.summary-item small{display:block;margin-top:3px;color:var(--line);}
.summary-address{white-space:pre-line;line-height:1.5;color:var(--line);font-size:12px;}
.review-block{padding:15px 0;border-bottom:1px solid var(--line-dim);}
.review-block:first-of-type{padding-top:0;}
.review-title{display:flex;justify-content:space-between;gap:12px;margin-bottom:8px;color:var(--paper);font-size:13px;font-weight:600;}
.review-title button{border:0;background:transparent;color:var(--accent);font:600 12px 'Inter',sans-serif;cursor:pointer;}
.exchange-note{margin:12px 0 0;color:var(--line);font-size:11px;line-height:1.5;}
.checkout-empty{text-align:center;padding:42px 20px;background:var(--surface);border:1px solid var(--line-dim);border-radius:var(--radius);}
@media(max-width:850px){.checkout-layout{grid-template-columns:1fr}.checkout-summary{order:-1}.checkout-summary h2{font-size:19px}.checkout-summary .summary-lines{grid-template-columns:1fr 1fr}.summary-total{grid-column:1/-1}}
@media(max-width:560px){.checkout-shell{padding:0 16px}.checkout-page{padding:36px 0 64px}.checkout-main,.checkout-summary{padding:20px}.checkout-progress{gap:5px}.checkout-progress li{font-size:9px}.checkout-fields{grid-template-columns:1fr}.checkout-field.full{grid-column:auto}.checkout-nav .checkout-btn{padding:0 13px}.checkout-summary .summary-lines{grid-template-columns:1fr}}
</style>
</head>
<body>
<nav class="top"><div class="wrap">
  <?php $storeNavBase = '../'; $storeNavActive = ''; require __DIR__ . '/store-nav-links.php'; ?>
  <div class="auth"><span><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></span></div>
</div></nav>
<main class="checkout-page">
  <div class="checkout-shell">
    <header class="checkout-heading"><span class="label">Secure checkout</span><h1>Complete your order</h1></header>
    <div id="checkoutEmpty" class="checkout-empty" hidden><h2>Your cart is empty</h2><p>Add an item before checking out.</p><a class="checkout-btn" href="../index.php#catalog">Explore the catalog</a></div>
    <div id="checkoutLayout" class="checkout-layout">
      <section class="checkout-main" aria-label="Checkout details">
        <ol class="checkout-progress" aria-label="Checkout progress">
          <li class="active">Delivery</li><li>Offers</li><li>Payment</li><li>Review</li>
        </ol>
        <div class="checkout-step active" data-step="1">
          <span class="checkout-step-kicker">Step 1 of 4</span><h2>Shipping & contact</h2>
          <p class="checkout-step-intro">Where should we deliver your order? We’ll use your contact details for receipt and delivery updates.</p>
          <div class="checkout-fields">
            <div class="checkout-field full"><label for="customerName">Full name</label><input id="customerName" autocomplete="name" maxlength="120" required value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div class="checkout-field"><label for="customerEmail">Email address</label><input id="customerEmail" type="email" autocomplete="email" maxlength="255" required value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div class="checkout-field"><label for="customerPhone">Phone for delivery updates</label><input id="customerPhone" type="tel" autocomplete="tel" maxlength="40" required></div>
            <div class="checkout-field full"><label for="shipAddress1">Street address</label><input id="shipAddress1" autocomplete="address-line1" maxlength="120" required></div>
            <div class="checkout-field full"><label for="shipAddress2">Apartment, suite, unit (optional)</label><input id="shipAddress2" autocomplete="address-line2" maxlength="120"></div>
            <div class="checkout-field"><label for="shipCity">City</label><input id="shipCity" autocomplete="address-level2" maxlength="120" required></div>
            <div class="checkout-field"><label for="shipRegion">State / province / region</label><input id="shipRegion" autocomplete="address-level1" maxlength="120" required></div>
            <div class="checkout-field"><label for="shipPostal">Postal code</label><input id="shipPostal" autocomplete="postal-code" maxlength="40" required></div>
            <div class="checkout-field"><label for="shipCountry">Country</label><input id="shipCountry" autocomplete="country-name" maxlength="120" required></div>
          </div>
          <div class="review-block"><div class="review-title"><span>Shipping method</span></div><label class="checkout-toggle" style="margin:8px 0 0;"><input type="radio" checked disabled><span><strong>Standard delivery</strong><br>Free on orders of $50 or more; otherwise $6.00.</span></label></div>
        </div>
        <div class="checkout-step" data-step="2">
          <span class="checkout-step-kicker">Step 2 of 4</span><h2>Promotions & gift cards</h2>
          <p class="checkout-step-intro">Add a valid promo code or gift card. Your total updates when the code is accepted.</p>
          <div class="checkout-field"><label for="promoCode">Promo code</label><div class="code-row"><input id="promoCode" autocomplete="off" maxlength="80" placeholder="Enter promo code"><button class="checkout-btn secondary" type="button" id="applyPromo">Apply</button></div><p id="promoStatus" class="code-status" role="status"></p></div>
          <div class="checkout-field" style="margin-top:20px;"><label for="giftCardCode">Gift card</label><div class="code-row"><input id="giftCardCode" autocomplete="off" maxlength="100" placeholder="Enter gift card code"><button class="checkout-btn secondary" type="button" id="applyGiftCard">Apply</button></div><p id="giftStatus" class="code-status" role="status"></p></div>
        </div>
        <div class="checkout-step" data-step="3">
          <span class="checkout-step-kicker">Step 3 of 4</span><h2>Payment method</h2>
          <p class="checkout-step-intro">Choose how you’d like to pay. Card information is entered securely on Stripe; GCash is handled by PayMongo.</p>
          <div class="payment-options">
            <label class="payment-option"><input type="radio" name="paymentMethod" value="card" checked><span><strong>Credit or debit card</strong><small>Secure card checkout provided by Stripe.</small></span></label>
            <label class="payment-option"><input type="radio" name="paymentMethod" value="gcash"><span><strong>GCash</strong><small>You’ll continue to PayMongo’s secure GCash test checkout.</small></span></label>
            <label class="payment-option"><input type="radio" name="paymentMethod" value="cod"><span><strong>Cash on Delivery</strong><small>Pay the delivery courier when your order arrives.</small></span></label>
          </div>
        </div>
        <div class="checkout-step" data-step="4">
          <span class="checkout-step-kicker">Step 4 of 4</span><h2>Review your order</h2>
          <p class="checkout-step-intro">Check your delivery details, items, and total before placing your order.</p>
          <div id="reviewDetails"></div>
          <div id="reviewItems" class="summary-items"></div>
          <p class="exchange-note" id="exchangeNote"></p>
        </div>
        <p class="checkout-message" id="checkoutMessage" role="alert" aria-live="polite"></p>
        <div class="checkout-nav">
          <button class="checkout-btn secondary" type="button" id="backBtn" hidden>Back</button>
          <button class="checkout-btn" type="button" id="nextBtn">Continue to offers</button>
        </div>
      </section>
      <aside class="checkout-summary" aria-label="Order summary">
        <span class="checkout-step-kicker">Your order</span><h2>Order summary</h2>
        <div class="summary-items" id="summaryItems"></div>
        <div class="summary-lines">
          <div class="summary-line"><span>Subtotal</span><strong id="summarySubtotal">—</strong></div>
          <div class="summary-line"><span>Standard delivery</span><strong id="summaryShipping">—</strong></div>
          <div class="summary-line"><span>Tax</span><strong id="summaryTax">$0.00</strong></div>
          <div class="summary-line"><span>Discounts & gift card</span><strong id="summaryDiscount">—</strong></div>
          <div class="summary-line summary-total"><span>Total</span><strong id="summaryTotal">—</strong></div>
        </div>
        <p class="checkout-summary-note">Standard delivery is free on orders of $50 or more. Tax is currently $0.00 because tax calculation is not configured.</p>
      </aside>
    </div>
  </div>
</main>
<script>
(function(){
  var userEmail = <?php echo json_encode($_SESSION['user_email'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
  var csrfToken = <?php echo json_encode($_SESSION['checkout_csrf_token']); ?>;
  var cartKey = 'openbox-cart-' + String(userEmail || '').toLowerCase();
  var steps = Array.prototype.slice.call(document.querySelectorAll('.checkout-step'));
  var progress = Array.prototype.slice.call(document.querySelectorAll('.checkout-progress li'));
  var currentStep = 1;
  var appliedPromo = '';
  var appliedGiftCard = '';
  var lastQuote = null;
  var currency = 'USD';
  var message = document.getElementById('checkoutMessage');

  function readCart(){
    try { return JSON.parse(localStorage.getItem(cartKey) || '[]'); }
    catch (error) { return []; }
  }
  function money(amount, code){
    var symbol = code === 'PHP' ? '₱' : '$';
    return symbol + Number(amount || 0).toFixed(2);
  }
  function setMessage(text){ message.textContent = text || ''; }
  function cartPayload(){
    return readCart().map(function(item){
      return {name: String(item.name || ''), quantity: Number(item.quantity || 1)};
    });
  }
  function address(prefix){
    return {
      address1: document.getElementById(prefix + 'Address1').value.trim(),
      address2: document.getElementById(prefix + 'Address2').value.trim(),
      city: document.getElementById(prefix + 'City').value.trim(),
      region: document.getElementById(prefix + 'Region').value.trim(),
      postal_code: document.getElementById(prefix + 'Postal').value.trim(),
      country: document.getElementById(prefix + 'Country').value.trim()
    };
  }
  function selectedPayment(){
    var selected = document.querySelector('input[name="paymentMethod"]:checked');
    return selected ? selected.value : 'card';
  }
  function payload(action){
    var shipping = address('ship');
    return {
      action: action,
      csrf_token: csrfToken,
      items: cartPayload(),
      payment_method: selectedPayment(),
      customer_name: document.getElementById('customerName').value.trim(),
      customer_email: document.getElementById('customerEmail').value.trim(),
      customer_phone: document.getElementById('customerPhone').value.trim(),
      shipping_address: shipping,
      billing_address: shipping,
      promo_code: appliedPromo,
      gift_card_code: appliedGiftCard
    };
  }
  function showQuote(quote){
    lastQuote = quote;
    currency = quote.currency;
    document.getElementById('summaryItems').innerHTML = quote.items.map(function(item){
      return '<div class="summary-item"><span>' + escapeHTML(item.name) + '<small>Qty ' + item.quantity + '</small></span><strong>' + money(item.line_total, currency) + '</strong></div>';
    }).join('');
    document.getElementById('reviewItems').innerHTML = quote.items.map(function(item){
      return '<div class="summary-item"><span>' + escapeHTML(item.name) + '<small>Qty ' + item.quantity + ' · ' + money(item.unit_price, currency) + ' each</small></span><strong>' + money(item.line_total, currency) + '</strong></div>';
    }).join('');
    document.getElementById('summarySubtotal').textContent = money(quote.subtotal, currency);
    document.getElementById('summaryShipping').textContent = money(quote.shipping, currency);
    document.getElementById('summaryTax').textContent = money(quote.tax, currency);
    document.getElementById('summaryDiscount').textContent = quote.discount > 0 ? '−' + money(quote.discount, currency) : money(0, currency);
    document.getElementById('summaryTotal').textContent = money(quote.total, currency);
    if (quote.exchange_rate) {
      var date = new Date(Number(quote.exchange_rate_updated_at) * 1000);
      document.getElementById('exchangeNote').textContent = 'GCash total uses the latest available USD/PHP rate (1 USD = ' + Number(quote.exchange_rate).toFixed(4) + ' PHP; updated ' + date.toLocaleString() + ').';
    } else {
      document.getElementById('exchangeNote').textContent = '';
    }
  }
  function requestQuote(){
    return fetch('../BackEnd-Auth/checkout-action.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify(payload('quote'))
    }).then(function(response){
      return response.json().then(function(data){
        if (!response.ok || !data.ok) throw new Error(data.message || 'Could not calculate the order total.');
        showQuote(data.quote);
        return data.quote;
      });
    });
  }
  function renderReview(){
    var details = document.getElementById('reviewDetails');
    var shipping = address('ship');
    var paymentLabels = {card:'Credit/debit card',gcash:'GCash',cod:'Cash on Delivery'};
    details.innerHTML =
      '<div class="review-block"><div class="review-title"><span>Delivery</span><button type="button" data-edit-step="1">Edit</button></div><div class="summary-address">' +
      escapeHTML(document.getElementById('customerName').value) + '\n' +
      escapeHTML(shipping.address1) + (shipping.address2 ? ', ' + escapeHTML(shipping.address2) : '') + '\n' +
      escapeHTML(shipping.city) + ', ' + escapeHTML(shipping.region) + ' ' + escapeHTML(shipping.postal_code) + '\n' +
      escapeHTML(shipping.country) + '\n' + escapeHTML(document.getElementById('customerEmail').value) + ' · ' +
      escapeHTML(document.getElementById('customerPhone').value) + '</div></div>' +
      '<div class="review-block"><div class="review-title"><span>Payment</span><button type="button" data-edit-step="3">Edit</button></div><div class="summary-address">' +
      escapeHTML(paymentLabels[selectedPayment()]) + '</div></div>' +
      '<div class="review-block"><div class="review-title"><span>Delivery method</span></div><div class="summary-address">Standard delivery</div></div>' +
      '<div class="review-block"><div class="review-title"><span>Codes</span><button type="button" data-edit-step="2">Edit</button></div><div class="summary-address">' +
      escapeHTML([appliedPromo ? 'Promo: ' + appliedPromo : '', appliedGiftCard ? 'Gift card applied' : 'No codes applied'].filter(Boolean).join('\n')) + '</div></div>';
    document.querySelectorAll('[data-edit-step]').forEach(function(button){
      button.addEventListener('click', function(){ showStep(Number(button.dataset.editStep)); });
    });
    if (!lastQuote) document.getElementById('reviewItems').textContent = 'Calculating your current product prices…';
  }
  function escapeHTML(value){
    var node = document.createElement('span');
    node.textContent = String(value || '');
    return node.innerHTML;
  }
  function validStep(step){
    var panel = document.querySelector('.checkout-step[data-step="' + step + '"]');
    var fields = panel.querySelectorAll('input[required]');
    for (var index = 0; index < fields.length; index++) {
      if (!fields[index].checkValidity()) {
        fields[index].reportValidity();
        return false;
      }
    }
    if (step === 1 && document.getElementById('customerPhone').value.trim().length < 6) {
      setMessage('Enter a valid phone number for delivery updates.');
      return false;
    }
    return true;
  }
  function showStep(step){
    currentStep = step;
    steps.forEach(function(panel){ panel.classList.toggle('active', Number(panel.dataset.step) === step); });
    progress.forEach(function(item,index){
      item.classList.toggle('active', index + 1 === step);
      item.classList.toggle('done', index + 1 < step);
    });
    document.getElementById('backBtn').hidden = step === 1;
    var next = document.getElementById('nextBtn');
    next.textContent = step === 4 ? (selectedPayment() === 'cod' ? 'Place order' : 'Continue to secure payment') :
      step === 3 ? 'Review order' : step === 1 ? 'Continue to offers' : step === 2 ? 'Continue to payment' : 'Continue';
    setMessage('');
    if (step === 4) {
      renderReview();
      var placeButton = document.getElementById('nextBtn');
      placeButton.disabled = true;
      requestQuote().then(function(){
        placeButton.disabled = false;
      }).catch(function(error){
        setMessage(error.message);
      });
    }
    window.scrollTo({top:0,behavior:'smooth'});
  }
  function applyCode(kind){
    var input = document.getElementById(kind === 'promo' ? 'promoCode' : 'giftCardCode');
    var status = document.getElementById(kind === 'promo' ? 'promoStatus' : 'giftStatus');
    var code = input.value.trim();
    if (!code) {
      status.textContent = 'Enter a code first.';
      return;
    }
    var previous = kind === 'promo' ? appliedPromo : appliedGiftCard;
    if (kind === 'promo') appliedPromo = code; else appliedGiftCard = code;
    status.textContent = 'Checking code…';
    requestQuote().then(function(){
      status.textContent = kind === 'promo' ? 'Promo code applied.' : 'Gift card applied.';
    }).catch(function(error){
      if (kind === 'promo') appliedPromo = previous; else appliedGiftCard = previous;
      status.textContent = '';
      setMessage(error.message);
    });
  }
  document.getElementById('applyPromo').addEventListener('click', function(){ applyCode('promo'); });
  document.getElementById('applyGiftCard').addEventListener('click', function(){ applyCode('gift'); });
  document.querySelectorAll('input[name="paymentMethod"]').forEach(function(input){
    input.addEventListener('change', function(){
      requestQuote().catch(function(error){ setMessage(error.message); });
      if (currentStep === 4) document.getElementById('nextBtn').textContent = selectedPayment() === 'cod' ? 'Place order' : 'Continue to secure payment';
    });
  });
  document.getElementById('backBtn').addEventListener('click', function(){ showStep(Math.max(1, currentStep - 1)); });
  document.getElementById('nextBtn').addEventListener('click', function(){
    if (!validStep(currentStep)) return;
    if (currentStep < 4) {
      if (currentStep === 3) {
        requestQuote().then(function(){ showStep(4); }).catch(function(error){ setMessage(error.message); });
      } else {
        showStep(currentStep + 1);
      }
      return;
    }
    var button = this;
    button.disabled = true;
    button.textContent = 'Submitting order…';
    setMessage('');
    fetch('../BackEnd-Auth/checkout-action.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify(payload('place'))
    }).then(function(response){
      return response.json().then(function(data){
        if (!response.ok || !data.ok) throw new Error(data.message || 'Could not place your order.');
        if (data.url) window.location.href = data.url;
      });
    }).catch(function(error){
      setMessage(error.message);
      button.disabled = false;
      button.textContent = selectedPayment() === 'cod' ? 'Place order' : 'Continue to secure payment';
    });
  });

  var cart = readCart();
  if (!cart.length) {
    document.getElementById('checkoutLayout').hidden = true;
    document.getElementById('checkoutEmpty').hidden = false;
    return;
  }
  requestQuote().catch(function(error){ setMessage(error.message); });
})();
</script>
</body>
</html>
