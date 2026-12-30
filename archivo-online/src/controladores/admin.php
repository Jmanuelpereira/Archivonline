<?php
declare(strict_types=1);

function admin_denuncias(): void
{
    exigir_admin();
    vista('admin/denuncias', ['titulo' => 'Denuncias', 'denuncias' => filas(
        'SELECT x.*, d.titulo, u.correo FROM denuncias x
         JOIN documentos d ON d.id = x.documento_id JOIN usuarios u ON u.id = x.usuario_id
         WHERE x.resuelta = 0 ORDER BY x.id'
    )]);
}

function admin_resolver(int $id): void
{
    exigir_admin();
    $x = fila('SELECT * FROM denuncias WHERE id = ?', [$id]) ?? throw new ErrorHttp('Esa denuncia no existe.', 404);
    if (entrada('accion') === 'eliminar') {
        borrar_documento(fila('SELECT * FROM documentos WHERE id = ?', [$x['documento_id']]));
        aviso('Documento eliminado y denuncia cerrada.');
    } else {
        actualizar('denuncias', $id, ['resuelta' => 1]);
        aviso('Denuncia descartada. El documento sigue publicado.');
    }
    ir('/admin');
}

function admin_usuarios(): void
{
    exigir_admin();
    $q = entrada('q', 100);
    $patron = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    vista('admin/usuarios', ['titulo' => 'Usuarios', 'q' => $q, 'usuarios' => filas(
        "SELECT u.*, (SELECT COUNT(*) FROM documentos d WHERE d.usuario_id = u.id) AS documentos FROM usuarios u
         WHERE u.correo LIKE ? ESCAPE '!' OR u.nombre LIKE ? ESCAPE '!' OR u.apellido LIKE ? ESCAPE '!'
         ORDER BY u.id DESC LIMIT 100", [$patron, $patron, $patron]
    )]);
}

function admin_guardar_usuario(int $id): void
{
    $yo = exigir_admin();
    fila('SELECT id FROM usuarios WHERE id = ?', [$id]) ?? throw new ErrorHttp('Ese usuario no existe.', 404);
    if ($id === (int) $yo['id']) {
        throw new ErrorHttp('No puedes cambiar tu propio rango ni suspenderte.', 403);
    }
    $rango = entrada('rango');
    if (!isset(RANGOS[$rango])) {
        throw new ErrorHttp('Ese rango no existe.', 422);
    }
    actualizar('usuarios', $id, ['rango' => $rango, 'activo' => entrada('activo') === '1' ? 1 : 0]);
    aviso('Usuario actualizado.');
    ir('/admin/usuarios');
}
