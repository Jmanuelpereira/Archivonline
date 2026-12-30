<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
foreach (['config', 'db', 'catalogo', 'ayudas', 'auth', 'archivos', 'documentos'] as $modulo) {
    require __DIR__ . "/../src/$modulo.php";
}

function preparar(): void
{
    $carpeta = config('datos') . '/documentos';
    if (!is_dir($carpeta) && !mkdir($carpeta, 0770, true)) {
        fwrite(STDERR, "No se pudo crear $carpeta\n");
        exit(1);
    }
    crear_tablas();
}
