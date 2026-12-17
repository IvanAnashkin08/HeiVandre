<?php

ini_set('display_errors', '0');
ini_set('log_errors', '1');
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

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    $data = [];
}

try {

    if ($route === '/register' && $method === 'POST') {
        (new Controllers\AuthController())->register($data); exit;
    }
    if ($route === '/login' && $method === 'POST') {
        (new Controllers\AuthController())->login($data); exit;
    }
    if ($route === '/logout' && $method === 'POST') {
        (new Controllers\AuthController())->logout(); exit;
    }
    if ($route === '/me' && $method === 'GET') {
        (new Controllers\AuthController())->me(); exit;
    }
    if ($route === '/me' && $method === 'PUT') {
        (new Controllers\AuthController())->updateProfile($data); exit;
    }

   
    if ($route === '/categories' && $method === 'GET') {
        (new Controllers\CategoryController())->index(); exit;
    }
    if ($route === '/categories' && $method === 'POST') {
        (new Controllers\CategoryController())->store($data); exit;
    }
    if (preg_match('/^\/categories\/(\d+)$/', $route, $matches) && $method === 'DELETE') {
        (new Controllers\CategoryController())->destroy((int)$matches[1]); exit;
    }

    
    if ($route === '/products' && $method === 'GET') {
        (new Controllers\ProductController())->index($_GET); exit;
    }
    if ($route === '/products' && $method === 'POST') {
        (new Controllers\ProductController())->store($data); exit;
    }
    if (preg_match('/^\/products\/(\d+)$/', $route, $matches) && $method === 'GET') {
        (new Controllers\ProductController())->show((int)$matches[1]); exit;
    }
    if (preg_match('/^\/products\/(\d+)$/', $route, $matches) && $method === 'PUT') {
        (new Controllers\ProductController())->update((int)$matches[1], $data); exit;
    }
    if (preg_match('/^\/products\/(\d+)$/', $route, $matches) && $method === 'DELETE') {
        (new Controllers\ProductController())->delete((int)$matches[1]); exit;
    }
    if ($route === '/stocks' && $method === 'PATCH') {
        (new Controllers\ProductController())->updateStock($data); exit;
    }

    
    if ($route === '/orders' && $method === 'POST') {
        (new Controllers\OrderController())->create($data); exit;
    }
    if ($route === '/orders' && $method === 'GET') {
        (new Controllers\OrderController())->index(); exit;
    }
    if (preg_match('/^\/orders\/(\d+)$/', $route, $matches) && $method === 'GET') {
        (new Controllers\OrderController())->show((int)$matches[1]); exit;
    }
    if (preg_match('/^\/orders\/(\d+)\/cancel$/', $route, $matches) && $method === 'POST') {
        (new Controllers\OrderController())->cancel((int)$matches[1]); exit;
    }
    if (preg_match('/^\/orders\/(\d+)\/status$/', $route, $matches) && $method === 'PATCH') {
        (new Controllers\OrderController())->updateStatus((int)$matches[1], $data); exit;
    }

   
    if ($route === '/users' && $method === 'GET') {
        (new Controllers\UserController())->index(); exit;
    }
    if ($route === '/logs' && $method === 'GET') {
        (new Controllers\LogController())->index(); exit;
    }

    \Helpers\Response::error('Такого API метода не существует', 404);

} catch (\Throwable $e) {
    $code = $e->getCode();
    if ($code < 400 || $code > 599) {
        $code = 500;
    }
    error_log("[API ERROR] " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    \Helpers\Response::error($e->getMessage(), $code);
}