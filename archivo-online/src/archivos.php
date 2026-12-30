<?php
declare(strict_types=1);

const ARCHIVO_MAX = 20 * 1024 * 1024;

const OFFICE_NUEVO = ['application/zip', 'application/octet-stream', 'application/vnd.openxmlformats-officedocument.*', 'application/vnd.oasis.opendocument.*'];
const OFFICE_VIEJO = ['application/msword', 'application/vnd.ms-*', 'application/x-ole-storage', 'application/CDFV2*', 'application/octet-stream'];

// Extensión => tipos de contenido que se aceptan para ella.
const EXTENSIONES = [
    'pdf' => ['application/pdf'],
    'doc' => OFFICE_VIEJO, 'xls' => OFFICE_VIEJO, 'ppt' => OFFICE_VIEJO,
    'docx' => OFFICE_NUEVO, 'xlsx' => OFFICE_NUEVO, 'pptx' => OFFICE_NUEVO,
    'odt' => OFFICE_NUEVO, 'ods' => OFFICE_NUEVO, 'odp' => OFFICE_NUEVO,
    'txt' => ['text/plain'],
    'png' => ['image/png'],
    'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
    'zip' => ['application/zip'],
    'rar' => ['application/x-rar*', 'application/vnd.rar'],
    'pkt' => ['application/octet-stream'],
];

// Los únicos que se muestran dentro de la página; el resto solo se descarga.
const VISIBLES = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'];

function bytes_ini(string $clave): int
{
    $v = trim((string) ini_get($clave));
    $n = (int) $v;
    return match (strtolower(substr($v, -1))) {
        'g' => $n << 30, 'm' => $n << 20, 'k' => $n << 10, default => $n,
    };
}

/** El menor entre nuestro límite y el que permita el servidor. */
function limite_subida(): int
{
    $limites = array_filter([ARCHIVO_MAX, bytes_ini('upload_max_filesize'), bytes_ini('post_max_size')]);
    return min($limites);
}

/** Revisa el archivo subido. Devuelve [error, extensión]. */
function revisar_archivo(?array $f): array
{
    $error = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if (is_array($error) || $error === UPLOAD_ERR_NO_FILE) {
        return ['Selecciona un archivo.', ''];
    }
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($f['size'] ?? 0) > ARCHIVO_MAX) {
        return ['El archivo pesa demasiado. El máximo es ' . tamano(limite_subida()) . '.', ''];
    }
    if ($error !== UPLOAD_ERR_OK) {
        error_log("Archivo Online: error de subida $error");
        return ['No se pudo recibir el archivo. Inténtalo de nuevo.', ''];
    }
    if ($f['size'] === 0) {
        return ['El archivo está vacío.', ''];
    }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!isset(EXTENSIONES[$ext])) {
        return ['Ese tipo de archivo no se acepta. Usa: ' . implode(', ', array_keys(EXTENSIONES)) . '.', ''];
    }
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
    foreach (EXTENSIONES[$ext] as $patron) {
        if (fnmatch($patron, $tipo)) {
            return [null, $ext];
        }
    }
    return ["El contenido del archivo no corresponde a un .$ext.", ''];
}

function ruta_archivo(string $nombre): string
{
    return config('datos') . '/documentos/' . basename($nombre);
}

function guardar_archivo(array $f): string
{
    // Nombre al azar y sin extensión: nada de lo subido puede ejecutarse.
    $nombre = bin2hex(random_bytes(20));
    if (!move_uploaded_file($f['tmp_name'], ruta_archivo($nombre))) {
        throw new RuntimeException('No se pudo guardar el archivo en datos/documentos.');
    }
    return $nombre;
}

function enviar_archivo(array $doc, bool $en_pagina): never
{
    $ruta = ruta_archivo($doc['archivo']);
    if (!is_file($ruta)) {
        error_log("Archivo Online: falta el archivo del documento {$doc['id']}");
        throw new ErrorHttp('El archivo de este documento ya no está disponible.', 404);
    }
    $tipo = $en_pagina ? VISIBLES[$doc['extension']] : 'application/octet-stream';
    $simple = preg_replace('/[^A-Za-z0-9._ -]/', '_', $doc['nombre_original']);
    header_remove('Content-Security-Policy'); // impide que Chrome abra su visor de PDF
    header("Content-Type: $tipo");
    header('Content-Length: ' . filesize($ruta));
    header('Content-Disposition: ' . ($en_pagina ? 'inline' : 'attachment')
        . "; filename=\"$simple\"; filename*=UTF-8''" . rawurlencode($doc['nombre_original']));
    header('Cache-Control: private, no-store');
    session_write_close();
    while (ob_get_level()) {
        ob_end_clean();
    }
    readfile($ruta);
    exit;
}
