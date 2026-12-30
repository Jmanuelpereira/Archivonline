<?php
// Copia este archivo como config.local.php y cambia lo que necesites.
// config.local.php no se sube al repositorio: ahí van las contraseñas.
return [
    // Dirección pública del sitio, sin barra final. Se usa en los correos.
    'url' => 'https://tudominio.com',

    // MySQL. Si borras estas tres líneas se usa SQLite (datos/archivo.sqlite).
    'db_dsn' => 'mysql:host=localhost;dbname=NOMBRE;charset=utf8mb4',
    'db_usuario' => 'USUARIO',
    'db_clave' => 'CLAVE',

    // 'archivo' guarda los correos en datos/correos.log; 'mail' los envía de verdad.
    'correo' => 'mail',
    'correo_remitente' => 'no-responder@tudominio.com',
];
