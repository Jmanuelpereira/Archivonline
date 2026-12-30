<?php
// Llena una instalación vacía con cuentas y documentos inventados:
//   php bin/demo.php
declare(strict_types=1);
require __DIR__ . '/comun.php';

preparar();
if (valor('SELECT COUNT(*) FROM usuarios')) {
    fwrite(STDERR, "Ya hay usuarios. Los datos de ejemplo solo se cargan en una instalación vacía.\n");
    exit(1);
}

function pdf_ejemplo(string $titulo): string
{
    $texto = strtr(mb_convert_encoding($titulo, 'Windows-1252', 'UTF-8'), ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
    $nota = mb_convert_encoding('Documento de ejemplo de Archivo Online.', 'Windows-1252', 'UTF-8');
    $flujo = "BT /F1 20 Tf 60 760 Td ($texto) Tj /F1 12 Tf 0 -30 Td ($nota) Tj ET";
    $objetos = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 5 0 R /Resources << /Font << /F1 4 0 R >> >> >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        '<< /Length ' . strlen($flujo) . " >>\nstream\n$flujo\nendstream",
    ];
    $pdf = "%PDF-1.4\n";
    $indice = "0000000000 65535 f \n";
    foreach ($objetos as $i => $objeto) {
        $indice .= sprintf("%010d 00000 n \n", strlen($pdf));
        $pdf .= ($i + 1) . " 0 obj\n$objeto\nendobj\n";
    }
    return $pdf . "xref\n0 6\n{$indice}trailer << /Size 6 /Root 1 0 R >>\nstartxref\n" . strlen($pdf) . "\n%%EOF";
}

$clave = getenv('AO_CLAVE_DEMO') ?: bin2hex(random_bytes(5));
$hash = password_hash($clave, PASSWORD_BCRYPT);
$ids = [];
foreach ([
    ['Admin', 'Ejemplo', 'admin', 'admin', 0, 1],
    ['Prof.', 'Ejemplo', 'profesor', 'profesor', 1, 1],
    ['Estudiante', 'Uno', 'uno', 'estudiante', 1, 1],
    ['Estudiante', 'Dos', 'dos', 'estudiante', 4, 0],
] as [$nombre, $apellido, $cuenta, $rango, $carrera, $mostrar]) {
    $ids[$cuenta] = insertar('usuarios', [
        'nombre' => $nombre, 'apellido' => $apellido, 'correo' => "$cuenta@ejemplo.com", 'clave' => $hash,
        'rango' => $rango, 'carrera' => $carrera, 'universidad' => 1, 'mostrar_nombre' => $mostrar, 'creado' => ahora(),
    ]);
}
foreach ([
    ['profesor', 'Guía de derivadas', 'Reglas básicas y veinte ejercicios resueltos.', 1, 2, 'Matemática II', 1, 48],
    ['uno', 'Resumen de Lógica Matemática', 'Tablas de verdad, equivalencias y demostraciones.', 1, 1, 'Lógica Matemática', 1, 31],
    ['dos', 'Introducción al Derecho Civil', 'Apuntes de las primeras seis clases.', 4, 1, 'Derecho Civil', 1, 22],
    ['uno', 'Redes: práctica 3', 'Configuración de routers paso a paso.', 1, 6, 'Redes', 1, 17],
    ['profesor', 'Teoría General de Sistemas', 'Presentación del primer corte.', 1, 3, 'TGS', 1, 12],
    ['dos', 'Contabilidad: asientos de diario', 'Ejercicios con respuestas.', 7, 2, 'Contabilidad I', 1, 9],
    ['uno', 'Escuelas psicológicas', 'Cuadro comparativo para estudiar.', 5, 1, 'Psicología General', 1, 5],
    ['uno', 'Borrador del informe de pasantías', 'Todavía le falta la conclusión.', 1, 9, 'Pasantías', 0, 0],
] as [$cuenta, $titulo, $descripcion, $carrera, $semestre, $materia, $publico, $descargas]) {
    $contenido = pdf_ejemplo($titulo);
    $archivo = bin2hex(random_bytes(20));
    file_put_contents(ruta_archivo($archivo), $contenido);
    $d = compact('titulo', 'descripcion', 'carrera', 'semestre', 'materia', 'publico') + ['profesor' => ''];
    insertar('documentos', $d + [
        'usuario_id' => $ids[$cuenta], 'archivo' => $archivo, 'nombre_original' => "$titulo.pdf", 'extension' => 'pdf',
        'tamano' => strlen($contenido), 'descargas' => $descargas, 'busqueda' => texto_busqueda($d), 'creado' => ahora(),
    ]);
}
echo "Datos de ejemplo cargados.\nCuentas: admin@, profesor@, uno@ y dos@ejemplo.com\nContraseña de todas: $clave\n";
