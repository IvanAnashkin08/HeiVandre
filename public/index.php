<?php
session_start();
require_once __DIR__ . '/../src/config/database.php';
$pdo = null;




$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);


$page = trim($uri, '/');

$page = preg_replace('/^public\//', '', $page);

$page = preg_replace('/\.php$/', '', $page);


if ($page === '' || $page === 'index') {
    $page = 'index';
}

$routes = [
    'index', 'catalog', 'product', 'cart', 'checkout', 'confirm',
    'login', 'register', 'account', 'admin', 'about', 'contacts',
    'paymentConditions', 'policy'
];


if (!in_array($page, $routes, true)) {
    http_response_code(404);
    echo "<h1>404 — Страница не найдена</h1>";
    exit;
}

if ($page === 'catalog' || $page === 'index') {
    try {
        $pdo = getPDO();
    } catch (Throwable $e) {
        $pdo = null;
    }
}

if ($page === 'admin' && (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo "<h1>403 — Доступ запрещен</h1>";
    exit;
}


if (($page === 'catalog' || $page === 'index') && $pdo)  {
    $categories = $pdo->query("SELECT * FROM categories")->fetchAll();
    
    $products = $pdo->query("
        SELECT 
            p.id, 
            p.title, 
            p.description, 
            c.name AS category_name,
            MIN(pv.price) AS price,
            SUM(s.quantity - s.reserved) AS available_stock
        FROM products p
        JOIN categories c ON p.category_id = c.id
        JOIN product_variants pv ON p.id = pv.product_id
        JOIN stocks s ON pv.id = s.variant_id
        GROUP BY p.id
    ")->fetchAll();
}


require __DIR__ . "/../src/templates/{$page}.php";
