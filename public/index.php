<?php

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

require __DIR__ . "/../src/templates/{$page}.php";