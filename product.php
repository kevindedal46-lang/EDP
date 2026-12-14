<?php
session_start();
require_once __DIR__ . '/Seller/product_data.php';

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$product = $productId ? getProduct($db, $productId) : null;

if (!$product) {
    http_response_code(404);
}

$specs = $product ? productSpecs($product) : [];
$productCategory = $product ? productCategory($product) : 'Electronics';
$images = json_decode($product['images_json'] ?? '[]', true);
$images = is_array($images) ? array_values(array_filter($images, 'is_string')) : [];
if ($product && !$images) {
    $images = [$product['image']];
}
$failurePoints = json_decode($product['failure_points_json'] ?? '[]', true);
$failurePoints = is_array($failurePoints) ? $failurePoints : [];
$teardownNotes = trim((string) ($product['teardown_notes'] ?? ''));
$ratingValue = $product['rating'] ?? null;
$rating = is_numeric($ratingValue) && (float) $ratingValue >= 0 && (float) $ratingValue <= 5 ? (float) $ratingValue : null;
$soldCount = (int) ($product['sold_count'] ?? 0);
$cartEmail = strtolower((string) ($_SESSION['user_email'] ?? ''));
$customerName = trim((string) ($_SESSION['user_name'] ?? ''));

function detailImageUrl(string $image): string
{
    return 'images/' . ltrim($image, '/');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $product ? htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') . ' — Openbox' : 'Product not found — Openbox'; ?></title>
<link rel="icon" type="image/png" href="images/favicon.png">
<link rel="stylesheet" href="FrontEnd/styles.css">
</head>
<body>
<nav class="top">
  <div class="wrap">
    <?php $storeNavBase = ''; $storeNavActive = 'shop'; require __DIR__ . '/FrontEnd/store-nav-links.php'; ?>
    <div class="auth">
      <a href="FrontEnd/cart.php" class="nav-cart" aria-label="View cart" title="View cart">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>
        <span id="cartCount">0</span>
      </a>
      <?php if (!empty($_SESSION['user_id'])): ?>
        <a href="FrontEnd/account.php" class="auth-trigger logged-in"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg><?php echo htmlspecialchars($customerName !== '' ? $customerName : 'My Account', ENT_QUOTES, 'UTF-8'); ?></a>
      <?php else: ?>
        <a href="FrontEnd/shop.php" class="auth-trigger"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>Sign In</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<main class="wrap product-detail-page">
  <?php if (!$product): ?>
    <section class="product-not-found">
      <span class="label">Catalog</span>
      <h1>Product not found.</h1>
      <p>This item may have been removed from the catalog.</p>
      <a class="buy-btn" href="FrontEnd/shop.php">Return to shop</a>
    </section>
  <?php else: ?>
    <a class="product-back-link" href="FrontEnd/shop.php">&larr; Back to shop</a>
    <section class="product-detail-hero">
      <div class="product-gallery">
        <div class="product-gallery-main">
          <img id="productMainImage" src="<?php echo htmlspecialchars(detailImageUrl($images[0]), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
      <?php if (count($images) > 1): ?>
        <div class="product-gallery-thumbnails" aria-label="Product images">
          <?php foreach ($images as $index => $image): ?>
            <button type="button" class="product-gallery-thumb<?php echo $index === 0 ? ' active' : ''; ?>" data-image-src="<?php echo htmlspecialchars(detailImageUrl($image), ENT_QUOTES, 'UTF-8'); ?>" aria-label="Show image <?php echo $index + 1; ?>">
              <img src="<?php echo htmlspecialchars(detailImageUrl($image), ENT_QUOTES, 'UTF-8'); ?>" alt="">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      </div>
      <div class="product-purchase-panel">
        <div class="product-tags">
          <span class="product-category-tag"><?php echo htmlspecialchars($productCategory, ENT_QUOTES, 'UTF-8'); ?></span>
          <span class="product-stock-tag<?php echo (int) $product['stock'] > 0 ? ' in-stock' : ' out-of-stock'; ?>"><?php echo (int) $product['stock'] > 0 ? 'In stock' : 'Out of stock'; ?></span>
        </div>
        <h1><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
        <div class="product-metrics">
          <span><?php echo $rating !== null ? number_format($rating, 1) . ' / 5 rating' : 'Not rated yet'; ?></span>
          <span><?php echo number_format($soldCount); ?> sold</span>
        </div>
        <p class="product-detail-price">$<?php echo number_format((float) $product['price'], 2); ?></p>
        <div class="product-quantity">
          <label for="productQuantity">Quantity</label>
          <div class="quantity-stepper">
            <button type="button" id="decreaseQuantity" aria-label="Decrease quantity"<?php echo (int) $product['stock'] < 1 ? ' disabled' : ''; ?>>&minus;</button>
            <input id="productQuantity" type="number" value="1" min="1" max="<?php echo (int) $product['stock']; ?>" inputmode="numeric" aria-label="Quantity"<?php echo (int) $product['stock'] < 1 ? ' disabled' : ''; ?>>
            <button type="button" id="increaseQuantity" aria-label="Increase quantity"<?php echo (int) $product['stock'] < 1 ? ' disabled' : ''; ?>>+</button>
          </div>
        </div>
        <div class="product-actions">
          <button type="button" class="buy-btn product-add-button" data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" data-price="<?php echo htmlspecialchars((string) $product['price'], ENT_QUOTES, 'UTF-8'); ?>" data-image="<?php echo htmlspecialchars('../' . detailImageUrl($images[0]), ENT_QUOTES, 'UTF-8'); ?>" data-email="<?php echo htmlspecialchars($cartEmail, ENT_QUOTES, 'UTF-8'); ?>" data-stock="<?php echo (int) $product['stock']; ?>"<?php echo (int) $product['stock'] < 1 ? ' disabled' : ''; ?>>Add to Cart</button>
          <button type="button" class="buy-btn product-add-button product-buy-now" data-buy-now="true" data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" data-price="<?php echo htmlspecialchars((string) $product['price'], ENT_QUOTES, 'UTF-8'); ?>" data-image="<?php echo htmlspecialchars('../' . detailImageUrl($images[0]), ENT_QUOTES, 'UTF-8'); ?>" data-email="<?php echo htmlspecialchars($cartEmail, ENT_QUOTES, 'UTF-8'); ?>" data-stock="<?php echo (int) $product['stock']; ?>"<?php echo (int) $product['stock'] < 1 ? ' disabled' : ''; ?>>Buy Now</button>
        </div>
        <p class="product-cart-message" id="productCartMessage" role="status" aria-live="polite"></p>
      </div>
    </section>

    <section class="product-detail-section">
      <div class="product-detail-section-heading">
        <span class="label">Published specifications</span>
        <h2>What is inside.</h2>
      </div>
      <?php if ($specs): ?>
        <dl class="product-spec-list">
          <?php foreach ($specs as $label => $value): ?>
            <div><dt><?php echo htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8'); ?></dt><dd><?php echo htmlspecialchars(is_scalar($value) ? (string) $value : json_encode($value), ENT_QUOTES, 'UTF-8'); ?></dd></div>
          <?php endforeach; ?>
        </dl>
      <?php else: ?>
        <p class="product-empty-detail">No specifications have been published yet.</p>
      <?php endif; ?>
    </section>

    <section class="product-detail-section product-long-description">
      <span class="label">Product overview</span>
      <h2>Full description.</h2>
      <div class="product-teardown-notes"><?php echo nl2br(htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8')); ?></div>
    </section>

    <section class="product-detail-section product-research-grid">
      <div>
        <span class="label">Testing notes</span>
        <h2>Failure points.</h2>
        <?php if ($failurePoints): ?>
          <ul class="product-detail-list">
            <?php foreach ($failurePoints as $point): ?>
              <li><?php echo htmlspecialchars(is_scalar($point) ? (string) $point : json_encode($point), ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="product-empty-detail">No failure points have been published yet.</p>
        <?php endif; ?>
      </div>
      <div>
        <span class="label">Bench record</span>
        <h2>Teardown &amp; exploded-view notes.</h2>
        <div class="product-teardown-notes"><?php echo $teardownNotes !== '' ? nl2br(htmlspecialchars($teardownNotes, ENT_QUOTES, 'UTF-8')) : '<p class="product-empty-detail">No teardown notes have been published yet.</p>'; ?></div>
      </div>
    </section>
  <?php endif; ?>
</main>

<div class="shop-footer-divider" aria-hidden="true"></div>

<footer>
  <div class="wrap footer-grid">
    <div class="logo"><img class="mark" src="images/logo.png" alt=""> OPENBOX</div>
    <div class="footer-cols">
      <div class="footer-col">
        <h4>Shop</h4>
        <a href="FrontEnd/shop.php">Catalog</a>
        <a href="index.php#process">Shipping</a>
        <a href="index.php#contact">Support</a>
      </div>
      <div class="footer-col">
        <h4>Company</h4>
        <a href="index.php#about">About</a>
        <a href="FrontEnd/shop.php">Teardown Notes</a>
        <a href="index.php#contact">Contact</a>
        <a href="index.php#admin-login" class="seller-portal-link">Admin Portal</a>
      </div>
      <div class="footer-col">
        <h4>Support</h4>
        <a href="index.php#contact">Warranty</a>
        <a href="index.php#process">Repair Guides</a>
        <a href="index.php#contact">FAQ</a>
      </div>
    </div>
  </div>
  <div class="wrap footer-bottom">
    <span>© 2026 Openbox Goods Co.</span>
    <span>Every spec sheet, published. No exceptions.</span>
  </div>
</footer>

<script>
  (function(){
    var cartCount = document.getElementById('cartCount');
    var cartEmail = <?php echo json_encode($cartEmail); ?>;
    if (!cartCount || !cartEmail) return;
    try {
      var cart = JSON.parse(localStorage.getItem('openbox-cart-' + cartEmail) || '[]');
      cartCount.textContent = cart.reduce(function(total, item){ return total + Number(item.quantity || 0); }, 0);
    } catch (error) {
      cartCount.textContent = '0';
    }
    window.updateProductCartCount = function(cart){
      cartCount.textContent = cart.reduce(function(total, item){ return total + Number(item.quantity || 0); }, 0);
    };
  })();
</script>

<?php if ($product): ?>
<script>
  var quantityInput = document.getElementById('productQuantity');
  var quantityMaximum = Number(quantityInput.max) || 1;
  function clampProductQuantity(){
    var quantity = Number.parseInt(quantityInput.value, 10);
    quantityInput.value = Math.max(1, Math.min(quantity || 1, quantityMaximum));
  }
  document.getElementById('decreaseQuantity').addEventListener('click', function(){
    quantityInput.value = Math.max(1, Number(quantityInput.value) - 1);
  });
  document.getElementById('increaseQuantity').addEventListener('click', function(){
    quantityInput.value = Math.min(quantityMaximum, Number(quantityInput.value) + 1);
  });
  quantityInput.addEventListener('change', clampProductQuantity);

  var productGalleryButtons = document.querySelectorAll('.product-gallery-thumb');
  productGalleryButtons.forEach(function(button){
    button.addEventListener('click', function(){
      document.getElementById('productMainImage').src = button.dataset.imageSrc;
      productGalleryButtons.forEach(function(item){ item.classList.toggle('active', item === button); });
    });
  });

  function showToast(message, type) {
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

  document.querySelectorAll('.product-add-button').forEach(function(addButton){
    addButton.addEventListener('click', function(){
      if (<?php echo json_encode(strtolower((string) ($_SESSION['account_role'] ?? '')) === 'admin'); ?>) {
        showToast('Admin accounts cannot use Buy or Add to cart.', 'warning');
        return;
      }
      if (!addButton.dataset.email) {
        showToast('Sign in from the shop before adding items to your cart.', 'warning');
        return;
      }
      var cartKey = 'openbox-cart-' + addButton.dataset.email;
      clampProductQuantity();
      var requestedQuantity = Number(quantityInput.value);
      var stockLimit = Number(addButton.dataset.stock);
      var cart;
      try { cart = JSON.parse(localStorage.getItem(cartKey) || '[]'); }
      catch (error) { cart = []; }
      var item = cart.find(function(entry){ return entry.name === addButton.dataset.name; });
      if (item) item.quantity = Math.min(stockLimit, item.quantity + requestedQuantity);
      else cart.push({ name: addButton.dataset.name, price: Number(addButton.dataset.price), image: addButton.dataset.image, quantity: requestedQuantity });
      localStorage.setItem(cartKey, JSON.stringify(cart));
      if (window.updateProductCartCount) window.updateProductCartCount(cart);
      if (addButton.dataset.buyNow) {
        showToast('Redirecting to cart…', 'info');
        window.location.href = 'FrontEnd/cart.php';
        return;
      }
      showToast(addButton.dataset.name + ' added to your cart.', 'success');
    });
  });
</script>
<?php endif; ?>
</body>
</html>