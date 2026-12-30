<?php
// Crea las tablas y, si se indica un correo, la cuenta de administrador:
//   php bin/instalar.php [correo-del-administrador]
declare(strict_types=1);
require __DIR__ . '/comun.php';

preparar();
echo "Tablas listas.\n";

if ($correo = mb_strtolower($argv[1] ?? '')) {
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        fwrite(STDERR, "Ese correo no es válido.\n");
        exit(1);
    }
    if ($u = fila('SELECT * FROM usuarios WHERE correo = ?', [$correo])) {
        actualizar('usuarios', (int) $u['id'], ['rango' => 'admin', 'activo' => 1]);
        echo "La cuenta $correo ahora es administradora.\n";
    } else {
        $clave = bin2hex(random_bytes(8));
        insertar('usuarios', [
            'nombre' => 'Administrador', 'apellido' => 'Principal', 'correo' => $correo,
            'clave' => password_hash($clave, PASSWORD_BCRYPT), 'rango' => 'admin', 'creado' => ahora(),
        ]);
        echo "Administrador: $correo\nContraseña:    $clave\nCámbiala desde Mi perfil al entrar.\n";
    }
}
