<?php
// Levanta el sitio con datos temporales y lo recorre por HTTP:
//   php tests/prueba.php
// Para probar con MySQL usa una base VACÍA: AO_DB_DSN, AO_DB_USUARIO y AO_DB_CLAVE.
declare(strict_types=1);

if (is_file(__DIR__ . '/../config.local.php')) {
    exit("Hay un config.local.php: las pruebas usarían tu base real. Córrelas en otra copia.\n");
}
$datos = sys_get_temp_dir() . '/ao-' . bin2hex(random_bytes(4));
$puerto = random_int(20000, 40000);
$base = "http://127.0.0.1:$puerto";
putenv("AO_DATOS=$datos");
putenv("AO_URL=$base");
putenv('AO_CLAVE_DEMO=clave-demo');
$raiz = dirname(__DIR__);
passthru(PHP_BINARY . ' ' . escapeshellarg("$raiz/bin/demo.php"), $codigo);
if ($codigo) {
    exit(1);
}
$servidor = proc_open(
    [PHP_BINARY, '-d', 'upload_max_filesize=1M', '-d', 'post_max_size=2M', '-S', "127.0.0.1:$puerto", '-t', "$raiz/public", "$raiz/public/index.php"],
    [1 => ['file', "$datos/servidor.log", 'a'], 2 => ['file', "$datos/servidor.log", 'a']], $tubos
);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $puerto); $i++) {
    usleep(100000);
}

$fallos = 0;
function ok(bool $bien, string $que): void
{
    global $fallos;
    $fallos += $bien ? 0 : 1;
    echo $bien ? '  ok     ' : '  FALLA  ', $que, "\n";
}

/** Un visitante con sus propias cookies. */
class Visitante
{
    private CurlHandle $c;
    public int $codigo = 0;
    public string $cabeceras = '';

    public function __construct(private string $base)
    {
        $this->c = curl_init();
        curl_setopt_array($this->c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_PROXY => '',
            CURLOPT_HEADERFUNCTION => function ($c, $l) { $this->cabeceras .= $l; return strlen($l); }]);
    }

    public function ir(string $ruta, ?array $post = null, bool $csrf = true): string
    {
        if ($post !== null && $csrf) {
            preg_match('/name="csrf" value="(\w+)"/', $this->ir('/entrar') . $this->ir('/perfil'), $m);
            $post['csrf'] = $m[1] ?? '';
        }
        $this->cabeceras = '';
        curl_setopt_array($this->c, [CURLOPT_URL => $this->base . $ruta] +
            ($post === null ? [CURLOPT_HTTPGET => true] : [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $post]));
        $r = curl_exec($this->c);
        $this->codigo = curl_getinfo($this->c, CURLINFO_HTTP_CODE);
        return (string) $r;
    }

    public function destino(): string
    {
        return preg_match('/^Location: (\S+)/mi', $this->cabeceras, $m) ? $m[1] : '';
    }
}

function subida(string $contenido, string $nombre): CURLFile
{
    global $datos;
    $ruta = "$datos/" . bin2hex(random_bytes(4));
    file_put_contents($ruta, $contenido);
    return new CURLFile($ruta, 'application/octet-stream', $nombre);
}

try {
    $invitado = new Visitante($base);
    foreach (['/', '/documentos', '/documentos/1', '/registro', '/entrar', '/recuperar'] as $r) {
        $invitado->ir($r);
        ok($invitado->codigo === 200, "un invitado puede abrir $r");
    }
    $invitado->ir('/no-existe');
    ok($invitado->codigo === 404, 'una página inexistente da 404');
    foreach (['/documentos/1/descargar', '/documentos/1/ver', '/subir', '/mis-documentos', '/perfil', '/admin'] as $r) {
        $invitado->ir($r);
        ok($invitado->destino() === '/entrar', "un invitado debe iniciar sesión para $r");
    }
    foreach (['/src/config.php', '/datos/archivo.sqlite', '/assets/../../src/db.php'] as $r) {
        ok(!str_contains($invitado->ir($r), '<?php') && $invitado->codigo === 404, "no se sirve $r");
    }

    ok(str_contains($invitado->ir('/documentos?q=logica+matematica'), 'Resumen de Lógica'), 'la búsqueda ignora acentos');
    ok(str_contains($invitado->ir('/documentos?carrera=4'), 'Derecho Civil') && !str_contains($invitado->ir('/documentos?carrera=4'), 'derivadas'), 'filtra por carrera');
    ok(str_contains($invitado->ir('/documentos?q=%25'), '0 documentos'), 'los comodines se buscan como texto');
    ok(str_contains($invitado->ir('/documentos?q=' . urlencode("' OR 1=1 --")), '0 documentos'), 'la búsqueda resiste inyección SQL');
    ok(str_contains($invitado->ir('/documentos?q=<script>x'), '&lt;script&gt;'), 'lo buscado se muestra escapado');
    ok(!str_contains($invitado->ir('/documentos?q=pasantias'), 'Borrador'), 'los privados no salen en la búsqueda');
    $invitado->ir('/documentos/8');
    ok($invitado->codigo === 404, 'un privado ajeno responde 404');
    ok(str_contains($invitado->ir('/documentos/3'), 'Anónimo') && !str_contains($invitado->ir('/documentos/3'), 'Estudiante Dos'), 'se respeta ocultar el nombre');

    $ana = new Visitante($base);
    $nueva = ['nombre' => 'Ana', 'apellido' => 'Prueba', 'correo' => 'Ana@ejemplo.com', 'clave' => 'segura-123', 'carrera' => '1'];
    $ana->ir('/registro', ['clave' => 'corta'] + $nueva);
    ok($ana->codigo === 422, 'rechaza contraseñas cortas');
    $ana->ir('/registro', $nueva + ['rango' => 'admin']);
    ok($ana->codigo === 303, 'se puede crear una cuenta');
    $ana->ir('/admin');
    ok($ana->codigo === 403, 'nadie se registra como administrador');
    $otra = new Visitante($base);
    $otra->ir('/registro', $nueva);
    ok($otra->codigo === 422, 'no se repiten correos');
    $ana->ir('/subir', ['titulo' => 'x'], false);
    ok($ana->codigo === 419, 'rechaza formularios sin token CSRF');

    $doc = ['titulo' => 'Apunte <b>uno</b>', 'carrera' => '1', 'materia' => 'Física', 'publico' => '1'];
    $casos = [
        ['<?php echo 1;', 'malo.php', 'rechaza .php'],
        ['<html><script>1</script></html>', 'falso.pdf', 'rechaza un HTML disfrazado de PDF'],
        ['', 'vacio.txt', 'rechaza archivos vacíos'],
        [str_repeat('a', 1500000), 'grande.txt', 'rechaza archivos por encima del límite'],
    ];
    foreach ($casos as [$contenido, $nombre, $que]) {
        $ana->ir('/subir', $doc + ['archivo' => subida($contenido, $nombre)]);
        ok($ana->codigo === 422, $que);
    }
    $ana->ir('/subir', $doc + ['archivo' => subida(str_repeat('a', 3000000), 'enorme.txt')]);
    ok($ana->codigo === 413, 'explica cuando el envío completo es demasiado grande');
    $ana->ir('/subir', $doc + ['archivo' => subida("hola\n", 'Física ñ.txt')]);
    $ruta = $ana->destino();
    ok($ana->codigo === 303 && preg_match('#^/documentos/\d+$#', $ruta) === 1, 'sube un documento');
    ok(str_contains($ana->ir($ruta), 'Apunte &lt;b&gt;uno'), 'el título se muestra escapado');
    ok($ana->ir("$ruta/descargar") === "hola\n" && str_contains($ana->cabeceras, 'attachment'), 'se descarga idéntico');

    $dos = new Visitante($base);
    $dos->ir('/entrar', ['correo' => 'dos@ejemplo.com', 'clave' => 'clave-demo']);
    ok($dos->destino() === '/perfil', 'al iniciar sesión vuelve a la página pedida');
    $dos->ir("$ruta/descargar");
    ok(str_contains($dos->ir($ruta), '<dt>Descargas</dt><dd>1</dd>'), 'cuenta las descargas de otros, no las propias');
    ok(str_starts_with($dos->ir('/documentos/1/ver'), '%PDF'), 'hay vista previa de PDF');
    $dos->ir("$ruta/ver");
    ok($dos->codigo === 404, 'los demás tipos no se muestran en la página');
    foreach (['editar', 'eliminar'] as $a) {
        $dos->ir("$ruta/$a", $doc);
        ok($dos->codigo === 404, "no se puede $a un documento ajeno");
    }
    $dos->ir('/documentos/8/descargar');
    ok($dos->codigo === 404, 'no se puede descargar un privado ajeno');
    $dos->ir("$ruta/denunciar", ['razon' => '4', 'comentario' => 'No va aquí']);
    ok($dos->codigo === 303, 'se puede denunciar');

    $ana->ir("$ruta/editar", ['publico' => '0', 'titulo' => 'Ahora privado'] + $doc);
    $dos->ir($ruta);
    ok($dos->codigo === 404, 'al volverlo privado deja de verse');
    $ana->ir("$ruta/editar", $doc);

    $admin = new Visitante($base);
    $admin->ir('/entrar', ['correo' => 'admin@ejemplo.com', 'clave' => 'clave-demo']);
    ok(str_contains($admin->ir('/admin'), 'No va aquí'), 'el administrador ve la denuncia');
    preg_match('#/admin/denuncias/(\d+)#', $admin->ir('/admin'), $m);
    $dos->ir("/admin/denuncias/{$m[1]}", ['accion' => 'eliminar']);
    ok($dos->codigo === 403, 'un estudiante no puede resolver denuncias');
    $antes = count(glob("$datos/documentos/*"));
    $admin->ir("/admin/denuncias/{$m[1]}", ['accion' => 'eliminar']);
    $ana->ir($ruta);
    ok($ana->codigo === 404 && count(glob("$datos/documentos/*")) === $antes - 1, 'eliminar borra también el archivo');
    $admin->ir('/admin/usuarios/1', ['rango' => 'estudiante', 'activo' => '0']);
    ok($admin->codigo === 403, 'el administrador no puede suspenderse a sí mismo');
    $admin->ir('/admin/usuarios/4', ['rango' => 'estudiante', 'activo' => '0']);
    $dos->ir('/perfil');
    ok($dos->destino() === '/entrar', 'suspender cierra la sesión de inmediato');
    $admin->ir('/documentos/3');
    ok($admin->codigo === 404, 'los documentos de un suspendido se ocultan');

    $olvido = new Visitante($base);
    $olvido->ir('/recuperar', ['correo' => 'ana@ejemplo.com']);
    preg_match('#/restablecer\?token=(\w+)#', file_get_contents("$datos/correos.log"), $m);
    $olvido->ir('/restablecer', ['token' => $m[1], 'clave' => 'otra-segura-1']);
    ok($olvido->destino() === '/entrar', 'se recupera la contraseña con el enlace');
    $olvido->ir('/restablecer', ['token' => $m[1], 'clave' => 'otra-segura-2']);
    ok($olvido->codigo === 410, 'el enlace sirve una sola vez');
    $ana->ir('/perfil');
    ok($ana->destino() === '/entrar', 'cambiar la contraseña cierra las otras sesiones');
    $olvido->ir('/entrar', ['correo' => 'ana@ejemplo.com', 'clave' => 'otra-segura-1']);
    ok($olvido->destino() === '/perfil', 'la contraseña nueva funciona');
    $olvido->ir('/salir', []);
    $olvido->ir('/perfil');
    ok($olvido->destino() === '/entrar', 'se puede cerrar la sesión');

    $bruto = new Visitante($base);
    for ($i = 0; $i < 9; $i++) {
        $bruto->ir('/entrar', ['correo' => 'uno@ejemplo.com', 'clave' => "mala$i"]);
    }
    ok($bruto->codigo === 429, 'frena los intentos repetidos de contraseña');
    ok(!preg_match('/PHP (Warning(?!:  POST Content-Length)|Notice|Deprecated|Fatal)|Stack trace/', file_get_contents("$datos/servidor.log")), 'sin errores de PHP en el registro');
} finally {
    proc_terminate($servidor);
    if ($fallos) {
        echo "\nDatos y registro para revisar: $datos\n";
    } else {
        foreach ([...glob("$datos/documentos/*"), ...glob("$datos/*.*"), ...array_filter(glob("$datos/*"), 'is_file')] as $f) {
            @unlink($f);
        }
        @rmdir("$datos/documentos");
        @rmdir($datos);
    }
}
echo $fallos ? "\n$fallos pruebas fallaron.\n" : "\nTodo bien.\n";
exit($fallos ? 1 : 0);
