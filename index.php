<?php
require_once __DIR__ . '/Seller/product_data.php';
require_once __DIR__ . '/BackEnd-Auth/google-config.php';
require_once __DIR__ . '/BackEnd-Auth/site-content.php';
$products = getProducts($db);
$siteContent = getSiteContent($db);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Openbox — Gadgets, Documented</title>
<link rel="icon" type="image/png" href="images/favicon.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Manrope:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="FrontEnd/styles.css">
<script src="https://accounts.google.com/gsi/client" async defer></script>
</head>
<body>

<nav class="top">
  <div class="wrap">
    <?php $storeNavBase = ''; $storeNavActive = 'home'; require __DIR__ . '/FrontEnd/store-nav-links.php'; ?>
    <button class="mobile-menu-toggle" id="mobileMenuToggle" type="button" aria-label="Open navigation menu" aria-controls="primaryNavLinks" aria-expanded="false">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
    <div class="auth">
      <div class="nav-search" id="navSearch"><button type="button" id="searchToggle" aria-label="Open product search" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 5 5"/></svg></button></div>
      <a href="FrontEnd/cart.php" class="nav-cart" aria-label="View cart" title="View cart"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg><span id="cartCount">0</span></a>
      <button class="auth-trigger" id="authTrigger" type="button" aria-haspopup="dialog" aria-expanded="false">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>
        Sign In
      </button>
      <div class="user-menu" id="userMenu" role="menu">
        <a href="FrontEnd/account.php" class="user-menu-link" role="menuitem">My Account</a>
        <a href="FrontEnd/orders.php" class="user-menu-link" role="menuitem">Order history</a>
        <a href="FrontEnd/password.php" class="user-menu-link" role="menuitem">Passwords</a>
        <button type="button" id="logoutBtn" role="menuitem">Log out</button>
      </div>
    </div>
  </div>
</nav>

<div class="search-overlay" id="searchOverlay" aria-hidden="true">
  <div class="search-box" role="dialog" aria-modal="true" aria-label="Search products">
    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 5 5"/></svg>
    <input id="catalogSearch" type="search" placeholder="Search model, chip, or spec (e.g. OLED, Titanium, 120Hz)" autocomplete="off">
    <button type="button" id="searchClose" aria-label="Close search">&times;</button>
    <span class="search-hint">Type to filter specs <span aria-hidden="true">·</span> Esc to close</span>
    <div class="search-suggestions" id="searchSuggestions" role="listbox" aria-label="Product suggestions" hidden></div>
  </div>
</div>

<div class="auth-overlay" id="authOverlay" aria-hidden="true">
  <div class="auth-panel" id="authPanel" role="dialog" aria-modal="true" aria-label="Sign in">
    <div class="auth-header">
      <span class="tag">Account</span>
      <button class="auth-close" id="authClose" type="button" aria-label="Close">
        <svg viewBox="0 0 24 24"><line x1="5" y1="5" x2="19" y2="19"/><line x1="19" y1="5" x2="5" y2="19"/></svg>
      </button>
    </div>
    <div class="auth-tabs">
      <button type="button" class="auth-tab active" data-mode="signin">Sign In</button>
      <button type="button" class="auth-tab" data-mode="signup">Create Account</button>
    </div>
    <form id="authForm">
      <div class="auth-name-fields" id="nameField" style="display:none;">
        <div class="auth-field">
          <label for="authFirstName">First name</label>
          <input type="text" id="authFirstName" placeholder="Jane" autocomplete="given-name">
        </div>
        <div class="auth-field">
          <label for="authLastName">Last name</label>
          <input type="text" id="authLastName" placeholder="Appleseed" autocomplete="family-name">
        </div>
      </div>
      <div class="auth-field">
        <label for="authEmail">Username (email)</label>
        <input type="email" id="authEmail" placeholder="you@email.com" required>
      </div>
      <div class="auth-field">
        <label for="authPass">Password</label>
        <div class="password-control">
          <input type="password" id="authPass" placeholder="••••••••" required>
          <button type="button" id="togglePassword" class="password-toggle" aria-label="Show password" aria-pressed="false">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
          </button>
        </div>
      </div>
      <button type="submit" class="auth-submit" id="authSubmit">Sign In</button>
      <div class="auth-msg" id="authMsg" role="status"></div>
      <div class="google-signup" id="googleSignup" style="display:none;">
        <div id="googleSignUpBtn" style="width:100%;">
          <button type="button" class="google-confirm-trigger">Sign up with Google</button>
        </div>
      </div>
      <button type="button" class="auth-resend" id="resendVerification" style="display:none;">Resend verification email</button>
    </form>
    <div class="auth-alt" id="authAlt">New here? <a href="#" id="authSwitch">Create an account</a></div>
  </div>
</div>

<div class="auth-overlay seller-auth-overlay" id="sellerAuthOverlay" aria-hidden="true">
  <div class="auth-panel" id="sellerAuthPanel" role="dialog" aria-modal="true" aria-labelledby="sellerAuthTitle">
    <div class="auth-header">
      <span class="tag">Admin Portal</span>
      <button class="auth-close" id="sellerAuthClose" type="button" aria-label="Close admin sign in">
        <svg viewBox="0 0 24 24"><line x1="5" y1="5" x2="19" y2="19"/><line x1="19" y1="5" x2="5" y2="19"/></svg>
      </button>
    </div>
    <h2 class="seller-auth-title" id="sellerAuthTitle">Sign in to manage the website.</h2>
    <p class="seller-auth-intro">Manage the store catalog, orders, and customer accounts.</p>
    <form id="sellerAuthForm">
      <div class="auth-field">
        <label for="sellerAuthEmail">Email address</label>
        <input type="email" id="sellerAuthEmail" placeholder="you@email.com" autocomplete="username" required>
      </div>
      <div class="auth-field">
        <label for="sellerAuthPass">Password</label>
        <div class="password-control">
          <input type="password" id="sellerAuthPass" placeholder="••••••••" autocomplete="current-password" required>
          <button type="button" id="sellerAuthTogglePassword" class="password-toggle" aria-label="Show password" aria-pressed="false">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
          </button>
        </div>
      </div>
      <button type="submit" class="auth-submit" id="sellerAuthSubmit">Sign In</button>
      <div class="auth-msg" id="sellerAuthMsg" role="status"></div>
    </form>
    <div class="auth-alt seller-auth-footer">
      <a href="#contact" id="sellerAuthSupport">Need help?</a>
    </div>
  </div>
</div>

<div class="auth-loading" id="authLoading" aria-live="polite" aria-hidden="true">
  <div class="auth-loading-panel" role="status">
    <span class="auth-spinner" aria-hidden="true"></span>
    <span id="authLoadingText">Signing you in…</span>
  </div>
</div>

<div class="cart-loading" id="cartLoading" aria-live="polite" aria-hidden="true">
  <div class="cart-loading-panel" role="status"><span class="auth-spinner" aria-hidden="true"></span><span>Adding product to cart…</span></div>
</div>
<div class="cart-notification" id="cartNotification" role="status" aria-live="polite"></div>

<header class="hero">
  <div class="hero-bg" aria-hidden="true">
    <div class="slide"><img src="images/aura-buds-pro.webp" alt="" class="hero-product hero-product-buds"></div>
    <div class="slide"><img src="images/lumen-14-oled.png" alt="" class="hero-product hero-product-monitor"></div>
    <div class="slide"><img src="images/orbit-ring-gen3.webp" alt="" class="hero-product hero-product-ring"></div>
  </div>
  <div class="wrap hero-grid">
    <div>
      <span class="eyebrow"><?php echo siteContentHtml($siteContent, 'home_eyebrow'); ?></span>
      <h1><?php echo siteContentHtml($siteContent, 'home_heading'); ?><br><em><?php echo siteContentHtml($siteContent, 'home_heading_emphasis'); ?></em></h1>
      <p class="sub"><?php echo siteContentHtml($siteContent, 'home_intro'); ?></p>
      <div class="hero-ctas">
        <a class="btn-primary" id="heroShopBtn" href="FrontEnd/shop.php">Create account to shop</a>
        <a class="btn-ghost" href="#process">How shipping works →</a>
      </div>
    </div>

    <div class="schematic">
      <span class="tag">Smartphone</span>
      <svg viewBox="0 0 460 360" xmlns="http://www.w3.org/2000/svg">
        <image href="images/hero-phone.png" x="155" y="10" width="150" height="314"/>
        <line x1="234" y1="37" x2="310" y2="34" class="callout-line"/><circle cx="234" cy="37" r="2.5" class="accent-dot"/>
        <text x="315" y="30" class="callout-label">FRONT CAM</text><text x="315" y="45" class="callout-value">24MP, dynamic island</text>
        <line x1="282" y1="145" x2="320" y2="145" class="callout-line"/><circle cx="282" cy="145" r="2.5" class="accent-dot"/>
        <text x="325" y="140" class="callout-label">DISPLAY</text><text x="325" y="155" class="callout-value">6.9" OLED, 120Hz</text>
        <line x1="165" y1="175" x2="55" y2="200" class="callout-line"/><circle cx="165" cy="175" r="2.5" class="accent-dot"/>
        <text x="8" y="195" class="callout-label">BATTERY</text><text x="8" y="210" class="callout-value">5000mAh · 24hr use</text>
        <line x1="230" y1="275" x2="100" y2="300" class="callout-line"/><circle cx="230" cy="275" r="2.5" class="accent-dot"/>
        <text x="12" y="295" class="callout-label">BODY</text><text x="12" y="310" class="callout-value">Aluminum-Glass, IP68</text>
        <line x1="165" y1="320" x2="295" y2="320" class="callout-line"/><line x1="165" y1="314" x2="165" y2="326" class="callout-line"/><line x1="295" y1="314" x2="295" y2="326" class="callout-line"/>
        <text x="205" y="342" class="callout-label">71 × 148mm</text>
      </svg>
    </div>
  </div>
</header>

<section class="section" id="catalog">
  <div class="wrap">
    <div class="section-head">
      <div>
        <span class="label"><?php echo siteContentHtml($siteContent, 'catalog_label'); ?></span>
        <h2><?php echo siteContentHtml($siteContent, 'catalog_heading'); ?></h2>
      </div>
    </div>

    <div class="spec-grid">
      <?php
      $featuredNames = ['Aura Buds Pro', 'Lumen 14 OLED', 'Orbit Ring Gen 3'];
      foreach ($featuredNames as $featuredName):
        foreach ($products as $product):
          if ($product['name'] !== $featuredName) continue;
      ?>
        <div class="spec-card homepage-product-card" data-shop-search="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>">
          <a class="homepage-product-link" href="FrontEnd/shop.php?search=<?php echo urlencode($product['name']); ?>" aria-label="View <?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="spec-visual">
              <img src="images/<?php echo htmlspecialchars(ltrim($product['image'], '/'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" class="product-photo" width="480" height="360" loading="lazy">
            </div>
            <h3><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <div class="spec-price"><span class="price">$<?php echo number_format((float) $product['price'], 2); ?></span></div>
          </a>
          <div class="product-card-actions" aria-label="Product actions">
            <button type="button" class="buy-btn product-card-buy" data-product="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" data-price="<?php echo htmlspecialchars((string) $product['price'], ENT_QUOTES, 'UTF-8'); ?>" data-image="images/<?php echo htmlspecialchars(ltrim($product['image'], '/'), ENT_QUOTES, 'UTF-8'); ?>" data-buy-now="true"<?php echo (int) $product['stock'] < 1 ? ' disabled' : ''; ?>>Buy</button>
            <button type="button" class="buy-btn product-card-cart" data-product="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" data-price="<?php echo htmlspecialchars((string) $product['price'], ENT_QUOTES, 'UTF-8'); ?>" data-image="images/<?php echo htmlspecialchars(ltrim($product['image'], '/'), ENT_QUOTES, 'UTF-8'); ?>"<?php echo (int) $product['stock'] < 1 ? ' disabled' : ''; ?>>Add to cart</button>
          </div>
        </div>
      <?php
          break;
        endforeach;
      endforeach;
      ?>
    </div>
  </div>
</section>

<div class="wrap trust-strip-wrap">
  <div class="trust">
    <div class="trust-item"><div class="num">03</div><div class="lbl">Units in QC</div></div>
    <div class="trust-item"><div class="num">14</div><div class="lbl">Day Field Test</div></div>
    <div class="trust-item"><div class="num">100%</div><div class="lbl">Specs Published</div></div>
    <div class="trust-item"><div class="num">2yr</div><div class="lbl">Repair Warranty</div></div>
  </div>
</div>

<section class="section" id="process">
  <div class="wrap">
    <div class="section-head">
      <div>
        <span class="label"><?php echo siteContentHtml($siteContent, 'process_label'); ?></span>
        <h2>What happens after you order.</h2>
      </div>
    </div>

    <div class="flow">
      <div class="flow-step">
        <span class="n">01</span>
        <svg class="flow-icon" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="m8 12 2.5 2.5L16 9"/></svg>
        <h3><?php echo siteContentHtml($siteContent, 'process_1_title'); ?></h3>
        <p><?php echo siteContentHtml($siteContent, 'process_1_body'); ?></p>
        <span class="flow-arrow">→</span>
      </div>
      <div class="flow-step">
        <span class="n">02</span>
        <svg class="flow-icon" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h4l1.5-2h5L16 7h4v12H4V7Z"/><circle cx="12" cy="13" r="3.5"/></svg>
        <h3><?php echo siteContentHtml($siteContent, 'process_2_title'); ?></h3>
        <p><?php echo siteContentHtml($siteContent, 'process_2_body'); ?></p>
        <span class="flow-arrow">→</span>
      </div>
      <div class="flow-step">
        <span class="n">03</span>
        <svg class="flow-icon" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 8 8-4 8 4-8 4-8-4Z"/><path d="m4 8 8 4 8-4v8l-8 4-8-4V8Z"/><path d="M12 12v8"/></svg>
        <h3><?php echo siteContentHtml($siteContent, 'process_3_title'); ?></h3>
        <p><?php echo siteContentHtml($siteContent, 'process_3_body'); ?></p>
        <span class="flow-arrow">→</span>
      </div>
      <div class="flow-step">
        <span class="n">04</span>
        <svg class="flow-icon" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h11v10H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg>
        <h3><?php echo siteContentHtml($siteContent, 'process_4_title'); ?></h3>
        <p><?php echo siteContentHtml($siteContent, 'process_4_body'); ?></p>
      </div>
    </div>
  </div>
</section>

<div class="cta-band" id="contact">
  <div class="wrap">
    <h2><?php echo siteContentHtml($siteContent, 'contact_heading'); ?></h2>
    <p><?php echo siteContentHtml($siteContent, 'contact_body'); ?></p>
    <div class="hero-ctas cta-actions">
      <a class="btn-primary" href="FrontEnd/shop.php">Back to shop</a>
      <a class="btn-ghost" href="mailto:hello@openbox.goods">Email support</a>
    </div>
  </div>
</div>

<footer>
  <div class="wrap footer-grid">
    <div class="logo"><img class="mark" src="images/logo.png" alt="" width="260" height="285" loading="lazy"> OPENBOX</div>
    <div class="footer-cols">
      <div class="footer-col">
        <h4>Shop</h4>
        <a href="FrontEnd/shop.php">Catalog</a>
        <a href="#process">Shipping</a>
        <a href="#contact">Support</a>
      </div>
      <div class="footer-col">
        <h4>Company</h4>
        <a href="#">About</a>
        <a href="#">Teardown Notes</a>
        <a href="#contact">Contact</a>
        <a href="#admin-login" class="seller-portal-link">Admin Portal</a>
      </div>
      <div class="footer-col">
        <h4>Support</h4>
        <a href="#">Warranty</a>
        <a href="#">Repair Guides</a>
        <a href="#">FAQ</a>
      </div>
    </div>
  </div>
  <div class="wrap footer-bottom">
    <span>© 2026 Openbox Goods Co.</span>
    <span>Every spec sheet, published. No exceptions.</span>
  </div>
</footer>

<script>
  function setMessageState(element, state){
    element.classList.remove('is-error', 'is-success');
    if (state) element.classList.add('is-' + state);
  }

  function handleGoogleSignUp(response){
    var message = document.getElementById('authMsg');
    var loading = document.getElementById('authLoading');
    var loadingText = document.getElementById('authLoadingText');
    var mode = window.googleAuthMode || 'signin';
    loadingText.textContent = mode === 'signin' ? 'Signing you in…' : 'Creating your account…';
    loading.classList.add('open');
    fetch('BackEnd-Auth/google-auth.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ credential: response.credential, mode: mode })
    })
      .then(function(res){ return res.json().then(function(data){ return { status: res.status, data: data }; }); })
      .then(function(result){
        if (result.data.success) {
          window.location.reload();
          return;
        }
        message.textContent = result.data.message || 'Google authentication could not be completed.';
        message.style.color = '#a33';
      })
      .catch(function(){
        message.textContent = 'Network error. Please try again.';
        message.style.color = '#a33';
      })
      .finally(function(){ loading.classList.remove('open'); });
  }

  function renderGoogleSignUpButton(){
    if (!window.google || !google.accounts || !google.accounts.id) {
      window.setTimeout(renderGoogleSignUpButton, 150);
      return;
    }
    var button = document.getElementById('googleSignUpBtn');
    if (!button || button.dataset.rendered === 'true') return;
    google.accounts.id.initialize({
      client_id: <?php echo json_encode(googleClientId()); ?>,
      context: 'signup',
      callback: handleGoogleSignUp,
      auto_select: false,
      cancel_on_tap_outside: true
    });
    google.accounts.id.renderButton(button, {
      type: 'standard',
      shape: 'rectangular',
      theme: 'outline',
      text: 'signup_with',
      size: 'large',
      logo_alignment: 'left',
      width: 280
    });
    button.dataset.rendered = 'true';
  }

  function confirmGoogleSignUp(){
    if (window.googleAuthMode !== 'signup') {
      renderGoogleSignUpButton();
      return;
    }
    if (window.confirm('Continue creating an account with Google?')) {
      var container = document.getElementById('googleSignUpBtn');
      container.innerHTML = '';
      delete container.dataset.rendered;
      renderGoogleSignUpButton();
    }
  }

  (function(){
    var trigger = document.getElementById('authTrigger');
    var overlay = document.getElementById('authOverlay');
    var panel = document.getElementById('authPanel');
    var closeBtn = document.getElementById('authClose');
    var tabs = document.querySelectorAll('.auth-tab');
    var nameField = document.getElementById('nameField');
    var authFirstName = document.getElementById('authFirstName');
    var authLastName = document.getElementById('authLastName');
    var authPass = document.getElementById('authPass');
    var togglePassword = document.getElementById('togglePassword');
    var submitBtn = document.getElementById('authSubmit');
    var altBlock = document.getElementById('authAlt');
    var switchLink = document.getElementById('authSwitch');
    var form = document.getElementById('authForm');
    var sellerPortalLink = document.querySelector('.seller-portal-link');
    var sellerOverlay = document.getElementById('sellerAuthOverlay');
    var sellerPanel = document.getElementById('sellerAuthPanel');
    var sellerClose = document.getElementById('sellerAuthClose');
    var sellerForm = document.getElementById('sellerAuthForm');
    var sellerEmail = document.getElementById('sellerAuthEmail');
    var sellerPassword = document.getElementById('sellerAuthPass');
    var sellerTogglePassword = document.getElementById('sellerAuthTogglePassword');
    var sellerSubmit = document.getElementById('sellerAuthSubmit');
    var sellerMessage = document.getElementById('sellerAuthMsg');
    var msg = document.getElementById('authMsg');
    var googleSignup = document.getElementById('googleSignup');
    var loading = document.getElementById('authLoading');
    var loadingText = document.getElementById('authLoadingText');
    var userMenu = document.getElementById('userMenu');
    var logoutBtn = document.getElementById('logoutBtn');
    var mode = 'signin';
    var isLoggedIn = false;
    var currentUser = null;
    var loadingStartedAt = 0;
    var sellerModalOpener = null;
    sellerTogglePassword.addEventListener('click', function(){
      var showing = sellerPassword.type === 'text';
      sellerPassword.type = showing ? 'password' : 'text';
      sellerTogglePassword.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
      sellerTogglePassword.setAttribute('aria-pressed', showing ? 'false' : 'true');
    });
    function openSellerAuth(event){
      if (event) event.preventDefault();
      sellerModalOpener = event ? sellerPortalLink : null;
      sellerOverlay.classList.add('open');
      sellerOverlay.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
      sellerEmail.focus();
    }

    function closeSellerAuth(){
      sellerOverlay.classList.remove('open');
      sellerOverlay.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
      if (sellerModalOpener && sellerModalOpener.getClientRects().length) sellerModalOpener.focus();
      sellerModalOpener = null;
    }

    if (sellerPortalLink) sellerPortalLink.addEventListener('click', openSellerAuth);
    sellerClose.addEventListener('click', function(){
      closeSellerAuth();
    });
    sellerOverlay.addEventListener('click', function(event){
      if (event.target === sellerOverlay) closeSellerAuth();
    });
    sellerForm.addEventListener('submit', function(event){
      event.preventDefault();
      sellerMessage.textContent = '';
      setMessageState(sellerMessage, null);
      sellerSubmit.disabled = true;
      sellerSubmit.textContent = 'Signing in...';
      fetch('BackEnd-Auth/auth.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ action:'signin', email:sellerEmail.value.trim(), password:sellerPassword.value, account_role:'admin' }) })
        .then(function(response){ return response.json(); })
        .then(function(data){
          if (!data.ok) throw new Error(data.message || 'Admin sign-in failed.');
          setMessageState(sellerMessage, 'success');
          sellerMessage.textContent = 'Signed in. Opening your workspace...';
          window.location.href = 'Admin/admin.php';
        })
        .catch(function(error){
          setMessageState(sellerMessage, 'error');
          sellerMessage.textContent = error.message || 'Unable to sign in. Please try again.';
          sellerSubmit.disabled = false;
          sellerSubmit.textContent = 'Sign In';
        });
    });
      if (window.location.hash === '#seller-login' || window.location.hash === '#admin-login') openSellerAuth(null);
    var searchOverlay = document.getElementById('searchOverlay');
    var searchToggle = document.getElementById('searchToggle');
    var catalogSearch = document.getElementById('catalogSearch');
    var searchClose = document.getElementById('searchClose');
    var searchSuggestions = document.getElementById('searchSuggestions');
    var productSuggestions = <?php echo json_encode(array_map(function (array $product): array { return ['name' => $product['name'], 'image' => 'images/' . ltrim($product['image'], '/'), 'description' => $product['description'], 'specs' => productSpecs($product)]; }, $products), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    var searchSubtitles = {
      'Apple AirPods Pro 2': 'Active Noise Cancellation · H2 chip · USB-C MagSafe case',
      'Samsung Galaxy Book4 Pro': '14-inch Dynamic AMOLED · Windows 11 · thin chassis',
      'Samsung Galaxy Ring': 'Sleep and health tracking · Samsung Health · multi-day battery',
      'Apple Watch Series 10': 'ECG, heart rate, SpO2 · 50m water resistance',
      'Samsung 25W Power Bank': '10,000mAh capacity · 25W USB-C output'
    };
    function escapeSearchHTML(value){ var div = document.createElement('div'); div.textContent = value == null ? '' : String(value); return div.innerHTML; }
    function subtitleFor(product){
      if (searchSubtitles[product.name]) return searchSubtitles[product.name];
      var specs = Object.keys(product.specs || {}).map(function(key){ return key + ': ' + product.specs[key]; });
      return specs.slice(0, 3).join(' · ') || product.description;
    }
    searchToggle.addEventListener('click', function(event){ event.stopPropagation(); searchOverlay.classList.add('open'); searchOverlay.setAttribute('aria-hidden', 'false'); searchToggle.setAttribute('aria-expanded', 'true'); catalogSearch.focus(); });
    searchClose.addEventListener('click', function(){ searchOverlay.classList.remove('open'); searchOverlay.setAttribute('aria-hidden', 'true'); searchToggle.setAttribute('aria-expanded', 'false'); });
    document.addEventListener('keydown', function(event){ if (event.key === 'Escape' && searchOverlay.classList.contains('open')) searchClose.click(); });
    searchOverlay.addEventListener('click', function(event){ if (event.target === searchOverlay) searchClose.click(); });
    searchSuggestions.addEventListener('click', function(event){ var suggestion = event.target.closest('[data-suggestion]'); if (suggestion) window.location.href = 'FrontEnd/shop.php?search=' + encodeURIComponent(suggestion.getAttribute('data-suggestion')); });
    catalogSearch.addEventListener('input', function(){
      var query = catalogSearch.value.trim().toLowerCase();
      var matches = productSuggestions.filter(function(product){
        var searchable = [product.name, product.description, JSON.stringify(product.specs || {})].join(' ').toLowerCase();
        return query && searchable.indexOf(query) !== -1;
      });
      searchSuggestions.innerHTML = !query ? '' : matches.length
        ? matches.map(function(product){ return '<button type="button" role="option" data-suggestion="' + escapeSearchHTML(product.name) + '"><img src="' + escapeSearchHTML(product.image) + '" alt=""><span class="search-result-copy"><strong>' + escapeSearchHTML(product.name) + '</strong><small>' + escapeSearchHTML(subtitleFor(product)) + '</small></span></button>'; }).join('')
        : '<div class="search-empty">No exact match. Try a model name, material, or spec such as OLED, Titanium, 120Hz, or 25W USB-C.</div>';
      searchSuggestions.hidden = !query;
    });
    var minimumLoadingTime = 1500;
    togglePassword.addEventListener('click', function(){
      var showing = authPass.type === 'text';
      authPass.type = showing ? 'password' : 'text';
      togglePassword.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
      togglePassword.setAttribute('aria-pressed', showing ? 'false' : 'true');
    });

    function showToast(message, type){
      type = type || 'success';
      var toast = document.createElement('div');
      toast.className = 'toast ' + type;
      toast.setAttribute('role', 'status');
      toast.setAttribute('aria-live', 'polite');
      toast.textContent = message;
      document.body.appendChild(toast);
      setTimeout(function(){ toast.classList.add('visible'); }, 10);
      setTimeout(function(){
        toast.classList.remove('visible');
        setTimeout(function(){ toast.remove(); }, 180);
      }, 2600);
    }

    var notificationCenter = {
      subscribers: {},
      subscribe: function(eventName, handler){
        if (!this.subscribers[eventName]) this.subscribers[eventName] = [];
        this.subscribers[eventName].push(handler);
      },
      publish: function(eventName, data){
        (this.subscribers[eventName] || []).forEach(function(handler){ handler(data); });
      }
    };

    function logEvent(message){
      return;
    }

    function setLoading(isLoading){
      if (isLoading) loadingStartedAt = Date.now();
      loading.classList.toggle('open', isLoading);
      loading.setAttribute('aria-hidden', isLoading ? 'false' : 'true');
    }

    function finishLoading(){
      var remaining = Math.max(0, minimumLoadingTime - (Date.now() - loadingStartedAt));
      setTimeout(function(){ setLoading(false); }, remaining);
    }

    function clearFieldStates(){
      form.querySelectorAll('input').forEach(function(field){
        field.classList.remove('input-success', 'input-error');
      });
    }

    function markFields(fields, state){
      fields.forEach(function(field){
        field.classList.remove('input-success', 'input-error');
        field.classList.add('input-' + state);
      });
    }

    notificationCenter.subscribe('login:attempt', function(){
      msg.style.color = '';
      msg.textContent = 'Login attempt received. Validating credentials…';
      logEvent('login:attempt');
    });
    notificationCenter.subscribe('login:success', function(message){
      msg.style.color = 'var(--ok)';
      msg.textContent = message;
      logEvent('login:success');
    });
    notificationCenter.subscribe('login:failed', function(message){
      msg.style.color = '#a33';
      msg.textContent = message;
      markFields([
        document.getElementById('authEmail'),
        document.getElementById('authPass')
      ], 'error');
      logEvent('login:failed');
    });

    var defaultTriggerHTML = '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg> Sign In';
    var heroShopBtn = document.getElementById('heroShopBtn');

    function updateHeroShopButton(){
      heroShopBtn.textContent = isLoggedIn ? 'Shop Now' : 'Create account to shop';
    }

    function setLoggedIn(user){
      isLoggedIn = true;
      currentUser = user;
      trigger.classList.add('logged-in');
      trigger.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg> ' + (user.name || user.email);
      trigger.setAttribute('aria-haspopup', 'menu');
      updateCartLink();
      updateHeroShopButton();
    }

    function setLoggedOut(){
      isLoggedIn = false;
      currentUser = null;
      trigger.classList.remove('logged-in');
      trigger.innerHTML = defaultTriggerHTML;
      trigger.setAttribute('aria-haspopup', 'dialog');
      userMenu.classList.remove('open');
      updateCartLink();
      updateHeroShopButton();
    }

    function openModal(message){
      overlay.classList.add('open');
      trigger.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
      googleSignup.style.display = 'block';
      var container = document.getElementById('googleSignUpBtn');
      if (window.googleAuthMode !== 'signup' && container.dataset.rendered !== 'true') renderGoogleSignUpButton();
      if (message) {
        msg.style.color = '#a33';
        msg.textContent = message;
      }
    }
    function closeModal(){
      overlay.classList.remove('open');
      trigger.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
    }

    // Expose for cart / shop actions
    window.OpenboxAuth = {
      isLoggedIn: function(){ return isLoggedIn; },
      getUser: function(){ return currentUser; },
      requireLogin: function(message){
        if (isLoggedIn) return true;
        setMode('signin');
        openModal(message || 'Please sign in to continue.');
        return false;
      },
      openModal: openModal
    };

    function setMode(next){
      mode = next;
      window.googleAuthMode = next;
      window.loginCodeRequested = false;
      document.getElementById('resendVerification').style.display = 'none';
      tabs.forEach(function(t){ t.classList.toggle('active', t.dataset.mode === mode); });
      var googleContainer = document.getElementById('googleSignUpBtn');
      if (mode === 'signup' && googleContainer.dataset.rendered !== 'true') {
        googleContainer.innerHTML = '<button type="button" class="google-confirm-trigger">Sign up with Google</button>';
        googleContainer.querySelector('.google-confirm-trigger').addEventListener('click', confirmGoogleSignUp);
      }
      if(mode === 'signup'){
        nameField.style.display = 'block';
        authFirstName.required = true;
        authLastName.required = true;
        submitBtn.textContent = 'Create Account';
        altBlock.innerHTML = 'Already have an account? <a href="#" id="authSwitch">Sign in</a>';
      } else {
        nameField.style.display = 'none';
        authFirstName.required = false;
        authLastName.required = false;
        submitBtn.textContent = 'Sign In';
        altBlock.innerHTML = 'New here? <a href="#" id="authSwitch">Create an account</a>';
      }
      msg.textContent = '';
      msg.style.color = '';
      // re-bind the switch link since we replaced its markup
      document.getElementById('authSwitch').addEventListener('click', function(e){
        e.preventDefault();
        setMode(mode === 'signin' ? 'signup' : 'signin');
      });
    }

    trigger.addEventListener('click', function(e){
      e.stopPropagation();
      if (isLoggedIn) {
        userMenu.classList.toggle('open');
      } else {
        userMenu.classList.remove('open');
        openModal();
      }
    });

    // Close user menu when clicking outside
    document.addEventListener('click', function(e){
      if (!e.target.closest('.auth')) {
        userMenu.classList.remove('open');
      }
    });

    logoutBtn.addEventListener('click', function(e){
      e.preventDefault();
      e.stopPropagation();
      loadingText.textContent = 'Signing you out…';
      setLoading(true);
      fetch('BackEnd-Auth/logout.php', { method: 'POST' })
        .then(function(){ setLoggedOut(); })
        .finally(function(){ finishLoading(); });
    });

    closeBtn.addEventListener('click', closeModal);

    overlay.addEventListener('click', function(e){
      if(e.target === overlay){ closeModal(); }
    });

    document.addEventListener('keydown', function(e){
      if(e.key === 'Escape' && overlay.classList.contains('open')){ closeModal(); }
      if(e.key === 'Escape' && sellerOverlay.classList.contains('open')){ sellerClose.click(); }
    });

    tabs.forEach(function(t){
      t.addEventListener('click', function(){
        setMode(t.dataset.mode);
      });
    });
    form.addEventListener('click', function(){
      logEvent('container bubble');
    });
    form.addEventListener('click', function(){
      logEvent('container capture');
    }, true);

    switchLink.addEventListener('click', function(e){
      e.preventDefault();
      setMode(mode === 'signin' ? 'signup' : 'signin');
    });

    heroShopBtn.addEventListener('click', function(e){
      if (isLoggedIn) return;
      e.preventDefault();
      setMode('signup');
      openModal();
    });

    function validateAndLogin(){
      // Temporary debug logs for modal login troubleshooting.
      var emailField = document.getElementById('authEmail');
      var passwordField = document.getElementById('authPass');
      var email = emailField.value.trim();
      var password = passwordField.value;
      var firstName = authFirstName.value.trim();
      var lastName = authLastName.value.trim();


      console.log(
        'Event: User submitted login\n' +
        'Handler 1: Login validation started for ' + email + '\n' +
        'Handler 2: Password length checked for ' + password.length + ' characters\n' +
        'Handler 3: Auth request sent for mode ' + mode + '\n' +
        'Lambda: Login request processed for ' + email
      );

      msg.textContent = '';
      msg.style.color = '';
      clearFieldStates();

      if (!email || !password) {
        markFields([emailField, passwordField].filter(function(field){ return !field.value.trim(); }), 'error');
        notificationCenter.publish('login:failed', 'Username and password are required.');
        return;
      }
      if (!emailField.validity.valid) {
        markFields([emailField], 'error');
        notificationCenter.publish('login:failed', 'Please enter a valid email address.');
        return;
      }
      if (password.length < 6) {
        markFields([passwordField], 'error');
        notificationCenter.publish('login:failed', 'Password must be at least 6 characters.');
        return;
      }
      if (mode === 'signup' && (!firstName || !lastName)) {
        markFields([authFirstName, authLastName].filter(function(field){ return !field.value.trim(); }), 'error');
        notificationCenter.publish('login:failed', 'First name and last name are required.');
        return;
      }

      var fieldsToValidate = [emailField, passwordField];
      if (mode === 'signup') fieldsToValidate.push(authFirstName, authLastName);
      markFields(fieldsToValidate, 'success');

      notificationCenter.publish('login:attempt');

      submitBtn.disabled = true;
      submitBtn.textContent = mode === 'signup' ? 'Creating…' : 'Signing in…';
      loadingText.textContent = mode === 'signup' ? 'Creating your account…' : 'Signing you in…';
      setLoading(true);

      var payload = {
        action: mode === 'signup' ? 'signup' : 'signin',
        email: email,
        password: password,
        account_role: 'customer'
      };
      if (mode === 'signup') {
        payload.first_name = firstName;
        payload.last_name = lastName;
      }

      var validateRequest = function(){
        return fetch('BackEnd-Auth/auth.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        }).then(function(res){
          return res.text().then(function(text){
            var parsed = {};
            if (text) {
              try {
                parsed = JSON.parse(text);
              } catch (e) {
                parsed = { raw: text };
              }
            }
            return { status: res.status, data: parsed, rawText: text };
          });
        });
      };
      validateRequest()
      .then(function(result){
        var data = result.data || {};
        if (data.ok) {
          notificationCenter.publish('login:success', data.message);

          if (mode === 'signup') {
            // After create account → switch to Sign In tab
            setTimeout(function(){
              setMode('signin');
              document.getElementById('authPass').value = '';
              msg.textContent = data.message || 'Account created. Check your email to verify your account.';
              msg.style.color = 'var(--ok)';
            }, 900);
          } else {
            // After sign in → show user name + logout menu, close modal
            if (data.user) {
              setLoggedIn(data.user);
            }
            setTimeout(function(){
              closeModal();
              form.reset();
            }, 900);
          }
        } else {
          notificationCenter.publish('login:failed', data.message || 'Something went wrong.');
          if (mode === 'signup' && result.status === 409) {
            document.getElementById('resendVerification').style.display = 'block';
          }
        }
      })
      .catch(function(){
        notificationCenter.publish('login:failed', 'Network error. Please try again.');
      })
      .finally(function(){
        finishLoading();
        submitBtn.disabled = false;
        submitBtn.textContent = mode === 'signup' ? 'Create Account' : 'Sign In';
      });
    }


    document.getElementById('resendVerification').addEventListener('click', function(){
      var email = document.getElementById('authEmail').value.trim();
      var password = document.getElementById('authPass').value;
      var resendButton = this;
      if (!email || password.length < 6) {
        msg.textContent = 'Enter the email and password for your existing account first.';
        return;
      }
      resendButton.disabled = true;
      fetch('BackEnd-Auth/auth.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'resend', email: email, password: password })
      })
        .then(function(res){ return res.json(); })
        .then(function(data){
          msg.textContent = data.message || 'Unable to resend the verification email.';
          msg.style.color = data.ok ? 'var(--ok)' : '#a33';
        })
        .catch(function(){
          msg.textContent = 'Network error. Please try again.';
          msg.style.color = '#a33';
        })
        .finally(function(){ resendButton.disabled = false; });
    });

    submitBtn.addEventListener('click', function(e){
      e.preventDefault();
      logEvent('button handler');
      validateAndLogin();
    });
    form.addEventListener('submit', function(e){
      e.preventDefault();
      validateAndLogin();
    });

    fetch('BackEnd-Auth/auth.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'session' })
    })
    .then(function(res){
      if (res.status === 401) {
        return null;
      }
      return res.text().then(function(text){
        if (!text) return null;
        try {
          return JSON.parse(text);
        } catch (e) {
          return null;
        }
      });
    })
    .then(function(data){
      if (data && data.ok && data.user) {
        setLoggedIn(data.user);
      } else {
        setLoggedOut();
      }
    })
    .catch(function(){
      setLoggedOut();
    });

  })();

  // Keep the cart helpers available to auth state updates.
  (function(){
    function getCartKey(){
      var user = window.OpenboxAuth && window.OpenboxAuth.getUser();
      return user && user.email ? 'openbox-cart-' + user.email.toLowerCase() : null;
    }

    function readCart(){
      var key = getCartKey();
      if (!key) return [];
      try { return JSON.parse(localStorage.getItem(key) || '[]'); }
      catch (error) { return []; }
    }

    window.updateCartLink = function(){
      var count = document.getElementById('cartCount');
      var total = readCart().reduce(function(sum, item){ return sum + item.quantity; }, 0);
      if (count) count.textContent = total;
    };

    function writeCart(cart){
      var key = getCartKey();
      if (key) localStorage.setItem(key, JSON.stringify(cart));
    }

    function showCartNotification(message){
      var notification = document.getElementById('cartNotification');
      notification.textContent = message;
      notification.classList.add('open');
      window.setTimeout(function(){ notification.classList.remove('open'); }, 2600);
    }

    function setCartLoading(isLoading){
      var cartLoading = document.getElementById('cartLoading');
      cartLoading.classList.toggle('open', isLoading);
      cartLoading.setAttribute('aria-hidden', isLoading ? 'false' : 'true');
    }

    document.querySelectorAll('.buy-btn').forEach(function(btn){
      btn.addEventListener('click', function(){
        var currentUser = window.OpenboxAuth && window.OpenboxAuth.getUser();
        if (currentUser && currentUser.account_role === 'admin') {
          showCartNotification('Admin accounts cannot use Buy or Add to cart.');
          return;
        }
        if (!window.OpenboxAuth || !window.OpenboxAuth.requireLogin('Please sign in to add items to your cart.')) return;
        var name = btn.getAttribute('data-product'), price = btn.getAttribute('data-price'), image = btn.getAttribute('data-image'), originalHTML = btn.innerHTML;
        setCartLoading(true);
        var cart = readCart();
        var existing = cart.find(function(item){ return item.name === name; });
        if (existing) existing.quantity += 1; else cart.push({ name: name, price: Number(price), image: image, quantity: 1 });
        writeCart(cart); updateCartLink();
        btn.innerHTML = '✓ Added'; btn.disabled = true;
        setTimeout(function(){
          setCartLoading(false);
          if (btn.dataset.buyNow) {
            showCartNotification(name + ' added to your cart.');
            window.location.href = 'FrontEnd/cart.php';
          } else {
            showCartNotification(name + ' added to your cart.');
            btn.innerHTML = originalHTML; btn.disabled = false;
          }
        }, 800);
      });
    });

  })();

  (function(){
    var menuToggle = document.getElementById('mobileMenuToggle');
    var navLinks = document.getElementById('primaryNavLinks');
    var navigation = document.querySelector('nav.top');

    function setMenuOpen(isOpen){
      navigation.classList.toggle('mobile-nav-open', isOpen);
      menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      menuToggle.setAttribute('aria-label', isOpen ? 'Close navigation menu' : 'Open navigation menu');
    }

    menuToggle.addEventListener('click', function(){
      var isOpening = menuToggle.getAttribute('aria-expanded') !== 'true';
      setMenuOpen(isOpening);
      if (isOpening) navLinks.querySelector('a').focus();
    });
    navLinks.addEventListener('click', function(event){
      if (event.target.closest('a')) setMenuOpen(false);
    });
    document.addEventListener('keydown', function(event){
      if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
        setMenuOpen(false);
        menuToggle.focus();
      }
    });
    window.addEventListener('resize', function(){
      if (window.innerWidth > 767) setMenuOpen(false);
    });
  })();

  if ('IntersectionObserver' in window) {
    var revealObserver = new IntersectionObserver(function(entries, observer){
      entries.forEach(function(entry){
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -24px 0px' });
    document.querySelectorAll('.trust-item, .homepage-product-card, .flow-step').forEach(function(element){
      element.classList.add('reveal-on-scroll');
      revealObserver.observe(element);
    });
  }
</script>

</body>
</html>
