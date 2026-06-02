<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';
// $userId es inyectado por el router (index.php)

header('Content-Type: application/json');

try {
    $db = Database::get();

    $stmt = $db->prepare('SELECT id FROM usuarios WHERE id = ?');
    $stmt->execute([$userId]);

    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Usuario no existe']);
        exit;
    }

    $stmt = $db->prepare(
        'SELECT id, usuario_id, monto, estado, creado_en
         FROM tiquetes
         WHERE usuario_id = ?
         ORDER BY creado_en DESC'
    );
    $stmt->execute([$userId]);
    $tiquetes = $stmt->fetchAll();

    http_response_code(200);
    echo json_encode($tiquetes);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error inesperado del servidor']);
}
