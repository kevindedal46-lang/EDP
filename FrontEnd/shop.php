<?php
require_once __DIR__ . '/../Seller/product_data.php';
require_once __DIR__ . '/../BackEnd-Auth/google-config.php';
$allProducts = getProducts($db);
$categories = [];
foreach ($allProducts as $product) {
  $categories[] = productCategory($product);
}
$categories = array_values(array_unique($categories));
sort($categories, SORT_NATURAL | SORT_FLAG_CASE);
$products = $allProducts;
$search = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shop — Openbox Gadgets</title>
<link rel="icon" type="image/png" href="../images/favicon.png">
<link rel="stylesheet" href="styles.css">
<script src="https://accounts.google.com/gsi/client" async defer></script>
</head>
<body>

<nav class="top">
  <div class="wrap">
    <?php $storeNavBase = '../'; $storeNavActive = 'shop'; require __DIR__ . '/store-nav-links.php'; ?>
    <div class="auth">
      <a href="cart.php" class="nav-cart" aria-label="View cart" title="View cart">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>
        <span id="cartCount" hidden>0</span>
      </a>
      <button class="auth-trigger" id="authTrigger" type="button" aria-haspopup="dialog" aria-expanded="false">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>
        Sign In
      </button>
      <div class="user-menu" id="userMenu" role="menu">
        <a href="account.php" class="user-menu-link" role="menuitem">My Account</a>
        <a href="password.php" class="user-menu-link" role="menuitem">Password</a>
        <button type="button" id="logoutBtn" role="menuitem">Log out</button>
      </div>
    </div>
  </div>
</nav>

<div class="auth-overlay" id="authOverlay">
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
      <div class="auth-field"><label for="sellerAuthEmail">Email address</label><input type="email" id="sellerAuthEmail" placeholder="you@email.com" autocomplete="username" required></div>
      <div class="auth-field"><label for="sellerAuthPass">Password</label><div class="password-control"><input type="password" id="sellerAuthPass" placeholder="••••••••" autocomplete="current-password" required><button type="button" id="sellerAuthTogglePassword" class="password-toggle" aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg></button></div></div>
      <button type="submit" class="auth-submit" id="sellerAuthSubmit">Sign In</button>
      <div class="auth-msg" id="sellerAuthMsg" role="status"></div>
    </form>
    <div class="auth-alt seller-auth-footer"><a href="../index.php#contact" id="sellerAuthSupport">Need help?</a></div>
  </div>
</div>

<div class="auth-loading" id="authLoading" aria-live="polite" aria-hidden="true">
  <div class="auth-loading-panel" role="status">
    <span class="auth-spinner" aria-hidden="true"></span>
    <span id="authLoadingText">Signing you in…</span>
  </div>
</div>

<div class="cart-loading" id="cartLoading" aria-live="polite" aria-hidden="true">
  <div class="cart-loading-panel" role="status">
    <span class="auth-spinner" aria-hidden="true"></span>
    <span id="cartLoadingText">Adding product to cart…</span>
  </div>
</div>
<div class="cart-notification" id="cartNotification" role="status" aria-live="polite"></div>

<section class="section shop-catalog" id="catalog">
  <div class="wrap">
    <header class="shop-heading">
      <div>
        <span class="label">Openbox / Catalog</span>
        <h1>Find your next device.</h1>
        <p>Product specs, published before you buy.</p>
      </div>
      <span class="shop-heading-index">CATALOG / 01—<?php echo str_pad((string) count($products), 2, '0', STR_PAD_LEFT); ?></span>
    </header>
    <div class="shop-search">
      <label class="sr-only" for="shopSearch">Search products</label>
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
      <input type="search" id="shopSearch" placeholder="Search products by name, category, or details..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
    </div>
    <div class="shop-category-filters" role="group" aria-label="Filter products by category">
      <button class="shop-category-filter active" type="button" data-category="all" aria-pressed="true">All</button>
      <?php foreach ($categories as $category): ?>
        <button class="shop-category-filter" type="button" data-category="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>" aria-pressed="false"><?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?></button>
      <?php endforeach; ?>
    </div>
    <div class="spec-grid">
      <?php foreach ($products as $product): ?>
        <?php $category = productCategory($product); ?>
        <?php $searchText = implode(' ', [$product['name'], $category, $product['description'] ?? '', $product['specs_json'] ?? '']); ?>
        <article class="spec-card" data-category="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>" data-search="<?php echo htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8'); ?>">
          <a class="shop-product-link" href="../product.php?id=<?php echo (int) $product['id']; ?>" aria-label="View <?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="spec-visual shop-product-visual is-loading">
              <img src="<?php echo htmlspecialchars(productImagePath($product['image']), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" class="product-photo" width="480" height="360" loading="lazy">
            </div>
            <span class="product-category-tag"><?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?></span>
            <h3><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
          </a>
          <div class="spec-price">
            <span class="price">$<?php echo number_format((float) $product['price'], 2); ?></span>
          </div>
          <div class="product-card-actions" aria-label="Product actions">
            <button type="button" class="buy-btn product-card-buy" data-buy-now="true" data-product="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" data-price="<?php echo htmlspecialchars((string) $product['price'], ENT_QUOTES, 'UTF-8'); ?>" data-image="<?php echo htmlspecialchars(productImagePath($product['image']), ENT_QUOTES, 'UTF-8'); ?>"<?php echo (int) $product['stock'] < 1 ? ' disabled' : ''; ?>>Buy</button>
            <button type="button" class="buy-btn product-card-cart" data-product="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" data-price="<?php echo htmlspecialchars((string) $product['price'], ENT_QUOTES, 'UTF-8'); ?>" data-image="<?php echo htmlspecialchars(productImagePath($product['image']), ENT_QUOTES, 'UTF-8'); ?>"<?php echo (int) $product['stock'] < 1 ? ' disabled' : ''; ?>>Add to cart</button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <p class="catalog-results" id="catalogResults" role="status" aria-live="polite"></p>
    <p class="catalog-empty" id="categoryEmpty" hidden></p>
    <?php if (false): ?><div class="spec-grid">
      <div class="spec-card">
        <span class="spec-id">UNIT / 01</span>
        <div class="spec-visual">
          <img src="../images/111851_sp880-airpods-Pro-2nd-gen.png" alt="Apple AirPods Pro 2" class="product-photo">
        </div>
        <h3>Apple AirPods Pro 2</h3>
        <div class="desc">Active Noise Cancellation, Adaptive Audio, and Spatial Audio run on Apple’s H2 chip. The USB-C case supports MagSafe charging, but the fit and battery life still depend on how you use them.</div>
        <div class="spec-row"><span>Brand</span><span>Apple</span></div>
        <div class="spec-row"><span>ANC</span><span>Adaptive Audio</span></div>
        <div class="spec-row"><span>Chip</span><span>Apple H2</span></div>
        <div class="spec-price">
          <span class="price">$249</span>
          <button type="button" class="buy-btn" data-product="Apple AirPods Pro 2" data-price="249" data-image="images/aura-buds-pro.webp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>

      <div class="spec-card">
        <span class="spec-id">UNIT / 02</span>
        <div class="spec-visual">
          <img src="../images/in-galaxy-book4-pro-16-inch-np960-np960xgk-kg1in-thumb-539965056.webp" alt="Samsung Galaxy Book4 Pro" class="product-photo">
        </div>
        <h3>Samsung Galaxy Book4 Pro</h3>
        <div class="desc">The 14″ Dynamic AMOLED panel makes text and video look sharp, while Windows 11 keeps it familiar for work. It is light for a laptop this size, but the thin chassis leaves fewer ports.</div>
        <div class="spec-row"><span>Brand</span><span>Samsung</span></div>
        <div class="spec-row"><span>Display</span><span>14″ Dynamic AMOLED</span></div>
        <div class="spec-row"><span>OS</span><span>Windows 11</span></div>
        <div class="spec-price">
          <span class="price">$1099</span>
          <button type="button" class="buy-btn" data-product="Samsung Galaxy Book4 Pro" data-price="1099" data-image="images/lumen-14-oled.png"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>

      <div class="spec-card">
        <span class="spec-id">UNIT / 03</span>
        <div class="spec-visual">
          <img src="../images/orbit-ring-gen3.webp" alt="Samsung Galaxy Ring" class="product-photo">
        </div>
        <h3>Samsung Galaxy Ring</h3>
        <div class="desc">Samsung’s smart ring for sleep, health, and activity tracking — designed to work with Galaxy phones and Samsung Health.</div>
        <div class="spec-row"><span>Brand</span><span>Samsung</span></div>
        <div class="spec-row"><span>Focus</span><span>Sleep & health</span></div>
        <div class="spec-row"><span>Battery</span><span>Multi-day</span></div>
        <div class="spec-price">
          <span class="price">$399</span>
          <button type="button" class="buy-btn" data-product="Samsung Galaxy Ring" data-price="399" data-image="images/orbit-ring-gen3.webp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>

      <div class="spec-card">
        <span class="spec-id">UNIT / 04</span>
        <div class="spec-visual">
          <img src="../images/ph-25wbp-eb-p3300xjegww-frontgray-213752419.avif" alt="Samsung 25W Power Bank" class="product-photo">
        </div>
        <h3>Samsung 25W Power Bank</h3>
        <div class="desc">Official-style Samsung portable battery with 25W Super Fast Charging support for Galaxy phones and USB-C devices.</div>
        <div class="spec-row"><span>Brand</span><span>Samsung</span></div>
        <div class="spec-row"><span>Output</span><span>25W USB-C</span></div>
        <div class="spec-row"><span>Capacity</span><span>10,000mAh</span></div>
        <div class="spec-price">
          <span class="price">$49</span>
          <button type="button" class="buy-btn" data-product="Samsung 25W Power Bank" data-price="49" data-image="images/volt-pack-mini.webp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>

      <div class="spec-card">
        <span class="spec-id">UNIT / 05</span>
        <div class="spec-visual">
          <img src="../images/Apple Watch Series 10.webp" alt="Apple Watch Series 10" class="product-photo">
        </div>
        <h3>Apple Watch Series 10</h3>
        <div class="desc">Apple’s latest smartwatch with a brighter display, advanced health sensors, and deep iPhone integration.</div>
        <div class="spec-row"><span>Brand</span><span>Apple</span></div>
        <div class="spec-row"><span>Health</span><span>ECG, HR, SpO₂</span></div>
        <div class="spec-row"><span>Water</span><span>50m</span></div>
        <div class="spec-price">
          <span class="price">$399</span>
          <button type="button" class="buy-btn" data-product="Apple Watch Series 10" data-price="399" data-image="images/apple-watch-series-10-slate-official-image.webp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>

      <div class="spec-card">
        <span class="spec-id">UNIT / 06</span>
        <div class="spec-visual">
          <img src="../images/Logitech MX Keys S.webp" alt="Logitech MX Keys S" class="product-photo">
        </div>
        <h3>Logitech MX Keys S</h3>
        <div class="desc">Full-size wireless keyboard with quiet low-profile keys and Bluetooth or Logi Bolt connection. It switches between devices quickly, though the flat layout has less travel than a mechanical board.</div>
        <div class="spec-row"><span>Brand</span><span>Logitech</span></div>
        <div class="spec-row"><span>Layout</span><span>Full-size</span></div>
        <div class="spec-row"><span>Connection</span><span>Bluetooth / Logi Bolt</span></div>
        <div class="spec-price">
          <span class="price">$109</span>
          <button type="button" class="buy-btn" data-product="Logitech MX Keys S" data-price="109" data-image="images/mx-keys-s-keyboard-3qtr-pale-grey-us.webp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>

      <div class="spec-card">
        <span class="spec-id">UNIT / 07</span>
        <div class="spec-visual">
          <img src="../images/Sony ZV-E10 II.webp" alt="Sony ZV-E10 II" class="product-photo">
        </div>
        <h3>Sony ZV-E10 II</h3>
        <div class="desc">Sony interchangeable-lens vlog camera with a large APS-C sensor, strong autofocus, and content-ready video features.</div>
        <div class="spec-row"><span>Brand</span><span>Sony</span></div>
        <div class="spec-row"><span>Sensor</span><span>APS-C</span></div>
        <div class="spec-row"><span>Video</span><span>4K</span></div>
        <div class="spec-price">
          <span class="price">$999</span>
          <button type="button" class="buy-btn" data-product="Sony ZV-E10 II" data-price="999" data-image="images/driftcam-4k-mini.webp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>

      <div class="spec-card">
        <span class="spec-id">UNIT / 08</span>
        <div class="spec-visual">
          <img src="../images/Google Nest Mini.png" alt="Google Nest Mini" class="product-photo">
        </div>
        <h3>Google Nest Mini</h3>
        <div class="desc">Google’s compact smart speaker with Google Assistant — voice control for music, timers, and smart home routines.</div>
        <div class="spec-row"><span>Brand</span><span>Google</span></div>
        <div class="spec-row"><span>Assistant</span><span>Google Assistant</span></div>
        <div class="spec-row"><span>Audio</span><span>Far-field mics</span></div>
        <div class="spec-price">
          <span class="price">$49</span>
          <button type="button" class="buy-btn" data-product="Google Nest Mini" data-price="49" data-image="images/echo-hub-mini.webp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>

      <div class="spec-card">
        <span class="spec-id">UNIT / 09</span>
        <div class="spec-visual">
          <img src="../images/lumen-14-oled.png" alt="Microsoft Surface Dock 2" class="product-photo">
        </div>
        <h3>Microsoft Surface Dock 2</h3>
        <div class="desc">Microsoft docking station built for Surface devices — dual 4K display support and a clean single-cable desk setup.</div>
        <div class="spec-row"><span>Brand</span><span>Microsoft</span></div>
        <div class="spec-row"><span>Displays</span><span>Dual 4K</span></div>
        <div class="spec-row"><span>Link</span><span>Surface Connect</span></div>
        <div class="spec-price">
          <span class="price">$229</span>
          <button type="button" class="buy-btn" data-product="Microsoft Surface Dock 2" data-price="229" data-image="images/anchor-desk-dock.webp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>

      <div class="spec-card">
        <span class="spec-id">UNIT / 10</span>
        <div class="spec-visual">
          <img src="../images/Apple iPad (11th Gen).webp" alt="Apple iPad (11th Gen)" class="product-photo">
        </div>
        <h3>Apple iPad (11th Gen)</h3>
        <div class="desc">Apple’s versatile tablet for streaming, notes, and everyday work — powered by the Apple chip family and iPadOS.</div>
        <div class="spec-row"><span>Brand</span><span>Apple</span></div>
        <div class="spec-row"><span>Display</span><span>Liquid Retina</span></div>
        <div class="spec-row"><span>Chip</span><span>Apple silicon</span></div>
        <div class="spec-price">
          <span class="price">$349</span>
          <button type="button" class="buy-btn" data-product="Apple iPad (11th Gen)" data-price="349" data-image="images/fieldnote-e-reader.webp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>

      <div class="spec-card">
        <span class="spec-id">UNIT / 11</span>
        <div class="spec-visual">
          <img src="../images/ph-the-freestyle-2nd-gen-lff3c-sp-lff3claxxxp-539814429.avif" alt="Samsung The Freestyle" class="product-photo">
        </div>
        <h3>Samsung The Freestyle</h3>
        <div class="desc">Samsung’s portable smart projector with auto-leveling, streaming apps, and a flexible design for movies anywhere.</div>
        <div class="spec-row"><span>Brand</span><span>Samsung</span></div>
        <div class="spec-row"><span>Type</span><span>Portable projector</span></div>
        <div class="spec-row"><span>Smart</span><span>Tizen apps</span></div>
        <div class="spec-price">
          <span class="price">$799</span>
          <button type="button" class="buy-btn" data-product="Samsung The Freestyle" data-price="799" data-image="images/carrypod-projector.webp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>

      <div class="spec-card">
        <span class="spec-id">UNIT / 12</span>
        <div class="spec-visual">
          <img src="../images/Sony WF-1000XM5.webp" alt="Sony WF-1000XM5" class="product-photo">
        </div>
        <h3>Sony WF-1000XM5</h3>
        <div class="desc">Strong noise cancellation, high-resolution audio support, and up to 24 hours with the case. The compact fit helps on commutes, though the included tips may take some trial and error.</div>
        <div class="spec-row"><span>Brand</span><span>Sony</span></div>
        <div class="spec-row"><span>ANC</span><span>Industry-leading</span></div>
        <div class="spec-row"><span>Battery</span><span>Up to 24h with case</span></div>
        <div class="spec-price">
          <span class="price">$299</span>
          <button type="button" class="buy-btn" data-product="Sony WF-1000XM5" data-price="299" data-image="images/tonepad-speaker.webp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>

      <div class="spec-card">
        <span class="spec-id">UNIT / 13</span>
        <div class="spec-visual">
          <img src="../images/Samsung 3-in-1 Wireless Charger.webp" alt="Samsung 3-in-1 Wireless Charger" class="product-photo">
        </div>
        <h3>Samsung 3-in-1 Wireless Charger</h3>
        <div class="desc">Samsung wireless charging trio for Galaxy phones, Galaxy Watch, and Galaxy Buds — one stand, three devices.</div>
        <div class="spec-row"><span>Brand</span><span>Samsung</span></div>
        <div class="spec-row"><span>Charges</span><span>Phone + Watch + Buds</span></div>
        <div class="spec-row"><span>Type</span><span>Wireless stand</span></div>
        <div class="spec-price">
          <span class="price">$149</span>
          <button type="button" class="buy-btn" data-product="Samsung 3-in-1 Wireless Charger" data-price="149" data-image="images/gridlock-hub-charger.webp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>Add to cart</button>
        </div>
      </div>
    </div><?php endif; ?>
  </div>
</section>

<div class="shop-footer-divider" aria-hidden="true"></div>

<footer>
  <div class="wrap footer-grid">
    <div class="logo"><img class="mark" src="../images/logo.png" alt=""> OPENBOX</div>
    <div class="footer-cols">
      <div class="footer-col">
        <h4>Shop</h4>
        <a href="shop.php">Catalog</a>
        <a href="../index.php#process">How it works</a>
        <a href="../index.php#contact">Support</a>
      </div>
      <div class="footer-col">
        <h4>Company</h4>
        <a href="../index.php#contact">Contact</a>
        <a href="#admin-login" class="seller-portal-link">Admin Portal</a>
      </div>
    </div>
  </div>
  <div class="wrap footer-bottom">
    <span>© 2026 Openbox Goods Co.</span>
    <span>Every spec sheet, published. No exceptions.</span>
  </div>
</footer>

<script>
  function handleGoogleSignUp(response){
    var message = document.getElementById('authMsg');
    var loading = document.getElementById('authLoading');
    var loadingText = document.getElementById('authLoadingText');
    var mode = window.googleAuthMode || 'signin';
    loadingText.textContent = mode === 'signin' ? 'Signing you in…' : 'Creating your account…';
    loading.classList.add('open');
    fetch('../BackEnd-Auth/google-auth.php', {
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
        message.style.color = 'var(--error)';
      })
      .catch(function(){
        message.textContent = 'Network error. Please try again.';
        message.style.color = 'var(--error)';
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
    var cartButton = document.querySelector('.nav-cart');
    var mode = 'signin';
    var isLoggedIn = false;
    var currentUser = null;
    var loadingStartedAt = 0;
    var minimumLoadingTime = 1500;
    sellerTogglePassword.addEventListener('click', function(){ var showing = sellerPassword.type === 'text'; sellerPassword.type = showing ? 'password' : 'text'; sellerTogglePassword.setAttribute('aria-label', showing ? 'Show password' : 'Hide password'); sellerTogglePassword.setAttribute('aria-pressed', showing ? 'false' : 'true'); });
    sellerPortalLink.addEventListener('click', function(event){ event.preventDefault(); sellerOverlay.classList.add('open'); sellerOverlay.setAttribute('aria-hidden', 'false'); sellerEmail.focus(); });
    sellerClose.addEventListener('click', function(){ sellerOverlay.classList.remove('open'); sellerOverlay.setAttribute('aria-hidden', 'true'); });
    sellerOverlay.addEventListener('click', function(event){ if (event.target === sellerOverlay) sellerClose.click(); });
    sellerForm.addEventListener('submit', function(event){
      event.preventDefault(); sellerMessage.textContent = ''; sellerSubmit.disabled = true; sellerSubmit.textContent = 'Signing in...';
      fetch('../BackEnd-Auth/auth.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ action:'signin', email:sellerEmail.value.trim(), password:sellerPassword.value, account_role:'admin' }) })
        .then(function(response){ return response.json(); })
        .then(function(data){ if (!data.ok) throw new Error(data.message || 'Admin sign-in failed.'); sellerMessage.style.color = 'var(--ok)'; sellerMessage.textContent = 'Signed in. Opening your workspace...'; window.location.href = '../Admin/admin.php'; })
        .catch(function(error){ sellerMessage.style.color = 'var(--error)'; sellerMessage.textContent = error.message || 'Unable to sign in. Please try again.'; sellerSubmit.disabled = false; sellerSubmit.textContent = 'Sign In'; });
    });
      if (window.location.hash === '#seller-login' || window.location.hash === '#admin-login') sellerPortalLink.click();
    togglePassword.addEventListener('click', function(){
      var showing = authPass.type === 'text';
      authPass.type = showing ? 'password' : 'text';
      togglePassword.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
      togglePassword.setAttribute('aria-pressed', showing ? 'false' : 'true');
    });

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
      msg.style.color = 'var(--error)';
      msg.textContent = message;
      markFields([
        document.getElementById('authEmail'),
        document.getElementById('authPass')
      ], 'error');
      logEvent('login:failed');
    });

    var defaultTriggerHTML = '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg> Sign In';

    function setLoggedIn(user){
      isLoggedIn = true;
      currentUser = user;
      trigger.classList.add('logged-in');
      trigger.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg> ' + (user.name || user.email);
      trigger.setAttribute('aria-haspopup', 'menu');
      updateCartLink();
    }

    function setLoggedOut(){
      isLoggedIn = false;
      currentUser = null;
      trigger.classList.remove('logged-in');
      trigger.innerHTML = defaultTriggerHTML;
      trigger.setAttribute('aria-haspopup', 'dialog');
      userMenu.classList.remove('open');
      updateCartLink();
    }

    function openModal(message){
      overlay.classList.add('open');
      trigger.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
      googleSignup.style.display = 'block';
      window.requestAnimationFrame(function(){
        var container = document.getElementById('googleSignUpBtn');
        if (window.googleAuthMode !== 'signup' && container.dataset.rendered !== 'true') {
          renderGoogleSignUpButton();
        }
      });
      if (message) {
        msg.style.color = 'var(--error)';
        msg.textContent = message;
      }
    }
    function closeModal(){
      overlay.classList.remove('open');
      trigger.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
    }

    cartButton.addEventListener('click', function(e){
      if (!isLoggedIn) {
        e.preventDefault();
        setMode('signin');
        openModal('Please sign in to view your cart.');
      }
    });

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
      fetch('../BackEnd-Auth/logout.php', { method: 'POST' })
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
    switchLink.addEventListener('click', function(e){
      e.preventDefault();
      setMode(mode === 'signin' ? 'signup' : 'signin');
    });

    function validateAndLogin(){
      msg.textContent = '';
      msg.style.color = '';
      clearFieldStates();

      var emailField = document.getElementById('authEmail');
      var passwordField = document.getElementById('authPass');
      var email = emailField.value.trim();
      var password = passwordField.value;
      var firstName = authFirstName.value.trim();
      var lastName = authLastName.value.trim();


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
        return fetch('../BackEnd-Auth/auth.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
        });
      };
      validateRequest()
      .then(function(res){ return res.json().then(function(data){ return { status: res.status, data: data }; }); })
      .then(function(result){
        var data = result.data;
        if (data.ok) {
          notificationCenter.publish('login:success', data.message);

          if (mode === 'signup') {
            setTimeout(function(){
              setMode('signin');
              document.getElementById('authPass').value = '';
              msg.textContent = data.message || 'Account created. Check your email to verify your account.';
              msg.style.color = 'var(--ok)';
            }, 900);
          } else {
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
      fetch('../BackEnd-Auth/auth.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'resend', email: email, password: password })
      })
        .then(function(res){ return res.json(); })
        .then(function(data){
          msg.textContent = data.message || 'Unable to resend the verification email.';
          msg.style.color = data.ok ? 'var(--ok)' : 'var(--error)';
        })
        .catch(function(){
          msg.textContent = 'Network error. Please try again.';
          msg.style.color = 'var(--error)';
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

    fetch('../BackEnd-Auth/auth.php', {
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

  // Persistent customer cart — Add to cart buttons (login required)
  (function(){
    var cartLoading = document.getElementById('cartLoading');
    var cartNotification = document.getElementById('cartNotification');
    var cartLoadingText = document.getElementById('cartLoadingText');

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

    function showCartNotification(message){
      showToast(message, 'success');
    }

    function setCartLoading(isLoading){
      cartLoading.classList.toggle('open', isLoading);
      cartLoading.setAttribute('aria-hidden', isLoading ? 'false' : 'true');
    }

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

    function writeCart(cart){
      var key = getCartKey();
      if (key) localStorage.setItem(key, JSON.stringify(cart));
    }

    window.updateCartLink = function(){
      var count = document.getElementById('cartCount');
      var total = readCart().reduce(function(sum, item){ return sum + item.quantity; }, 0);
      if (count) {
        count.textContent = total;
        count.hidden = !window.OpenboxAuth || !window.OpenboxAuth.isLoggedIn() || total === 0;
      }
    };

    document.querySelectorAll('.buy-btn, .add-cart-btn').forEach(function(btn){
      btn.addEventListener('click', function(){
        var currentUser = window.OpenboxAuth && window.OpenboxAuth.getUser();
        if (currentUser && currentUser.account_role === 'admin') {
          showCartNotification('Admin accounts cannot use Buy or Add to cart.');
          return;
        }
        if (!window.OpenboxAuth || !window.OpenboxAuth.requireLogin('Please sign in to add items to your cart.')) {
          return;
        }
        var name = btn.getAttribute('data-product');
        var price = btn.getAttribute('data-price');
        var image = btn.closest('.spec-card').querySelector('.product-photo').getAttribute('src');
        var originalHTML = btn.innerHTML;
        cartLoadingText.textContent = btn.dataset.buyNow ? 'Checking it out…' : 'Adding product to cart…';
        setCartLoading(true);
        var cart = readCart();
        var existing = cart.find(function(item){ return item.name === name; });
        if (existing) existing.quantity += 1;
        else cart.push({ name: name, price: Number(price), image: image, quantity: 1 });
        writeCart(cart);
        updateCartLink();
        btn.innerHTML = '✓ Added';
        btn.disabled = true;
        setTimeout(function(){
          setCartLoading(false);
          if (btn.dataset.buyNow) {
            window.location.href = 'cart.php';
          } else {
            showCartNotification(name + ' added to your cart.');
            btn.innerHTML = originalHTML;
            btn.disabled = false;
          }
        }, 800);
      });
    });
  })();
  (function(){
    var filters = document.querySelectorAll('.shop-category-filter');
    var cards = document.querySelectorAll('.shop-catalog .spec-card[data-category]');
    var emptyMessage = document.getElementById('categoryEmpty');
    var searchInput = document.getElementById('shopSearch');
    var resultsMessage = document.getElementById('catalogResults');
    var activeCategory = 'all';
    function updateCatalog(){
      var terms = searchInput.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
      var visibleCount = 0;
      cards.forEach(function(card){
        var matchesCategory = activeCategory === 'all' || card.dataset.category === activeCategory;
        var searchableText = card.dataset.search.toLocaleLowerCase();
        var matchesSearch = terms.every(function(term){ return searchableText.indexOf(term) !== -1; });
        var visible = matchesCategory && matchesSearch;
        card.hidden = !visible;
        if (visible) visibleCount++;
      });
      emptyMessage.hidden = visibleCount > 0;
      resultsMessage.textContent = 'Showing ' + visibleCount + ' of ' + cards.length + ' products';
      if (visibleCount === 0) {
        if (terms.length && activeCategory !== 'all') {
          emptyMessage.textContent = 'No products match your search in this category.';
        } else if (terms.length) {
          emptyMessage.textContent = 'No products match your search.';
        } else {
          emptyMessage.textContent = 'No products found in this category.';
        }
      }
    }
    searchInput.addEventListener('input', updateCatalog);
    filters.forEach(function(filter){
      filter.addEventListener('click', function(){
        activeCategory = filter.dataset.category;
        filters.forEach(function(button){
          var selected = button === filter;
          button.classList.toggle('active', selected);
          button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
        updateCatalog();
      });
    });
    updateCatalog();
  })();
  document.querySelectorAll('.shop-product-visual img').forEach(function(image){
    var visual = image.closest('.shop-product-visual');
    function finishLoading(){ visual.classList.remove('is-loading'); }
    if (image.complete) {
      finishLoading();
    } else {
      image.addEventListener('load', finishLoading, { once:true });
      image.addEventListener('error', finishLoading, { once:true });
    }
  });
</script>

</body>
</html>
