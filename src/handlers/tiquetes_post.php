<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';

header('Content-Type: application/json');

// Parte 6, soporte de Idempotency-Key para evitar duplicados en reintentos
$idempotencyKey = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null;
$keyHash        = $idempotencyKey ? hash('sha256', $idempotencyKey) : null;

function jsonRespond(int $status, array $payload, ?string $keyHash = null): void
{
    $body = json_encode($payload);
    if ($keyHash !== null) {
        try {
            $db   = Database::get();
            $stmt = $db->prepare(
                'INSERT OR IGNORE INTO idempotency_log (key_hash, response, http_status) VALUES (?, ?, ?)'
            );
            $stmt->execute([$keyHash, $body, $status]);
        } catch (Throwable) {}
    }
    http_response_code($status);
    echo $body;
}

// verificar cache antes de procesar
if ($keyHash !== null) {
    try {
        $db   = Database::get();
        $stmt = $db->prepare('SELECT response, http_status FROM idempotency_log WHERE key_hash = ?');
        $stmt->execute([$keyHash]);
        $cached = $stmt->fetch();
        if ($cached) {
            http_response_code($cached['http_status']);
            echo $cached['response'];
            exit;
        }
    } catch (Throwable) {}
}

// Parsear y validar el cuerpo JSON
$raw  = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);

if (!is_array($data) || !array_key_exists('usuario_id', $data) || !array_key_exists('monto', $data)) {
    jsonRespond(400, ['error' => 'JSON inválido o campos faltantes'], $keyHash);
    exit;
}

$usuarioId = filter_var($data['usuario_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$monto     = filter_var($data['monto'], FILTER_VALIDATE_FLOAT);

if ($usuarioId === false || $monto === false || $monto <= 0) {
    jsonRespond(400, ['error' => 'usuario_id debe ser entero positivo y monto debe ser mayor a 0'], $keyHash);
    exit;
}

// Crear tiquete dentro de una transaccion
try {
    $db = Database::get();
    $db->beginTransaction();

    $stmt = $db->prepare('SELECT id, saldo FROM usuarios WHERE id = ?');
    $stmt->execute([$usuarioId]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        $db->rollBack();
        jsonRespond(404, ['error' => 'Usuario no existe'], $keyHash);
        exit;
    }

    if ((float)$usuario['saldo'] < $monto) {
        $db->rollBack();
        jsonRespond(422, ['error' => 'Saldo insuficiente'], $keyHash);
        exit;
    }

    $stmt = $db->prepare('UPDATE usuarios SET saldo = saldo - ? WHERE id = ?');
    $stmt->execute([$monto, $usuarioId]);

    $stmt = $db->prepare("INSERT INTO tiquetes (usuario_id, monto, estado) VALUES (?, ?, 'pendiente')");
    $stmt->execute([$usuarioId, $monto]);

    $tiqueteId = (int)$db->lastInsertId();
    $db->commit();

    jsonRespond(201, [
        'id'         => $tiqueteId,
        'usuario_id' => (int)$usuarioId,
        'monto'      => $monto,
        'estado'     => 'pendiente',
        'creado_en'  => date('Y-m-d H:i:s'),
    ], $keyHash);

} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    jsonRespond(500, ['error' => 'Error inesperado del servidor']);
}
