<?php
require_once __DIR__ . '/seller_data.php';
$editing = isset($_GET['edit']) ? getProduct($db, (int) $_GET['edit']) : null;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['admin_csrf_token'], $token)) {
        http_response_code(403);
        $error = 'Your admin session expired. Refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'delete') {
            $statement = $db->prepare('DELETE FROM products WHERE id = ?');
            $statement->execute([(int) ($_POST['id'] ?? 0)]);
            header('Location: ../Admin/products.php?message=Product+removed'); exit;
        }
        $name = trim($_POST['name'] ?? ''); $description = trim($_POST['description'] ?? '');
        $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT); $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
        $image = basename(trim($_POST['image'] ?? '')); $specs = [];
        foreach (preg_split('/\r?\n/', trim($_POST['specs'] ?? '')) as $line) {
            if (strpos($line, ':') !== false) { [$label, $value] = array_map('trim', explode(':', $line, 2)); if ($label !== '' && $value !== '') $specs[$label] = $value; }
        }
        if ($name === '' || $description === '' || $price === false || $price < 0 || $stock === false || $stock < 0 || $image === '') {
            $error = 'Complete every field with valid values.';
        } else {
            if (!empty($_POST['id'])) { $statement = $db->prepare('UPDATE products SET name=?, description=?, price=?, stock=?, image=?, specs_json=? WHERE id=?'); $statement->execute([$name, $description, $price, $stock, $image, json_encode($specs), (int) $_POST['id']]); }
            else { $statement = $db->prepare('INSERT INTO products (name, description, price, stock, image, specs_json) VALUES (?, ?, ?, ?, ?, ?)'); $statement->execute([$name, $description, $price, $stock, $image, json_encode($specs)]); }
            header('Location: ../Admin/products.php?message=Product+saved'); exit;
        }
    }
}
$products = getProducts($db); $message = $_GET['message'] ?? '';
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Openbox Admin - Products</title><link rel="icon" type="image/png" href="../images/favicon.png"><link rel="stylesheet" href="../FrontEnd/styles.css"><link rel="stylesheet" href="../Seller/seller_page.css"><link rel="stylesheet" href="../Seller/seller_crud.css"><link rel="stylesheet" href="../Admin/admin.css"></head><body>
<?php adminNav('products'); ?>
<main class="seller-page-main"><span class="seller-page-kicker">Admin workspace / Products</span><h1 class="seller-page-title">Store catalog.</h1><p class="seller-page-subtitle">Add, edit, or remove products shown in the public store.</p><?php if ($message): ?><p class="seller-page-notice"><?php echo h($message); ?></p><?php endif; ?><?php if ($error): ?><p class="seller-page-error"><?php echo h($error); ?></p><?php endif; ?>
<section class="seller-page-panel seller-form-panel"><div class="seller-page-panel-head"><h2><?php echo $editing ? 'Edit product' : 'Add product'; ?></h2><span>Catalog record</span></div><form method="post" class="seller-product-form"><input type="hidden" name="csrf_token" value="<?php echo h($_SESSION['admin_csrf_token']); ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?php echo (int) ($editing['id'] ?? 0); ?>"><label>Name<input name="name" required value="<?php echo h($editing['name'] ?? ''); ?>"></label><label>Price<input type="number" name="price" min="0" step="0.01" required value="<?php echo h($editing['price'] ?? ''); ?>"></label><label>Stock<input type="number" name="stock" min="0" required value="<?php echo (int) ($editing['stock'] ?? 0); ?>"></label><label>Image filename<input name="image" required placeholder="product.webp" value="<?php echo h($editing['image'] ?? ''); ?>"></label><label class="wide">Description<textarea name="description" required><?php echo h($editing['description'] ?? ''); ?></textarea></label><label class="wide">Specs <small>One per line: Category: Audio, Brand: Apple</small><textarea name="specs" placeholder="Category: Audio&#10;Brand: Apple&#10;Battery: All day"><?php echo h($editing ? implode("\n", array_map(fn($key, $value) => "$key: $value", array_keys(productSpecs($editing)), productSpecs($editing))) : ''); ?></textarea></label><div class="seller-form-actions"><button class="seller-page-button primary" type="submit">Save product</button><?php if ($editing): ?><a class="seller-page-button" href="../Admin/products.php">Cancel</a><?php endif; ?></div></form></section>
<section class="seller-page-panel"><div class="seller-page-panel-head"><h2>Published products</h2><span><?php echo count($products); ?> units</span></div><div class="seller-page-list"><?php foreach ($products as $product): ?><article class="seller-page-item"><img src="<?php echo h(productImagePath($product['image'])); ?>" alt=""><div><strong><?php echo h($product['name']); ?></strong><small>$<?php echo number_format((float) $product['price'], 2); ?> · <?php echo (int) $product['stock']; ?> units available</small></div><div class="seller-page-actions"><a class="seller-page-action" href="../Admin/products.php?edit=<?php echo (int) $product['id']; ?>">Edit</a><form method="post" onsubmit="return confirm('Remove this product?');"><input type="hidden" name="csrf_token" value="<?php echo h($_SESSION['admin_csrf_token']); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int) $product['id']; ?>"><button class="seller-page-action danger" type="submit">Remove</button></form></div></article><?php endforeach; ?></div></section></main></body></html>
