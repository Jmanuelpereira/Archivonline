<?php
declare(strict_types=1);

/** Error con código HTTP que se muestra al visitante. */
class ErrorHttp extends RuntimeException
{
}

function e(mixed $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function vista(string $nombre, array $datos = [], int $codigo = 200): void
{
    http_response_code($codigo);
    $datos += ['titulo' => 'Archivo Online', 'errores' => []];
    extract($datos);
    ob_start();
    require RAIZ . "/vistas/$nombre.php";
    $contenido = ob_get_clean();
    require RAIZ . '/vistas/plantilla.php';
}

function parcial(string $nombre, array $datos = []): void
{
    extract($datos);
    require RAIZ . "/vistas/$nombre.php";
}

function ir(string $ruta): never
{
    header("Location: $ruta", true, 303);
    exit;
}

function aviso(?string $mensaje = null): ?string
{
    if ($mensaje !== null) {
        $_SESSION['aviso'] = $mensaje;
        return null;
    }
    $actual = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    return $actual;
}

/** Texto enviado por formulario o por la dirección, limpio y con largo máximo. */
function entrada(string $campo, int $max = 200): string
{
    $v = $_POST[$campo] ?? $_GET[$campo] ?? '';
    if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) {
        return '';
    }
    $v = preg_replace('/[^\P{C}\n\t]/u', '', $v);
    return mb_substr(trim($v), 0, $max);
}

/** Número enviado que debe existir como clave de $opciones; si no, 0. */
function opcion(string $campo, array $opciones): int
{
    $n = (int) entrada($campo);
    return isset($opciones[$n]) ? $n : 0;
}

/** Contraseñas: sin recortar ni limpiar. */
function entrada_clave(string $campo): string
{
    $v = $_POST[$campo] ?? '';
    return is_string($v) ? $v : '';
}

function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf() . '">';
}

function ahora(): string
{
    return gmdate('Y-m-d H:i:s');
}

function fecha(string $utc): string
{
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $t = strtotime("$utc UTC");
    return gmdate('j', $t) . ' ' . $meses[(int) gmdate('n', $t) - 1] . ' ' . gmdate('Y', $t);
}

function tamano(int $bytes): string
{
    return $bytes >= 1048576
        ? number_format($bytes / 1048576, 1, ',', '.') . ' MB'
        : max(1, (int) round($bytes / 1024)) . ' KB';
}

/** Minúsculas y sin acentos, para que "matematica" encuentre "Matemática". */
function normalizar(string $texto): string
{
    return strtr(mb_strtolower($texto, 'UTF-8'), [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
    ]);
}

function opciones(array $lista, mixed $elegida, string $vacia): string
{
    $html = '<option value="">' . e($vacia) . '</option>';
    foreach ($lista as $valor => $texto) {
        $sel = (string) $valor === (string) $elegida ? ' selected' : '';
        $html .= '<option value="' . e($valor) . "\"$sel>" . e($texto) . '</option>';
    }
    return $html;
}

function enviar_correo(string $para, string $asunto, string $texto): void
{
    if (config('correo') === 'mail') {
        $cabeceras = [
            'From' => config('correo_remitente'),
            'Content-Type' => 'text/plain; charset=UTF-8',
        ];
        if (!mail($para, mb_encode_mimeheader($asunto, 'UTF-8'), $texto, $cabeceras)) {
            error_log("Archivo Online: no se pudo enviar el correo \"$asunto\"");
        }
        return;
    }
    file_put_contents(
        config('datos') . '/correos.log',
        '[' . ahora() . "] Para: $para\nAsunto: $asunto\n\n$texto\n----\n",
        FILE_APPEND | LOCK_EX
    );
}
