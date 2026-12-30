<?php
declare(strict_types=1);

function inicio(): void
{
    [$recientes] = buscar_documentos(['q' => '', 'carrera' => 0, 'semestre' => 0, 'materia' => '', 'orden' => ''], 1);
    $conteo = array_column(filas(
        'SELECT d.carrera, COUNT(*) AS n FROM documentos d JOIN usuarios u ON u.id = d.usuario_id
         WHERE d.publico = 1 AND u.activo = 1 GROUP BY d.carrera'
    ), 'n', 'carrera');
    vista('inicio', ['recientes' => array_slice($recientes, 0, 6), 'conteo' => $conteo]);
}

function listar(): void
{
    $f = [
        'q' => entrada('q', 100),
        'carrera' => opcion('carrera', CARRERAS),
        'semestre' => opcion('semestre', SEMESTRES),
        'materia' => entrada('materia', 80),
        'orden' => entrada('orden') === 'descargas' ? 'descargas' : '',
    ];
    $pagina = min(100000, max(1, (int) entrada('pagina')));
    [$docs, $total] = buscar_documentos($f, $pagina);
    vista('documentos', [
        'titulo' => 'Documentos públicos', 'f' => $f, 'docs' => $docs, 'total' => $total,
        'pagina' => $pagina, 'paginas' => max(1, (int) ceil($total / POR_PAGINA)),
    ]);
}

function ver_documento(int $id): void
{
    $doc = documento_visible($id);
    vista('documento', ['titulo' => $doc['titulo'], 'doc' => $doc, 'propio' => (usuario()['id'] ?? 0) == $doc['usuario_id']]);
}

function descargar(int $id): void
{
    $u = exigir_usuario();
    $doc = documento_visible($id);
    if ($doc['usuario_id'] != $u['id']) {
        consulta('UPDATE documentos SET descargas = descargas + 1 WHERE id = ?', [$id]);
    }
    enviar_archivo($doc, false);
}

function previsualizar(int $id): void
{
    exigir_usuario();
    $doc = documento_visible($id);
    if (!isset(VISIBLES[$doc['extension']])) {
        throw new ErrorHttp('Este tipo de archivo no tiene vista previa.', 404);
    }
    enviar_archivo($doc, true);
}

function mis_documentos(): void
{
    $u = exigir_usuario();
    vista('mis-documentos', [
        'titulo' => 'Mis documentos',
        'docs' => filas(SQL_DOCUMENTOS . ' WHERE d.usuario_id = ? ORDER BY d.id DESC', [$u['id']]),
    ]);
}

function datos_documento(): array
{
    return [
        'titulo' => entrada('titulo', 150),
        'descripcion' => entrada('descripcion', 2000),
        'carrera' => opcion('carrera', CARRERAS),
        'semestre' => opcion('semestre', SEMESTRES),
        'materia' => entrada('materia', 80),
        'profesor' => entrada('profesor', 80),
        'publico' => entrada('publico') === '0' ? 0 : 1,
    ];
}

function errores_documento(array $d): array
{
    $errores = [];
    if ($d['titulo'] === '') {
        $errores['titulo'] = 'Escribe un título.';
    }
    if (!$d['carrera']) {
        $errores['carrera'] = 'Elige una carrera.';
    }
    if ($d['materia'] === '') {
        $errores['materia'] = 'Escribe la materia.';
    }
    return $errores;
}

function ver_subir(): void
{
    $u = exigir_usuario();
    vista('formulario-documento', [
        'titulo' => 'Subir documento', 'id' => null,
        'd' => ['carrera' => $u['carrera'], 'semestre' => $u['semestre'], 'publico' => 1],
    ]);
}

function subir(): void
{
    $u = exigir_usuario();
    $d = datos_documento();
    $errores = errores_documento($d);
    [$error, $ext] = revisar_archivo($_FILES['archivo'] ?? null);
    if ($error) {
        $errores['archivo'] = $error;
    } elseif (!$errores && demasiados_intentos("subir|{$u['id']}", 30, 3600)) {
        $errores['archivo'] = 'Subiste muchos documentos en poco tiempo. Espera una hora.';
    }
    if ($errores) {
        vista('formulario-documento', ['titulo' => 'Subir documento', 'id' => null, 'd' => $d, 'errores' => $errores], 422);
        return;
    }
    $f = $_FILES['archivo'];
    $original = mb_scrub(basename($f['name']), 'UTF-8');
    $original = preg_replace('/\p{C}/u', '', $original);
    $original = mb_substr(pathinfo($original, PATHINFO_FILENAME) ?: 'documento', 0, 180) . ".$ext";
    $archivo = guardar_archivo($f);
    try {
        $id = insertar('documentos', $d + [
            'usuario_id' => $u['id'], 'archivo' => $archivo, 'nombre_original' => $original,
            'extension' => $ext, 'tamano' => $f['size'], 'busqueda' => texto_busqueda($d), 'creado' => ahora(),
        ]);
    } catch (Throwable $t) {
        unlink(ruta_archivo($archivo));
        throw $t;
    }
    aviso('Tu documento se subió con éxito.');
    ir("/documentos/$id");
}

function ver_editar(int $id): void
{
    vista('formulario-documento', ['titulo' => 'Editar documento', 'id' => $id, 'd' => documento_propio($id)]);
}

function editar(int $id): void
{
    documento_propio($id);
    $d = datos_documento();
    if ($errores = errores_documento($d)) {
        vista('formulario-documento', ['titulo' => 'Editar documento', 'id' => $id, 'd' => $d, 'errores' => $errores], 422);
        return;
    }
    actualizar('documentos', $id, $d + ['busqueda' => texto_busqueda($d)]);
    aviso('Cambios guardados.');
    ir("/documentos/$id");
}

function eliminar(int $id): void
{
    borrar_documento(documento_propio($id));
    aviso('Documento eliminado.');
    ir('/mis-documentos');
}

function documento_denunciable(int $id): array
{
    $u = exigir_usuario();
    $doc = documento_visible($id);
    if ($doc['usuario_id'] == $u['id']) {
        throw new ErrorHttp('No puedes denunciar tu propio documento.', 403);
    }
    return $doc;
}

function ver_denunciar(int $id): void
{
    vista('denunciar', ['titulo' => 'Denunciar documento', 'doc' => documento_denunciable($id), 'comentario' => '']);
}

function denunciar(int $id): void
{
    $doc = documento_denunciable($id);
    $u = usuario();
    $razon = opcion('razon', RAZONES);
    $comentario = entrada('comentario', 1000);
    if (!$razon) {
        vista('denunciar', ['titulo' => 'Denunciar documento', 'doc' => $doc, 'comentario' => $comentario, 'errores' => ['razon' => 'Elige una razón.']], 422);
        return;
    }
    if (!fila('SELECT id FROM denuncias WHERE documento_id = ? AND usuario_id = ? AND resuelta = 0', [$id, $u['id']])) {
        insertar('denuncias', ['documento_id' => $id, 'usuario_id' => $u['id'], 'razon' => $razon, 'comentario' => $comentario, 'creado' => ahora()]);
    }
    aviso('Gracias. Un administrador revisará el documento.');
    ir("/documentos/$id");
}
