<?php
declare(strict_types=1);

function datos_personales(): array
{
    return [
        'nombre' => entrada('nombre', 80),
        'apellido' => entrada('apellido', 80),
        'universidad' => opcion('universidad', UNIVERSIDADES),
        'carrera' => opcion('carrera', CARRERAS),
        'semestre' => opcion('semestre', SEMESTRES),
    ];
}

function errores_personales(array $d): array
{
    $errores = [];
    if ($d['nombre'] === '') {
        $errores['nombre'] = 'Escribe tu nombre.';
    }
    if ($d['apellido'] === '') {
        $errores['apellido'] = 'Escribe tu apellido.';
    }
    return $errores;
}

function ver_registro(): void
{
    if (usuario()) {
        ir('/');
    }
    vista('registro', ['titulo' => 'Crear cuenta', 'd' => []]);
}

function registrar(): void
{
    $d = datos_personales() + ['correo' => mb_strtolower(entrada('correo', 190))];
    $clave = entrada_clave('clave');
    $errores = errores_personales($d);
    if (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = 'Escribe un correo válido.';
    } elseif (fila('SELECT id FROM usuarios WHERE correo = ?', [$d['correo']])) {
        $errores['correo'] = 'Ya hay una cuenta con ese correo.';
    }
    if ($error = error_clave($clave)) {
        $errores['clave'] = $error;
    }
    if (!$errores && demasiados_intentos('registro|' . ip(), 10, 3600)) {
        $errores['correo'] = 'Se crearon muchas cuentas desde tu conexión. Espera una hora.';
    }
    if ($errores) {
        vista('registro', ['titulo' => 'Crear cuenta', 'd' => $d, 'errores' => $errores], 422);
        return;
    }
    $id = insertar('usuarios', $d + ['clave' => password_hash($clave, PASSWORD_BCRYPT), 'creado' => ahora()]);
    abrir_sesion(fila('SELECT * FROM usuarios WHERE id = ?', [$id]));
    aviso("Bienvenido a la comunidad, {$d['nombre']}. Ya puedes compartir y descargar documentos.");
    ir('/');
}

function ver_entrar(): void
{
    if (usuario()) {
        ir('/');
    }
    vista('entrar', ['titulo' => 'Iniciar sesión', 'correo' => '']);
}

function entrar(): void
{
    $correo = mb_strtolower(entrada('correo', 190));
    $clave = entrada_clave('clave');
    $llave = "entrar|$correo|" . ip();
    $fallo = function (string $mensaje, int $codigo) use ($correo) {
        vista('entrar', ['titulo' => 'Iniciar sesión', 'correo' => $correo, 'errores' => ['general' => $mensaje]], $codigo);
    };
    if (demasiados_intentos($llave, 8, 900) || demasiados_intentos('entrar|' . ip(), 40, 900)) {
        $fallo('Demasiados intentos. Espera 15 minutos o recupera tu contraseña.', 429);
        return;
    }
    $u = fila('SELECT * FROM usuarios WHERE correo = ?', [$correo]);
    // Si el correo no existe se compara igual, para que la demora no lo revele.
    $hash = $u['clave'] ?? '$2y$10$HBKQ1AIBzSM/cu.a99QM1O06XHUoYLrONK6toe/H8Qe5aKgu.1rfO';
    if (!password_verify($clave, $hash) || !$u) {
        $fallo('El correo o la contraseña no coinciden.', 422);
        return;
    }
    if (!$u['activo']) {
        $fallo('Esta cuenta está suspendida.', 403);
        return;
    }
    olvidar_intentos($llave);
    $volver = $_SESSION['volver'] ?? '/';
    unset($_SESSION['volver']);
    abrir_sesion($u);
    ir(preg_match('#^/(?![/\\\\])#', $volver) ? $volver : '/');
}

function salir(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    aviso('Cerraste la sesión.');
    ir('/');
}

function ver_recuperar(): void
{
    vista('recuperar', ['titulo' => 'Recuperar contraseña']);
}

function recuperar(): void
{
    $correo = mb_strtolower(entrada('correo', 190));
    if (demasiados_intentos('recuperar|' . ip(), 5, 3600)) {
        vista('recuperar', ['titulo' => 'Recuperar contraseña', 'errores' => ['correo' => 'Demasiados intentos. Espera una hora.']], 429);
        return;
    }
    if ($u = fila('SELECT * FROM usuarios WHERE correo = ? AND activo = 1', [$correo])) {
        $token = bin2hex(random_bytes(32));
        consulta('DELETE FROM recuperaciones WHERE usuario_id = ?', [$u['id']]);
        insertar('recuperaciones', ['usuario_id' => $u['id'], 'token' => hash('sha256', $token), 'expira' => time() + 3600]);
        enviar_correo($u['correo'], 'Recupera tu contraseña de Archivo Online',
            "Hola {$u['nombre']}:\n\nAbre este enlace para elegir una contraseña nueva. Funciona durante una hora:\n"
            . config('url') . "/restablecer?token=$token\n\nSi no lo pediste, ignora este mensaje.");
    }
    aviso('Si ese correo tiene una cuenta, te enviamos un enlace para cambiar la contraseña.');
    ir('/entrar');
}

function pedido_recuperacion(): array
{
    return fila('SELECT * FROM recuperaciones WHERE token = ? AND expira > ?', [hash('sha256', entrada('token')), time()])
        ?? throw new ErrorHttp('El enlace venció o ya se usó. Pide uno nuevo.', 410);
}

function ver_restablecer(): void
{
    pedido_recuperacion();
    vista('restablecer', ['titulo' => 'Contraseña nueva', 'token' => entrada('token')]);
}

function restablecer(): void
{
    $pedido = pedido_recuperacion();
    $clave = entrada_clave('clave');
    if ($error = error_clave($clave)) {
        vista('restablecer', ['titulo' => 'Contraseña nueva', 'token' => entrada('token'), 'errores' => ['clave' => $error]], 422);
        return;
    }
    actualizar('usuarios', (int) $pedido['usuario_id'], ['clave' => password_hash($clave, PASSWORD_BCRYPT)]);
    consulta('DELETE FROM recuperaciones WHERE usuario_id = ?', [$pedido['usuario_id']]);
    aviso('Contraseña cambiada. Ya puedes iniciar sesión.');
    ir('/entrar');
}

function ver_perfil(): void
{
    $u = exigir_usuario();
    vista('perfil', ['titulo' => 'Mi perfil', 'd' => $u]);
}

function guardar_perfil(): void
{
    $u = exigir_usuario();
    $d = datos_personales() + ['mostrar_nombre' => isset($_POST['mostrar_nombre']) ? 1 : 0];
    if ($errores = errores_personales($d)) {
        vista('perfil', ['titulo' => 'Mi perfil', 'd' => $d + $u, 'errores' => $errores], 422);
        return;
    }
    actualizar('usuarios', (int) $u['id'], $d);
    aviso('Perfil guardado.');
    ir('/perfil');
}

function cambiar_clave(): void
{
    $u = exigir_usuario();
    $errores = [];
    if (demasiados_intentos("clave|{$u['id']}", 8, 900)) {
        $errores['actual'] = 'Demasiados intentos. Espera 15 minutos.';
    } elseif (!password_verify(entrada_clave('actual'), $u['clave'])) {
        $errores['actual'] = 'Esa no es tu contraseña actual.';
    }
    if ($error = error_clave(entrada_clave('clave'))) {
        $errores['clave'] = $error;
    }
    if ($errores) {
        vista('perfil', ['titulo' => 'Mi perfil', 'd' => $u, 'errores' => $errores], 422);
        return;
    }
    actualizar('usuarios', (int) $u['id'], ['clave' => password_hash(entrada_clave('clave'), PASSWORD_BCRYPT)]);
    abrir_sesion(fila('SELECT * FROM usuarios WHERE id = ?', [$u['id']]));
    aviso('Contraseña cambiada. Se cerraron tus otras sesiones.');
    ir('/perfil');
}
