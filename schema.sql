-- Crear tablas con claves foraneas e indices


CREATE TABLE IF NOT EXISTS usuarios (
    id        INTEGER      PRIMARY KEY AUTOINCREMENT,
    nombre    VARCHAR(100) NOT NULL,
    saldo     DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (saldo >= 0),
    creado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE IF NOT EXISTS tiquetes (
    id         INTEGER       PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER       NOT NULL,
    monto      DECIMAL(12,2) NOT NULL CHECK (monto > 0),
    estado     VARCHAR(10)   NOT NULL DEFAULT 'pendiente'
                             CHECK (estado IN ('ganador','perdedor','pendiente')),
    creado_en  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT
);

-- indice para joins y filtros por usuario
CREATE INDEX IF NOT EXISTS idx_tiquetes_usuario_id ON tiquetes(usuario_id);
-- indice para filtrar por estado (ganador, perdedor, pendiente)
CREATE INDEX IF NOT EXISTS idx_tiquetes_estado ON tiquetes(estado);

-- 3 usuarios con mayor monto total en tiquetes ganadores


SELECT
    u.nombre,
    SUM(t.monto) AS total_ganado
FROM usuarios u
INNER JOIN tiquetes t ON t.usuario_id = u.id
WHERE t.estado = 'ganador'
GROUP BY u.id, u.nombre
ORDER BY total_ganado DESC
LIMIT 3;

-- usuarios sin ningun tiquete registrado

SELECT u.id, u.nombre
FROM usuarios u
LEFT JOIN tiquetes t ON t.usuario_id = u.id
WHERE t.id IS NULL;
