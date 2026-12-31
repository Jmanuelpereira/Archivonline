<?php $u = usuario(); $aviso = aviso(); $aqui = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$enlace = fn(string $ruta, string $texto) => '<a href="' . $ruta . '"' . ($aqui === $ruta ? ' aria-current="page"' : '') . '>' . $texto . '</a>'; ?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $titulo === 'Archivo Online' ? 'Archivo Online' : e($titulo) . ' · Archivo Online' ?></title>
<meta name="description" content="Comparte y encuentra apuntes, guías y trabajos universitarios por carrera, semestre y materia.">
<link rel="icon" type="image/svg+xml" href="/assets/icono.svg">
<link rel="apple-touch-icon" href="/assets/icono.png">
<link rel="stylesheet" href="/assets/estilos.css">
<script src="/assets/app.js" defer></script>
</head>
<body>
<a class="saltar" href="#contenido">Ir al contenido</a>
<header class="cabecera">
  <div class="ancho">
    <a class="logo" href="/"><img src="/assets/logo.svg" alt="Archivo Online" width="410" height="96"></a>
    <button class="menu-boton" type="button" aria-expanded="false" aria-controls="menu">Menú</button>
    <nav id="menu" aria-label="Principal">
      <?= $enlace('/documentos', 'Documentos') ?>
      <?php if ($u): ?>
        <?= $enlace('/mis-documentos', 'Mis documentos') ?>
        <?php if ($u['rango'] === 'admin'): ?><?= $enlace('/admin', 'Administrar') ?><?php endif ?>
        <?= $enlace('/perfil', e($u['nombre'])) ?>
        <form method="post" action="/salir"><?= campo_csrf() ?><button class="enlace">Salir</button></form>
        <a class="boton claro" href="/subir">Subir documento</a>
      <?php else: ?>
        <?= $enlace('/entrar', 'Iniciar sesión') ?>
        <a class="boton claro" href="/registro">Crear cuenta</a>
      <?php endif ?>
    </nav>
  </div>
</header>
<?php if ($aviso): ?><div class="aviso" role="status"><p class="ancho"><?= e($aviso) ?></p></div><?php endif ?>
<main id="contenido"><?= $contenido ?></main>
<footer class="pie">
  <div class="ancho">
    <blockquote>Dios bendice a quienes no siguen malos consejos, ni andan en malas compañías, ni se juntan con los que se burlan de Dios. <cite>Salmos 1:1</cite></blockquote>
    <p>Archivo Online, un proyecto de José Pereira. De 2014, hecho de nuevo.</p>
  </div>
</footer>
</body>
</html>
