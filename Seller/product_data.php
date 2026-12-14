<?php
require_once __DIR__ . '/../BackEnd-Auth/db.php';

function getProducts(PDO $db): array
{
    return $db->query('SELECT id, name, description, price, stock, image, specs_json FROM products ORDER BY id')->fetchAll();
}

function getProduct(PDO $db, int $id): ?array
{
    $statement = $db->prepare('SELECT id, name, description, price, stock, image, images_json, specs_json, failure_points_json, teardown_notes, rating, sold_count FROM products WHERE id = ?');
    $statement->execute([$id]);
    $product = $statement->fetch();
    return $product ?: null;
}

function productSpecs(array $product): array
{
    $specs = json_decode($product['specs_json'] ?? '{}', true);
    return is_array($specs) ? $specs : [];
}

function productCategory(array $product): string
{
    $specs = productSpecs($product);
    if (isset($specs['Category']) && is_scalar($specs['Category'])) {
        $category = trim((string) $specs['Category']);
        if ($category !== '') {
            return $category;
        }
    }

    $details = strtolower(implode(' ', [
        (string) ($product['name'] ?? ''),
        (string) ($product['description'] ?? ''),
        implode(' ', array_map('strval', $specs)),
    ]));
    $nameAndType = strtolower(implode(' ', [
        (string) ($product['name'] ?? ''),
        (string) ($specs['Type'] ?? ''),
    ]));
    if (preg_match('/\b(airpods|earbuds|earphones|headphones|headset|buds)\b/', $nameAndType)
        || strpos($nameAndType, 'wf-') !== false) {
        return 'Audio';
    }
    if (strpos($details, 'nest mini') !== false || strpos($details, 'smart home') !== false) {
        return 'Smart Home';
    }
    if (preg_match('/\b(camera|cameras)\b/', $details)) {
        return 'Cameras';
    }
    if (strpos($details, 'projector') !== false) {
        return 'Projectors';
    }
    if (preg_match('/\b(charger|charging|power bank)\b/', $nameAndType)) {
        return 'Power & Charging';
    }
    if (preg_match('/\b(watch|ring)\b/', $nameAndType)) {
        return 'Wearables';
    }
    if (preg_match('/\b(airpods|earbuds|earphones|headphones|headset|buds)\b/', $details)
        || strpos($details, 'wf-') !== false) {
        return 'Audio';
    }
    if (preg_match('/\b(keyboard|dock)\b/', $details)) {
        return 'Computer Accessories';
    }
    if (preg_match('/\b(laptop|notebook|ipad|tablet|computer)\b/', $details)
        || strpos(strtolower((string) ($product['name'] ?? '')), 'lumen 14') !== false) {
        return 'Computers & Tablets';
    }

    return 'Electronics';
}

function productImagePath(string $image): string
{
    return '../images/' . ltrim($image, '/');
}
