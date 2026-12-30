# Archivo Online

Biblioteca de documentos universitarios: los estudiantes comparten y encuentran
apuntes por carrera, semestre y materia. Es la versión nueva del proyecto de 2014;
el original se conserva sin cambios en `../Archivonline`.

## Probarlo en tu computadora

Necesitas PHP 8.1 o superior con `pdo_sqlite`, `mbstring` y `fileinfo`. No hay nada más que instalar.

```
php bin/demo.php
php -d upload_max_filesize=20M -d post_max_size=24M -S localhost:8000 -t public public/index.php
```

Abre http://localhost:8000. `demo.php` crea cuentas y documentos inventados y muestra la contraseña.
Para empezar de cero, borra `datos/archivo.sqlite` y `datos/documentos/`.

## Publicarlo

1. Sube esta carpeta al hosting. Lo ideal es que la raíz web apunte a `public/`; si no se puede,
   el `.htaccess` incluido redirige hacia allí (requiere Apache o LiteSpeed). Debe ir en la raíz de
   un dominio o subdominio, no en una subcarpeta, y con HTTPS.
2. Copia `config.ejemplo.php` como `config.local.php` y pon tu dirección, la base MySQL y el correo.
3. Crea las tablas y tu cuenta de administrador: `php bin/instalar.php tu@correo.com`
4. Comprueba que `https://tudominio.com/config.local.php` y `/datos/archivo.sqlite` den "no existe".

No ejecutes `demo.php` en el sitio publicado. Haz copias de la base de datos y de `datos/documentos/`.

## Cómo está organizado

- `public/`: lo único visible desde internet. `index.php` tiene la lista de rutas.
- `src/`: base de datos, cuentas, archivos y búsqueda. `controladores/` tiene la lógica de cada página.
- `vistas/`: el HTML.
- `src/catalogo.php`: carreras, universidades y materias sugeridas.
- `datos/`: base SQLite y documentos subidos. No se guarda en git.

## Pruebas

`php tests/prueba.php` levanta el sitio con datos temporales y lo recorre completo.

## Decisiones

- Los documentos se buscan sin cuenta, pero hay que iniciar sesión para verlos y descargarlos.
- Ya no se piden cédula, teléfono ni sexo.
- Un administrador asigna el rango de profesor; nadie puede dárselo a sí mismo.
- Los documentos privados solo los ve su dueño, ni siquiera el administrador desde el sitio.
- Pendiente del original: créditos, pedidos de impresión, mensajes, noticias y foto de perfil.
- Pendiente antes de abrirlo a mucha gente: confirmar el correo al registrarse.
