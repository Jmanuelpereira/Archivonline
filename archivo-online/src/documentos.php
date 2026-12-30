<?php
declare(strict_types=1);

const POR_PAGINA = 12;

const SQL_DOCUMENTOS = 'SELECT d.*, u.nombre, u.apellido, u.mostrar_nombre, u.rango
    FROM documentos d JOIN usuarios u ON u.id = d.usuario_id';

function autor(array $doc): string
{
    return $doc['mostrar_nombre'] ? "{$doc['nombre']} {$doc['apellido']}" : 'Anónimo';
}

function texto_busqueda(array $d): string
{
    return normalizar(implode(' ', [$d['titulo'], $d['descripcion'], $d['materia'], $d['profesor'], CARRERAS[$d['carrera']]]));
}

/** Devuelve [documentos, total]. Solo busca entre los públicos. */
function buscar_documentos(array $f, int $pagina): array
{
    $donde = ['d.publico = 1', 'u.activo = 1'];
    $valores = [];
    foreach (preg_split('/\s+/', normalizar($f['q']), 8, PREG_SPLIT_NO_EMPTY) as $palabra) {
        $donde[] = "d.busqueda LIKE ? ESCAPE '!'";
        $valores[] = '%' . strtr($palabra, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }
    foreach (['carrera', 'semestre', 'materia'] as $campo) {
        if ($f[$campo]) {
            $donde[] = "d.$campo = ?";
            $valores[] = $f[$campo];
        }
    }
    $sql = ' WHERE ' . implode(' AND ', $donde);
    $total = (int) valor("SELECT COUNT(*) FROM documentos d JOIN usuarios u ON u.id = d.usuario_id$sql", $valores);
    $orden = $f['orden'] === 'descargas' ? 'd.descargas DESC, d.id DESC' : 'd.id DESC';
    $docs = filas(SQL_DOCUMENTOS . "$sql ORDER BY $orden LIMIT " . POR_PAGINA . ' OFFSET ' . ($pagina - 1) * POR_PAGINA, $valores);
    return [$docs, $total];
}

/** El documento si quien visita puede verlo. Uno privado ajeno responde igual que uno inexistente. */
function documento_visible(int $id): array
{
    $doc = fila(SQL_DOCUMENTOS . ' WHERE d.id = ?', [$id]);
    $u = usuario();
    $propio = $doc && $u && $doc['usuario_id'] == $u['id'];
    $abierto = $doc && $doc['publico'] && fila('SELECT id FROM usuarios WHERE id = ? AND activo = 1', [$doc['usuario_id']]);
    if (!$propio && !$abierto) {
        throw new ErrorHttp('Ese documento no existe o es privado.', 404);
    }
    return $doc;
}

function documento_propio(int $id): array
{
    $u = exigir_usuario();
    return fila('SELECT * FROM documentos WHERE id = ? AND usuario_id = ?', [$id, $u['id']])
        ?? throw new ErrorHttp('Ese documento no existe o no es tuyo.', 404);
}

function borrar_documento(array $doc): void
{
    consulta('DELETE FROM documentos WHERE id = ?', [$doc['id']]);
    $ruta = ruta_archivo($doc['archivo']);
    if (is_file($ruta) && !unlink($ruta)) {
        error_log("Archivo Online: no se pudo borrar $ruta");
    }
}

/** Materias sugeridas más las que ya se usaron en documentos públicos. */
function materias(): array
{
    $usadas = array_column(filas('SELECT DISTINCT materia FROM documentos WHERE publico = 1'), 'materia');
    $todas = array_unique([...MATERIAS, ...$usadas]);
    usort($todas, fn($a, $b) => strcmp(normalizar($a), normalizar($b)));
    return array_combine($todas, $todas);
}
