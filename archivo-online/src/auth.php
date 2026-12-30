<?php
declare(strict_types=1);

const CLAVE_MIN = 8;
const CLAVE_MAX = 72; // límite de bcrypt

function iniciar_sesion_php(): void
{
    session_name('archivo_online');
    session_start([
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => str_starts_with(config('url'), 'https://'),
    ]);
}

/** Cambia al cambiar la contraseña, y así se cierran las demás sesiones. */
function huella(array $usuario): string
{
    return hash('sha256', $usuario['clave']);
}

function usuario(): ?array
{
    static $usuario = false;
    if ($usuario === false) {
        $usuario = null;
        if (isset($_SESSION['usuario'])) {
            $u = fila('SELECT * FROM usuarios WHERE id = ? AND activo = 1', [$_SESSION['usuario']]);
            if ($u && hash_equals(huella($u), $_SESSION['huella'] ?? '')) {
                $usuario = $u;
            } else {
                unset($_SESSION['usuario'], $_SESSION['huella']);
            }
        }
    }
    return $usuario;
}

function exigir_usuario(): array
{
    if ($u = usuario()) {
        return $u;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $_SESSION['volver'] = $_SERVER['REQUEST_URI'];
    }
    aviso('Inicia sesión para continuar.');
    ir('/entrar');
}

function exigir_admin(): array
{
    $u = exigir_usuario();
    if ($u['rango'] !== 'admin') {
        throw new ErrorHttp('No tienes permiso para ver esta página.', 403);
    }
    return $u;
}

function abrir_sesion(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['usuario'] = (int) $usuario['id'];
    $_SESSION['huella'] = huella($usuario);
    unset($_SESSION['csrf']);
}

function error_clave(string $clave): ?string
{
    if (mb_strlen($clave) < CLAVE_MIN) {
        return 'La contraseña debe tener al menos ' . CLAVE_MIN . ' caracteres.';
    }
    return strlen($clave) > CLAVE_MAX ? 'La contraseña es demasiado larga.' : null;
}

/** Anota un intento y dice si se superó el máximo dentro de la ventana de tiempo. */
function demasiados_intentos(string $clave, int $max, int $segundos): bool
{
    $clave = hash('sha256', $clave);
    consulta('DELETE FROM intentos WHERE momento < ?', [time() - 3600]);
    $n = (int) valor('SELECT COUNT(*) FROM intentos WHERE clave = ? AND momento > ?', [$clave, time() - $segundos]);
    if ($n >= $max) {
        return true;
    }
    insertar('intentos', ['clave' => $clave, 'momento' => time()]);
    return false;
}

function olvidar_intentos(string $clave): void
{
    consulta('DELETE FROM intentos WHERE clave = ?', [hash('sha256', $clave)]);
}

function ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '';
}
