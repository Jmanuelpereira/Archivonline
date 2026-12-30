<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(config('db_dsn'), config('db_usuario'), config('db_clave'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        if (es_sqlite($pdo)) {
            $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000');
        }
    }
    return $pdo;
}

function es_sqlite(PDO $pdo): bool
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
}

function consulta(string $sql, array $valores = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($valores);
    return $st;
}

function fila(string $sql, array $valores = []): ?array
{
    return consulta($sql, $valores)->fetch() ?: null;
}

function filas(string $sql, array $valores = []): array
{
    return consulta($sql, $valores)->fetchAll();
}

function valor(string $sql, array $valores = []): mixed
{
    return consulta($sql, $valores)->fetchColumn();
}

function insertar(string $tabla, array $datos): int
{
    $columnas = implode(', ', array_keys($datos));
    $marcas = implode(', ', array_fill(0, count($datos), '?'));
    consulta("INSERT INTO $tabla ($columnas) VALUES ($marcas)", array_values($datos));
    return (int) db()->lastInsertId();
}

function actualizar(string $tabla, int $id, array $datos): void
{
    $cambios = implode(', ', array_map(fn($c) => "$c = ?", array_keys($datos)));
    consulta("UPDATE $tabla SET $cambios WHERE id = ?", [...array_values($datos), $id]);
}

function crear_tablas(): void
{
    $sqlite = es_sqlite(db());
    $id = $sqlite ? 'id INTEGER PRIMARY KEY AUTOINCREMENT' : 'id INT AUTO_INCREMENT PRIMARY KEY';
    $fin = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

    $tablas = [
        "usuarios ($id,
            nombre VARCHAR(80) NOT NULL,
            apellido VARCHAR(80) NOT NULL,
            correo VARCHAR(190) NOT NULL UNIQUE,
            clave VARCHAR(255) NOT NULL,
            universidad INT NOT NULL DEFAULT 0,
            carrera INT NOT NULL DEFAULT 0,
            semestre INT NOT NULL DEFAULT 0,
            rango VARCHAR(20) NOT NULL DEFAULT 'estudiante',
            activo INT NOT NULL DEFAULT 1,
            mostrar_nombre INT NOT NULL DEFAULT 1,
            creado VARCHAR(19) NOT NULL)",
        "documentos ($id,
            usuario_id INT NOT NULL,
            titulo VARCHAR(150) NOT NULL,
            descripcion TEXT NOT NULL,
            carrera INT NOT NULL,
            semestre INT NOT NULL DEFAULT 0,
            materia VARCHAR(80) NOT NULL,
            profesor VARCHAR(80) NOT NULL DEFAULT '',
            publico INT NOT NULL DEFAULT 1,
            archivo VARCHAR(80) NOT NULL,
            nombre_original VARCHAR(200) NOT NULL,
            extension VARCHAR(10) NOT NULL,
            tamano INT NOT NULL,
            descargas INT NOT NULL DEFAULT 0,
            busqueda TEXT NOT NULL,
            creado VARCHAR(19) NOT NULL,
            FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE)",
        "denuncias ($id,
            documento_id INT NOT NULL,
            usuario_id INT NOT NULL,
            razon INT NOT NULL,
            comentario TEXT NOT NULL,
            resuelta INT NOT NULL DEFAULT 0,
            creado VARCHAR(19) NOT NULL,
            FOREIGN KEY (documento_id) REFERENCES documentos(id) ON DELETE CASCADE,
            FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE)",
        "recuperaciones ($id,
            usuario_id INT NOT NULL,
            token VARCHAR(64) NOT NULL UNIQUE,
            expira INT NOT NULL,
            FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE)",
        "intentos ($id,
            clave VARCHAR(64) NOT NULL,
            momento INT NOT NULL)",
    ];
    foreach ($tablas as $tabla) {
        db()->exec("CREATE TABLE IF NOT EXISTS $tabla$fin");
    }
}
