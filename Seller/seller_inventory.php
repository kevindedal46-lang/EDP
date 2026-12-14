<?php
require_once __DIR__ . '/seller_data.php';
$message = $_GET['message'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'stock') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['admin_csrf_token'], $token)) {
        http_response_code(403);
        $message = 'Your admin session expired. Refresh the page and try again.';
    } else {
        $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
        if ($stock !== false && $stock >= 0) {
            $statement = $db->prepare('UPDATE products SET stock = ? WHERE id = ?');
            $statement->execute([$stock, (int) $_POST['id']]);
            header('Location: ../Admin/inventory.php?message=Stock+updated'); exit;
        }
        http_response_code(400);
        $message = 'Enter a valid stock quantity.';
    }
}
$products = getProducts($db);
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Openbox Admin - Inventory</title><link rel="icon" type="image/png" href="../images/favicon.png"><link rel="stylesheet" href="../FrontEnd/styles.css"><link rel="stylesheet" href="../Seller/seller_page.css"><link rel="stylesheet" href="../Seller/seller_crud.css"><link rel="stylesheet" href="../Admin/admin.css"></head><body>
<?php adminNav('inventory'); ?>
<main class="seller-page-main"><span class="seller-page-kicker">Admin workspace / Inventory</span><h1 class="seller-page-title">Stock, in focus.</h1><p class="seller-page-subtitle">Adjust available units for every product in the public store.</p><?php if ($message): ?><p class="seller-page-notice"><?php echo h($message); ?></p><?php endif; ?><section class="seller-page-panel"><div class="seller-page-panel-head"><h2>Current stock levels</h2><span><?php echo count($products); ?> products</span></div><div class="seller-page-list"><?php foreach ($products as $product): ?><article class="seller-page-item"><img src="<?php echo h(productImagePath($product['image'])); ?>" alt=""><div><strong><?php echo h($product['name']); ?></strong><small><?php echo (int) $product['stock']; ?> units remaining</small></div><form method="post" class="stock-form"><input type="hidden" name="csrf_token" value="<?php echo h($_SESSION['admin_csrf_token']); ?>"><input type="hidden" name="action" value="stock"><input type="hidden" name="id" value="<?php echo (int) $product['id']; ?>"><input type="number" name="stock" min="0" required value="<?php echo (int) $product['stock']; ?>"><button class="seller-page-action" type="submit">Update stock</button></form></article><?php endforeach; ?></div></section></main></body></html>
