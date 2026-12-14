<?php
session_start();
if (empty($_SESSION['user_id'])) {
  header('Location: ../index.php');
  exit;
}
$user = [
  'id' => (int) $_SESSION['user_id'],
  'name' => $_SESSION['user_name'] ?? 'Customer',
  'email' => $_SESSION['user_email'] ?? '',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Openbox — Your Cart</title>
<link rel="icon" type="image/png" href="../images/favicon.png">
<link rel="stylesheet" href="styles.css">
<style>
  .cart-page{
    padding:64px 0 100px;
    min-height:calc(100vh - 68px);
  }

  .cart-header{
    display:flex;
    align-items:flex-end;
    justify-content:space-between;
    gap:24px;
    margin-bottom:36px;
    flex-wrap:wrap;
  }
  .cart-header .label{
    font-family:'Inter', sans-serif;
    font-size:11px;
    letter-spacing:0.12em;
    text-transform:uppercase;
    color:var(--accent);
    margin-bottom:10px;
    display:block;
    font-weight:500;
  }
  .cart-header h1{
    font-family:'Poppins', sans-serif;
    font-weight:700;
    font-size:clamp(28px, 4vw, 40px);
    color:var(--paper);
    line-height:1.1;
    letter-spacing:-0.02em;
  }
  .cart-header p{
    margin:10px 0 0;
    color:var(--line);
    font-size:14px;
  }
  .cart-back{
    display:inline-flex;
    align-items:center;
    gap:8px;
    color:var(--accent);
    text-decoration:none;
    font-weight:600;
    font-size:13px;
    font-family:'Inter', sans-serif;
    min-height:44px;
    padding:10px 16px;
    border:1px solid var(--line-dim);
    border-radius:100px;
    background:var(--surface);
    transition:.15s;
    box-shadow:var(--shadow);
  }
  .cart-back:hover{
    border-color:var(--accent);
    background:var(--accent-soft);
  }

  .cart-layout{
    display:grid;
    grid-template-columns:minmax(0, 1fr) 340px;
    gap:24px;
    align-items:start;
  }

  .cart-items{
    display:flex;
    flex-direction:column;
    gap:14px;
  }

  .cart-item{
    display:grid;
    grid-template-columns:88px 1fr auto;
    gap:20px;
    align-items:center;
    padding:20px 22px;
    background:var(--surface);
    border:1px solid var(--line-dim);
    border-radius:var(--radius);
    box-shadow:var(--shadow);
    transition:box-shadow .2s, border-color .2s, transform .2s;
  }
  .cart-item:hover{
    border-color:var(--line);
    box-shadow:var(--shadow-lg);
  }

  .cart-item-image{
    width:88px;
    height:88px;
    object-fit:contain;
    padding:10px;
    background:var(--blueprint);
    border:1px solid var(--line-dim);
    border-radius:var(--radius-sm);
  }

  .cart-item-info{min-width:0;}
  .cart-item .item-id{
    font-family:'Inter', sans-serif;
    font-size:10.5px;
    letter-spacing:0.1em;
    color:var(--line);
    display:block;
    margin-bottom:6px;
    font-weight:500;
  }
  .cart-item h2{
    font-family:'Poppins', sans-serif;
    font-size:17px;
    margin:0 0 4px;
    color:var(--paper);
    font-weight:600;
  }
  .cart-item .unit-price{
    margin:0;
    color:var(--line);
    font-size:13px;
  }

  .cart-item-actions{
    display:flex;
    flex-direction:column;
    align-items:flex-end;
    gap:12px;
  }

  .cart-item-price{
    font-family:'Inter', sans-serif;
    font-weight:700;
    color:var(--paper);
    font-size:18px;
    white-space:nowrap;
  }

  .cart-quantity{
    display:inline-flex;
    align-items:center;
    border:1px solid var(--line-dim);
    border-radius:100px;
    overflow:hidden;
    background:var(--blueprint);
  }
  .cart-quantity button{
    border:none;
    background:transparent;
    color:var(--paper);
    cursor:pointer;
    width:44px;
    height:44px;
    font-family:'Inter', sans-serif;
    font-size:15px;
    display:flex;
    align-items:center;
    justify-content:center;
    transition:.15s;
  }
  .cart-quantity button:hover{
    background:var(--accent);
    color:#fff;
  }
  .cart-quantity span{
    min-width:36px;
    text-align:center;
    font-family:'Inter', sans-serif;
    font-size:13px;
    font-weight:600;
    color:var(--paper);
    border-left:1px solid var(--line-dim);
    border-right:1px solid var(--line-dim);
    height:44px;
    line-height:44px;
    background:var(--surface);
  }

  .cart-remove{
    border:none;
    background:transparent;
    color:var(--line);
    cursor:pointer;
    font-family:'Inter', sans-serif;
    font-size:12px;
    font-weight:500;
    min-height:44px;
    padding:8px 4px;
    transition:.15s;
    text-decoration:underline;
    text-underline-offset:3px;
    text-decoration-color:transparent;
  }
  .cart-remove:hover{
    color:var(--error);
    text-decoration-color:var(--error);
  }

  /* Summary card */
  .cart-summary{
    background:var(--surface);
    border:1px solid var(--line-dim);
    border-radius:var(--radius);
    padding:28px 24px;
    box-shadow:var(--shadow);
    position:sticky;
    top:88px;
  }
  .cart-summary .tag{
    font-family:'Inter', sans-serif;
    font-size:11px;
    letter-spacing:0.1em;
    color:var(--line);
    text-transform:uppercase;
    font-weight:500;
    display:block;
    margin-bottom:8px;
  }
  .cart-summary h2{
    font-family:'Poppins', sans-serif;
    font-size:20px;
    color:var(--paper);
    margin:0 0 22px;
    font-weight:600;
  }
  .cart-summary-row{
    display:flex;
    justify-content:space-between;
    font-size:14px;
    color:var(--line);
    padding:10px 0;
  }
  .cart-summary-row span:last-child{
    color:var(--paper);
    font-weight:600;
  }
  .cart-summary-row.free span:last-child{
    color:var(--ok);
  }

  .shipping-bar{
    margin:8px 0 4px;
    height:6px;
    background:var(--blueprint-deep);
    border-radius:100px;
    overflow:hidden;
  }
  .shipping-bar > span{
    display:block;
    height:100%;
    background:var(--accent);
    border-radius:100px;
    transition:width .3s ease;
  }
  .shipping-note{
    font-size:12px;
    color:var(--line);
    margin:0 0 8px;
    line-height:1.45;
  }
  .shipping-note strong{color:var(--accent); font-weight:600;}

  .cart-total{
    display:flex;
    justify-content:space-between;
    align-items:baseline;
    border-top:1px solid var(--line-dim);
    margin-top:12px;
    padding-top:18px;
    font-weight:700;
    color:var(--paper);
    font-size:15px;
  }
  .cart-total span:last-child{
    font-family:'Inter', sans-serif;
    font-size:24px;
    letter-spacing:-0.02em;
  }

  .cart-checkout{
    display:flex;
    align-items:center;
    justify-content:center;
    width:100%;
    margin-top:20px;
    background:var(--accent);
    border:1px solid var(--accent);
    min-height:48px;
    color:var(--white);
    font-family:'Inter', sans-serif;
    font-weight:600;
    font-size:14px;
    padding:14px 0;
    border-radius:var(--radius-sm);
    cursor:pointer;
    transition:.15s;
    box-shadow:var(--accent-shadow);
    text-align:center;
    text-decoration:none;
    box-sizing:border-box;
  }
  .cart-checkout:hover{
    background:var(--accent-dim);
    border-color:var(--accent-dim);
    transform:translateY(-1px);
  }
  .cart-checkout:disabled{
    opacity:0.55;
    cursor:default;
    transform:none;
  }
  .continue-link{
    display:block;
    text-align:center;
    margin-top:16px;
    font-size:13px;
    color:var(--line);
    text-decoration:none;
    font-weight:500;
  }
  .continue-link:hover{color:var(--accent);}

  
  .cart-empty{
    position:relative;
    overflow:hidden;
    padding:clamp(48px,8vw,88px) 32px;
    text-align:center;
    background:var(--surface);
    border:1px dashed var(--line-dim);
    border-radius:var(--radius);
    color:var(--line);
    box-shadow:var(--shadow);
  }
  .cart-empty::before,
  .cart-empty::after{
    position:absolute;
    width:56px;
    height:1px;
    background:var(--line-dim);
    content:"";
  }
  .cart-empty::before{
    top:24px;
    left:24px;
  }
  .cart-empty::after{
    right:24px;
    bottom:24px;
  }
  .cart-empty-icon{
    width:64px;
    height:64px;
    margin:0 auto 20px;
    border-radius:var(--radius);
    background:var(--blueprint);
    border:1px solid var(--line-dim);
    box-shadow:var(--shadow-sm);
    display:flex;
    align-items:center;
    justify-content:center;
  }
  .cart-empty-icon svg{
    width:28px;
    height:28px;
    stroke:var(--line);
    fill:none;
    stroke-width:1.5;
  }
  .cart-empty h2{
    font-family:'Poppins', sans-serif;
    font-size:22px;
    color:var(--paper);
    margin:0 0 8px;
  }
  .cart-empty p{
    font-size:14px;
    margin:0 0 28px;
    color:var(--line);
    max-width:32ch;
    margin-left:auto;
    margin-right:auto;
  }
  .cart-empty a.btn-primary{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-height:48px;
  }

  .user-menu-link{
    display:block;
    width:100%;
    text-align:left;
    background:transparent;
    border:none;
    font-family:'Inter', sans-serif;
    font-size:13px;
    font-weight:500;
    color:var(--paper);
    padding:11px 14px;
    border-radius:6px;
    cursor:pointer;
    text-decoration:none;
    transition:.12s;
    box-sizing:border-box;
  }
  .user-menu-link:hover{
    background:var(--blueprint-deep);
    color:var(--accent);
  }
  .user-menu-link span{
    font-family:'Inter', sans-serif;
    font-size:11px;
    background:var(--accent-soft);
    color:var(--accent);
    padding:2px 7px;
    border-radius:100px;
    margin-left:6px;
  }

  .cart-skeleton{
    display:grid;
    grid-template-columns:minmax(0,1fr) 340px;
    gap:24px;
    align-items:start;
  }
  .cart-skeleton-items{
    display:grid;
    gap:14px;
  }
  .cart-skeleton-item,
  .cart-skeleton-summary{
    padding:20px 22px;
    border:1px solid var(--line-dim);
    border-radius:var(--radius);
    background:var(--surface);
    box-shadow:var(--shadow);
  }
  .cart-skeleton-item{
    display:grid;
    grid-template-columns:88px minmax(0,1fr) auto;
    align-items:center;
    gap:20px;
  }
  .cart-skeleton-media{
    width:88px;
    height:88px;
    border-radius:var(--radius-sm);
  }
  .cart-skeleton-copy{
    display:grid;
    gap:10px;
  }
  .cart-skeleton-actions{
    display:grid;
    justify-items:end;
    gap:12px;
  }
  .cart-skeleton-summary{
    display:grid;
    gap:14px;
    padding:28px 24px;
  }
  .skeleton-block{
    display:block;
    border-radius:var(--radius-sm);
    background:linear-gradient(100deg,var(--blueprint-deep) 25%,var(--surface) 45%,var(--blueprint-deep) 65%);
    background-size:220% 100%;
  }
  .skeleton-short{width:38%;height:12px;}
  .skeleton-title{width:72%;height:20px;}
  .skeleton-text{width:54%;height:14px;}
  .skeleton-price{width:88px;height:20px;}
  .skeleton-control{width:132px;height:44px;border-radius:var(--radius-pill);}
  .skeleton-heading{width:54%;height:14px;}
  .skeleton-summary-title{width:76%;height:24px;}
  .skeleton-row{width:100%;height:16px;}
  .skeleton-button{width:100%;height:48px;}
  @media (prefers-reduced-motion:no-preference){
    .skeleton-block{
      animation:skeleton-shimmer 1.8s ease-in-out infinite;
    }
  }
  .navlinks a{
    display:inline-flex; align-items:center; gap:8px;
  }
  .navlinks a svg{
    width:15px; height:15px; stroke:currentColor; fill:none; stroke-width:1.6;
    flex-shrink:0;
  }

  @media (max-width:900px){
    .cart-layout{grid-template-columns:1fr;}
    .cart-summary{position:static;}
    .cart-skeleton{grid-template-columns:1fr;}
    .cart-skeleton-summary{display:none;}
  }
  @media (max-width:560px){
    .cart-page{padding:40px 0 72px;}
    .cart-header{align-items:flex-start;gap:16px;margin-bottom:24px;}
    .cart-header .label{margin-bottom:6px;}
    .cart-back{width:100%;justify-content:center;}
    .cart-item{
      grid-template-columns:72px 1fr;
      gap:14px;
      padding:16px;
    }
    .cart-item-image{width:72px; height:72px;}
    .cart-item h2{font-size:16px;overflow-wrap:anywhere;}
    .cart-item-price{font-size:16px;}
    .cart-item-actions{
      grid-column:1 / -1;
      flex-direction:row;
      justify-content:space-between;
      align-items:center;
      gap:8px;
      padding-top:8px;
      border-top:1px solid var(--line-dim);
    }
    .cart-summary{padding:24px 20px;}
    .cart-empty{padding:52px 20px;}
    .cart-empty::before{top:16px;left:16px;}
    .cart-empty::after{right:16px;bottom:16px;}
    .cart-skeleton-item{
      grid-template-columns:64px minmax(0,1fr);
      gap:12px;
      padding:16px;
    }
    .cart-skeleton-media{width:64px;height:64px;}
    .cart-skeleton-actions{
      grid-column:1 / -1;
      grid-template-columns:1fr auto;
      align-items:center;
      justify-items:start;
      gap:10px;
      padding-top:10px;
      border-top:1px solid var(--line-dim);
    }
    .skeleton-control{width:112px;}
    .skeleton-price{justify-self:end;}
  }

  @media (max-width:767px){
    nav.top .auth-trigger{
      max-width:110px;
      min-width:44px;
      overflow:hidden;
      text-overflow:ellipsis;
      white-space:nowrap;
    }
    nav.top .auth-trigger svg{display:none;}
  }
  @media (prefers-reduced-motion:reduce){
    .skeleton-block{animation:none !important;}
    .shipping-bar > span{transition:none;}
  }
</style>
</head>
<body>
<nav class="top">
  <div class="wrap">
    <?php $storeNavBase = '../'; $storeNavActive = ''; require __DIR__ . '/store-nav-links.php'; ?>
    <div class="auth">
      <button class="auth-trigger logged-in" id="cartAccount" type="button" aria-haspopup="menu" aria-expanded="false">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
        <?php echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'); ?>
      </button>
      <div class="user-menu" id="cartUserMenu" role="menu">
        <a href="cart.php" class="user-menu-link" role="menuitem">View cart <span id="cartCount" hidden>0</span></a>
        <a href="account.php" class="user-menu-link" role="menuitem">My Account</a>
        <a href="orders.php" class="user-menu-link" role="menuitem">Order history</a>
        <a href="password.php" class="user-menu-link" role="menuitem">Password</a>
        <button type="button" id="cartLogout" role="menuitem">Log out</button>
      </div>
    </div>
  </div>
</nav>

<main class="cart-page">
  <div class="wrap">
    <header class="cart-header">
      <div>
        <span class="label">Order overview</span>
        <h1>Your cart</h1>
        <p id="cartGreeting"></p>
      </div>
      <a class="cart-back" href="../index.php#catalog">← Back to catalog</a>
    </header>
    <div id="cartContent" aria-busy="true">
      <div class="cart-skeleton" aria-hidden="true">
        <div class="cart-skeleton-items">
          <div class="cart-skeleton-item">
            <span class="skeleton-block cart-skeleton-media"></span>
            <span class="cart-skeleton-copy"><span class="skeleton-block skeleton-short"></span><span class="skeleton-block skeleton-title"></span><span class="skeleton-block skeleton-text"></span></span>
            <span class="cart-skeleton-actions"><span class="skeleton-block skeleton-price"></span><span class="skeleton-block skeleton-control"></span></span>
          </div>
          <div class="cart-skeleton-item">
            <span class="skeleton-block cart-skeleton-media"></span>
            <span class="cart-skeleton-copy"><span class="skeleton-block skeleton-short"></span><span class="skeleton-block skeleton-title"></span><span class="skeleton-block skeleton-text"></span></span>
            <span class="cart-skeleton-actions"><span class="skeleton-block skeleton-price"></span><span class="skeleton-block skeleton-control"></span></span>
          </div>
        </div>
        <aside class="cart-skeleton-summary">
          <span class="skeleton-block skeleton-heading"></span>
          <span class="skeleton-block skeleton-summary-title"></span>
          <span class="skeleton-block skeleton-row"></span>
          <span class="skeleton-block skeleton-row"></span>
          <span class="skeleton-block skeleton-row"></span>
          <span class="skeleton-block skeleton-button"></span>
        </aside>
      </div>
    </div>
  </div>
</main>

<div class="shop-footer-divider" aria-hidden="true"></div>

<footer>
  <div class="wrap footer-grid">
    <div class="logo"><img class="mark" src="../images/logo.png" alt="" width="260" height="285" loading="lazy"> OPENBOX</div>
    <div class="footer-cols">
      <div class="footer-col">
        <h4>Shop</h4>
        <a href="../index.php#catalog">Catalog</a>
        <a href="../index.php#process">How it works</a>
        <a href="../index.php#contact">Support</a>
      </div>
      <div class="footer-col">
        <h4>Company</h4>
        <a href="../index.php">About</a>
        <a href="../index.php">Teardown Notes</a>
        <a href="../index.php#contact">Contact</a>
        <a href="../index.php#admin-login">Admin Portal</a>
      </div>
      <div class="footer-col">
        <h4>Support</h4>
        <a href="../index.php">Warranty</a>
        <a href="../index.php">Repair Guides</a>
        <a href="../index.php">FAQ</a>
      </div>
    </div>
  </div>
  <div class="wrap footer-bottom">
    <span>&copy; 2026 Openbox Goods Co.</span>
    <span>Every spec sheet, published. No exceptions.</span>
  </div>
</footer>

<script>
(function(){
  var user = <?php echo json_encode($user, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
  var key = 'openbox-cart-' + (user.email || '').toLowerCase();
  var content = document.getElementById('cartContent');
  var account = document.getElementById('cartAccount');
  var userMenu = document.getElementById('cartUserMenu');
  var cartCount = document.getElementById('cartCount');
  document.getElementById('cartGreeting').textContent = 'Welcome back, ' + user.name;

  var imageFallbacks = {
    'Aura Buds Pro': '../images/aura-buds-pro.webp',
    'Lumen 14 OLED': '../images/lumen-14-oled.png',
    'Orbit Ring Gen 3': '../images/orbit-ring-gen3.webp'
  };

  
  function resolveImage(item){
    var src = (item && item.image) ? String(item.image) : '';
    if (!src && item && item.name && imageFallbacks[item.name]) {
      return imageFallbacks[item.name];
    }
    if (!src) return imageFallbacks[item && item.name] || '';
   
    if (src.indexOf('../images/') === 0) return src;
    
    if (src.indexOf('images/') === 0) return '../' + src;
    
    if (src.indexOf('http') === 0 || src.indexOf('/') === 0) return src;
    
    if (src.indexOf('/') === -1) return '../images/' + src;
    return src;
  }

  function readCart(){
    try { return JSON.parse(localStorage.getItem(key) || '[]'); }
    catch (e) { return []; }
  }
  function saveCart(cart){ localStorage.setItem(key, JSON.stringify(cart)); }
  function money(value){ return '$' + Number(value).toFixed(2); }
  function pad(n){ return String(n + 1).padStart(2, '0'); }
  function escapeHTML(value){
    var div = document.createElement('div');
    div.textContent = value;
    return div.innerHTML;
  }
  function updateCount(cart){
    var n = cart.reduce(function(t, item){ return t + (item.quantity || 1); }, 0);
    cartCount.textContent = n;
    cartCount.hidden = n === 0;
  }

  function render(){
    var cart = readCart();
    updateCount(cart);
    content.setAttribute('aria-busy', 'false');

    if (!cart.length) {
      content.innerHTML =
        '<div class="cart-empty">' +
          '<div class="cart-empty-icon"><svg viewBox="0 0 24 24"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg></div>' +
          '<h2>Nothing in your cart yet</h2>' +
          '<p>Whenever you\'re ready, grab a few items from the catalog.</p>' +
          '<a class="btn-primary" href="../index.php#catalog">Explore Catalog</a>' +
        '</div>';
      return;
    }

    var subtotal = cart.reduce(function(sum, item){
      return sum + Number(item.price) * (item.quantity || 1);
    }, 0);
    var shipping = subtotal >= 50 ? 0 : 6;
    var total = subtotal + shipping;
    var progress = Math.min(100, Math.round((subtotal / 50) * 100));

    var itemsHTML = cart.map(function(item, index){
      var qty = item.quantity || 1;
      var image = resolveImage(item);
      return (
        '<article class="cart-item">' +
          '<img class="cart-item-image" src="' + image + '" alt="' + escapeHTML(item.name) + '">' +
          '<div class="cart-item-info">' +
            '<span class="item-id">UNIT / ' + pad(index) + '</span>' +
            '<h2>' + escapeHTML(item.name) + '</h2>' +
            '<p class="unit-price">' + money(item.price) + ' each</p>' +
          '</div>' +
          '<div class="cart-item-actions">' +
            '<div class="cart-item-price">' + money(Number(item.price) * qty) + '</div>' +
            '<div class="cart-quantity">' +
              '<button type="button" data-action="minus" data-index="' + index + '" aria-label="Decrease quantity">−</button>' +
              '<span>' + qty + '</span>' +
              '<button type="button" data-action="plus" data-index="' + index + '" aria-label="Increase quantity">+</button>' +
            '</div>' +
            '<button class="cart-remove" type="button" data-action="remove" data-index="' + index + '">Remove</button>' +
          '</div>' +
        '</article>'
      );
    }).join('');

    var shippingRow = shipping === 0
      ? '<div class="cart-summary-row free"><span>Shipping</span><span>Free</span></div>'
      : '<div class="cart-summary-row"><span>Shipping</span><span>' + money(shipping) + '</span></div>';

    var shippingMsg = shipping === 0
      ? '<p class="shipping-note"><strong>You unlocked free shipping.</strong></p>'
      : '<p class="shipping-note">Add <strong>' + money(50 - subtotal) + '</strong> more for free shipping.</p>';

    content.innerHTML =
      '<div class="cart-layout">' +
        '<section class="cart-items" aria-label="Cart items">' + itemsHTML + '</section>' +
        '<aside class="cart-summary">' +
          '<span class="tag">Summary</span>' +
          '<h2>Order summary</h2>' +
          '<div class="cart-summary-row"><span>Subtotal</span><span>' + money(subtotal) + '</span></div>' +
          '<div class="cart-summary-row"><span>Items</span><span>' + cart.reduce(function(s,i){return s+(i.quantity||1);},0) + '</span></div>' +
          shippingRow +
          shippingMsg +
          '<div class="shipping-bar"><span style="width:' + progress + '%"></span></div>' +
          '<div class="cart-total"><span>Total</span><span>' + money(total) + '</span></div>' +
          '<a class="cart-checkout" id="checkoutBtn" href="checkout.php">Checkout</a>' +
          '<a class="continue-link" href="../index.php#catalog">Continue shopping</a>' +
        '</aside>' +
      '</div>';
  }

  content.addEventListener('click', function(event){
    var button = event.target.closest('[data-action]');
    if (!button) return;
    var cart = readCart();
    var index = Number(button.dataset.index);
    if (isNaN(index) || !cart[index]) return;

    if (button.dataset.action === 'remove') {
      cart.splice(index, 1);
    } else if (button.dataset.action === 'plus') {
      cart[index].quantity = (cart[index].quantity || 1) + 1;
    } else if (button.dataset.action === 'minus') {
      cart[index].quantity = (cart[index].quantity || 1) - 1;
      if (cart[index].quantity <= 0) cart.splice(index, 1);
    }
    saveCart(cart);
    render();
  });

  account.addEventListener('click', function(event){
    event.stopPropagation();
    userMenu.classList.toggle('open');
    account.setAttribute('aria-expanded', userMenu.classList.contains('open') ? 'true' : 'false');
  });
  document.addEventListener('click', function(){
    userMenu.classList.remove('open');
    account.setAttribute('aria-expanded', 'false');
  });
  document.getElementById('cartLogout').addEventListener('click', function(){
    fetch('../BackEnd-Auth/logout.php', { method: 'POST' })
      .finally(function(){ window.location.href = '../index.php'; });
  });

  window.requestAnimationFrame(function(){
    window.requestAnimationFrame(render);
  });
})();
</script>
</body>
</html>
