<?php
declare(strict_types=1);

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

if ($uri === '/' || $uri === '/index.html') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    exit;
}

if ($uri === '/api/usuarios' && $method === 'GET') {
    require __DIR__ . '/src/handlers/usuarios_get.php';
    exit;
}

if ($uri === '/api/tiquetes' && $method === 'POST') {
    require __DIR__ . '/src/handlers/tiquetes_post.php';
    exit;
}

if (preg_match('#^/api/usuarios/(\d+)/tiquetes$#', $uri, $m) && $method === 'GET') {
    $userId = (int)$m[1];
    require __DIR__ . '/src/handlers/usuarios_tiquetes_get.php';
    exit;
}

header('Content-Type: application/json');
http_response_code(404);
echo json_encode(['error' => 'Ruta no encontrada']);
