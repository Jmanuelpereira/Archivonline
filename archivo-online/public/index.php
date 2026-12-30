<?php
declare(strict_types=1);

$ruta = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

// Con el servidor de pruebas de PHP, los estilos e imágenes se sirven tal cual.
if (PHP_SAPI === 'cli-server' && str_starts_with($ruta, '/assets/') && !str_contains($ruta, '..') && is_file(__DIR__ . $ruta)) {
    return false;
}

ini_set('display_errors', '0');
foreach (['config', 'db', 'catalogo', 'ayudas', 'auth', 'archivos', 'documentos', 'controladores/cuentas', 'controladores/biblioteca', 'controladores/admin'] as $modulo) {
    require __DIR__ . "/../src/$modulo.php";
}

header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$rutas = [
    'GET /' => 'inicio',
    'GET /documentos' => 'listar',
    'GET /documentos/{id}' => 'ver_documento',
    'GET /documentos/{id}/descargar' => 'descargar',
    'GET /documentos/{id}/ver' => 'previsualizar',
    'GET /documentos/{id}/editar' => 'ver_editar',
    'POST /documentos/{id}/editar' => 'editar',
    'POST /documentos/{id}/eliminar' => 'eliminar',
    'GET /documentos/{id}/denunciar' => 'ver_denunciar',
    'POST /documentos/{id}/denunciar' => 'denunciar',
    'GET /mis-documentos' => 'mis_documentos',
    'GET /subir' => 'ver_subir',
    'POST /subir' => 'subir',
    'GET /registro' => 'ver_registro',
    'POST /registro' => 'registrar',
    'GET /entrar' => 'ver_entrar',
    'POST /entrar' => 'entrar',
    'POST /salir' => 'salir',
    'GET /recuperar' => 'ver_recuperar',
    'POST /recuperar' => 'recuperar',
    'GET /restablecer' => 'ver_restablecer',
    'POST /restablecer' => 'restablecer',
    'GET /perfil' => 'ver_perfil',
    'POST /perfil' => 'guardar_perfil',
    'POST /perfil/clave' => 'cambiar_clave',
    'GET /admin' => 'admin_denuncias',
    'POST /admin/denuncias/{id}' => 'admin_resolver',
    'GET /admin/usuarios' => 'admin_usuarios',
    'POST /admin/usuarios/{id}' => 'admin_guardar_usuario',
];

try {
    iniciar_sesion_php();
    $metodo = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
    $limpia = $ruta === '/' ? '/' : rtrim($ruta, '/');
    $id = null;
    $patron = preg_replace_callback('#/(\d{1,9})(?=/|$)#', function ($m) use (&$id) {
        $id = (int) $m[1];
        return '/{id}';
    }, $limpia, 1);
    $accion = $rutas["$metodo $patron"] ?? throw new ErrorHttp('Esta página no existe.', 404);

    if ($metodo === 'POST') {
        // Si el envío supera post_max_size, PHP descarta todo el formulario.
        if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > bytes_ini('post_max_size')) {
            throw new ErrorHttp('El archivo pesa demasiado. El máximo es ' . tamano(limite_subida()) . '.', 413);
        }
        if (!hash_equals(csrf(), entrada('csrf'))) {
            throw new ErrorHttp('La página estuvo abierta mucho tiempo. Vuelve atrás, recárgala e inténtalo de nuevo.', 419);
        }
    }
    $id === null ? $accion() : $accion($id);
} catch (ErrorHttp $e) {
    vista('error', ['titulo' => 'No se pudo completar', 'mensaje' => $e->getMessage()], $e->getCode());
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Algo falló de nuestro lado. Inténtalo de nuevo en unos minutos.';
}
