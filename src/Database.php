<?php
declare(strict_types=1);

class Database
{
    private static ?PDO $instance = null;

    public static function get(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $dataDir = __DIR__ . '/../data';
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0755, true);
        }

        $pdo = new PDO('sqlite:' . $dataDir . '/susuerte.sqlite');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec(self::schema());

        self::$instance = $pdo;
        return $pdo;
    }

    private static function schema(): string
    {
        return <<<SQL
        CREATE TABLE IF NOT EXISTS usuarios (
            id        INTEGER PRIMARY KEY AUTOINCREMENT,
            nombre    TEXT    NOT NULL,
            saldo     REAL    NOT NULL DEFAULT 0 CHECK (saldo >= 0),
            creado_en TEXT    NOT NULL DEFAULT (datetime('now'))
        );

        CREATE TABLE IF NOT EXISTS tiquetes (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            usuario_id INTEGER NOT NULL,
            monto      REAL    NOT NULL CHECK (monto > 0),
            estado     TEXT    NOT NULL DEFAULT 'pendiente'
                               CHECK (estado IN ('ganador','perdedor','pendiente')),
            creado_en  TEXT    NOT NULL DEFAULT (datetime('now')),
            FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT
        );

        CREATE INDEX IF NOT EXISTS idx_tiquetes_usuario_id ON tiquetes(usuario_id);
        CREATE INDEX IF NOT EXISTS idx_tiquetes_estado      ON tiquetes(estado);

        CREATE TABLE IF NOT EXISTS idempotency_log (
            key_hash    TEXT    PRIMARY KEY,
            response    TEXT    NOT NULL,
            http_status INTEGER NOT NULL,
            creado_en   TEXT    NOT NULL DEFAULT (datetime('now'))
        );
        SQL;
    }
}