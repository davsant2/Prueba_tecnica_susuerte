<?php
declare(strict_types=1);

require_once __DIR__ . '/src/Database.php';

$db = Database::get();

$count = (int)$db->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
if ($count > 0) {
    echo "Ya existen datos en la base de datos. Seed omitido.\n";
    exit(0);
}

$db->exec("INSERT INTO usuarios (nombre, saldo) VALUES
    ('Juan Pérez',    50000),
    ('María García',  15000),
    ('Carlos López',      0)
");

echo "Seed completado: 3 usuarios creados.\n";
echo "  - Juan Pérez    (saldo: \$50.000)\n";
echo "  - María García  (saldo: \$15.000)\n";
echo "  - Carlos López  (saldo: \$0 — para probar saldo insuficiente)\n";
