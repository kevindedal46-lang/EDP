<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../BackEnd-Auth/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../index.php#admin-login');
    exit;
}

$adminStatement = $db->prepare(
    'SELECT first_name, last_name, account_role, account_status
     FROM users WHERE id = ? LIMIT 1'
);
$adminStatement->execute([(int) $_SESSION['user_id']]);
$adminUser = $adminStatement->fetch();
if (!$adminUser || $adminUser['account_role'] !== 'admin' || $adminUser['account_status'] !== 'active') {
    $_SESSION = [];
    session_destroy();
    header('Location: ../index.php#admin-login');
    exit;
}

$adminName = trim($adminUser['first_name'] . ' ' . $adminUser['last_name']);
if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

const ADMIN_LOW_STOCK_THRESHOLD = 3;

function adminNav(string $active): void
{
    global $adminName;

    $links = [
        'dashboard' => ['Dashboard', 'admin.php', '<rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect>'],
        'products' => ['Products', 'products.php', '<path d="M4 7h16M6 3h12l2 4v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7l2-4Z"></path><path d="M9 11h6"></path>'],
        'inventory' => ['Inventory', 'inventory.php', '<path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z"></path><path d="m4 7.5 8 4.5 8-4.5M12 12v9"></path>'],
        'orders' => ['Orders', 'orders.php', '<path d="M6 3h12v18H6z"></path><path d="M9 7h6M9 11h6M9 15h4"></path>'],
        'customers' => ['Customers', 'customers.php', '<circle cx="9" cy="8" r="3"></circle><circle cx="17" cy="10" r="2"></circle><path d="M3 20c0-4 2.7-7 6-7s6 3 6 7M15 15c3 0 5 2 5 5"></path>'],
    ];

    echo '<nav class="seller-page-nav" aria-label="Admin">';
    echo '<div class="seller-page-brand">';
    echo '<img class="admin-nav-logo" src="../images/logo.png" alt="Openbox">';
    echo '<span>OPENBOX ADMIN</span>';
    echo '</div>';
    echo '<div class="seller-page-links">';
    foreach ($links as $key => $link) {
        $ariaCurrent = $key === $active ? ' aria-current="page"' : '';
        $activeClass = $key === $active ? ' class="active"' : '';
        echo '<a' . $activeClass . $ariaCurrent . ' href="' . adminHtml($link[1]) . '">';
        echo '<svg class="admin-nav-link-icon" viewBox="0 0 24 24" aria-hidden="true">' . $link[2] . '</svg>';
        echo '<span>' . adminHtml($link[0]) . '</span>';
        echo '</a>';
    }
    echo '<a href="../index.php"><svg class="admin-nav-link-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"></path><path d="M5 9v11h14V9M9 20v-6h6v6"></path></svg><span>View store</span></a>';
    echo '</div>';
    echo '<div class="seller-page-meta"><strong>' . adminHtml($adminName) . '</strong><a href="../BackEnd-Auth/logout.php"><svg class="admin-nav-link-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5v16h5M14 8l4 4-4 4M18 12H9"></path></svg><span>Log out</span></a></div>';
    echo '</nav>';
}

function adminCurrencySymbol(string $currency): string
{
    return strtoupper(trim($currency)) === 'PHP' ? '₱' : '$';
}

function adminHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
