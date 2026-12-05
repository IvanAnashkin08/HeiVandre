<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);
require_once __DIR__ . '/../../vendor/autoload.php';


spl_autoload_register(function ($class) {
    
    $file = __DIR__ . '/../../src/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});


$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->safeLoad();


$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);


$route = str_replace('/api', '', $uri);
$route = rtrim($route, '/'); 
if ($route === '') $route = '/';


$data = json_decode(file_get_contents('php://input'), true) ?? [];



if ($route === '/register' && $method === 'POST') {
    $controller = new Controllers\AuthController();
    $controller->register($data); 
    exit;
}

if ($route === '/login' && $method === 'POST') {
    $controller = new Controllers\AuthController();
    $controller->login($data);
    exit;
}

if ($route === '/logout' && $method === 'POST') {
    $controller = new Controllers\AuthController();
    $controller->logout();
    exit;
}


if ($route === '/categories' && $method === 'GET') {
    $controller = new Controllers\CategoryController();
    $controller->index();
    exit;
}

if ($route === '/products' && $method === 'GET') {
    $controller = new Controllers\ProductController();
    $controller->index($_GET); 
    exit;
}

if (preg_match('/^\/products\/(\d+)$/', $route, $matches) && $method === 'GET') {
    $controller = new Controllers\ProductController();
    $controller->show((int)$matches[1]); 
    exit;
}
if ($route === '/orders' && $method === 'POST') {
    $controller = new Controllers\OrderController();
    $controller->create($data);
    exit;
}

if (preg_match('/^\/orders\/(\d+)\/cancel$/', $route, $matches) && $method === 'POST') {
    $controller = new Controllers\OrderController();
    $controller->cancel((int)$matches[1]);
    exit;
}

if ($route === '/orders' && $method === 'GET') {
    $controller = new Controllers\OrderController();
    $controller->index();
    exit;
}

if (preg_match('/^\/orders\/(\d+)\/status$/', $route, $matches) && $method === 'PATCH') {
    $controller = new Controllers\OrderController();
    $controller->updateStatus((int)$matches[1], $data);
    exit;
}

if ($route === '/categories' && $method === 'POST') {
    (new Controllers\CategoryController())->store($data); exit;
}
if (preg_match('/^\/categories\/(\d+)$/', $route, $matches) && $method === 'DELETE') {
    (new Controllers\CategoryController())->destroy((int)$matches[1]); exit;
}


if ($route === '/products' && $method === 'POST') {
    (new Controllers\ProductController())->store($data); exit;
}
if ($route === '/stocks' && $method === 'PATCH') {
    (new Controllers\ProductController())->updateStock($data); exit;
}
Helpers\Response::error('Такого API метода не существует', 404);