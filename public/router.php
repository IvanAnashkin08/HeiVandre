<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);


if (strpos($uri, '/api') === 0) {
    require __DIR__ . '/api/index.php';
    return true;
}


if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false;
}

require __DIR__ . '/index.php';
return true;