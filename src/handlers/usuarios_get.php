<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';

header('Content-Type: application/json');

try {
    $db       = Database::get();
    $usuarios = $db->query('SELECT id, nombre, saldo FROM usuarios ORDER BY id')->fetchAll();
    http_response_code(200);
    echo json_encode($usuarios);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error inesperado del servidor']);
}
