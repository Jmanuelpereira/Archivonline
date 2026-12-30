<?php
declare(strict_types=1);

const RAIZ = __DIR__ . '/..';

function config(string $clave): mixed
{
    static $config = null;
    if ($config === null) {
        $datos = getenv('AO_DATOS') ?: RAIZ . '/datos';
        $config = [
            'url' => getenv('AO_URL') ?: 'http://localhost:8000',
            'datos' => $datos,
            'db_dsn' => getenv('AO_DB_DSN') ?: "sqlite:$datos/archivo.sqlite",
            'db_usuario' => getenv('AO_DB_USUARIO') ?: null,
            'db_clave' => getenv('AO_DB_CLAVE') ?: null,
            'correo' => 'archivo',
            'correo_remitente' => 'no-responder@localhost',
        ];
        if (is_file(RAIZ . '/config.local.php')) {
            $config = array_merge($config, require RAIZ . '/config.local.php');
        }
    }
    return $config[$clave];
}
