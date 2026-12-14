<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$storeNavBase = isset($storeNavBase) ? $storeNavBase : '';
$storeNavActive = isset($storeNavActive) ? $storeNavActive : '';
$storeNavLinks = [
    'home' => [
        'url' => $storeNavBase . 'index.php',
        'label' => 'Home',
        'icon' => '<path d="m3 10 9-7 9 7"/><path d="M5 9v11h14V9"/><path d="M9 20v-6h6"/>',
    ],
    'shop' => [
        'url' => $storeNavBase . 'FrontEnd/shop.php',
        'label' => 'Shop',
        'icon' => '<path d="M4 9h16l-1 11H5L4 9Z"/><path d="M8 9a4 4 0 0 1 8 0"/>',
    ],
    'shipping' => [
        'url' => $storeNavBase . 'index.php#process',
        'label' => 'Shipping',
        'icon' => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
    ],
    'contact' => [
        'url' => $storeNavBase . 'index.php#contact',
        'label' => 'Contact',
        'icon' => '<path d="M4 5h16v11H8l-4 4V5Z"/><path d="M8 9h8M8 12h5"/>',
    ],
];

if (isset($_SESSION['account_role']) && $_SESSION['account_role'] === 'admin') {
    $storeNavLinks['admin'] = [
        'url' => $storeNavBase . 'Admin/admin.php',
        'label' => 'Admin Dashboard',
        'icon' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    ];
}
?>
<a href="<?php echo htmlspecialchars($storeNavBase . 'index.php', ENT_QUOTES, 'UTF-8'); ?>" class="logo" style="text-decoration:none;color:inherit;"><img class="mark" src="<?php echo htmlspecialchars($storeNavBase . 'images/logo.png', ENT_QUOTES, 'UTF-8'); ?>" alt="" width="260" height="285">OPENBOX</a>
<?php if ($storeNavBase !== ''): ?>
<button class="mobile-menu-toggle" id="mobileMenuToggle" type="button" aria-label="Open navigation menu" aria-controls="primaryNavLinks" aria-expanded="false">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
</button>
<?php endif; ?>
<div class="navlinks" id="primaryNavLinks">
  <?php foreach ($storeNavLinks as $key => $link): ?>
    <a href="<?php echo htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $storeNavActive === $key ? ' class="active" aria-current="page"' : ''; ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $link['icon']; ?></svg><?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?></a>
  <?php endforeach; ?>
</div>
<?php if ($storeNavBase !== ''): ?>
<script>
(function(){
  var menuToggle = document.getElementById('mobileMenuToggle');
  var navLinks = document.getElementById('primaryNavLinks');
  var navigation = menuToggle.closest('nav');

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
</script>
<?php endif; ?>
