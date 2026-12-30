<?php $visible = isset(VISIBLES[$doc['extension']]); ?>
<article class="ancho pagina">
  <p class="migas"><a href="/documentos">Documentos</a> / <a href="/documentos?carrera=<?= $doc['carrera'] ?>"><?= e(CARRERAS[$doc['carrera']]) ?></a></p>
  <h1><?= e($doc['titulo']) ?></h1>
  <div class="detalle">
    <div>
      <?php if ($doc['descripcion'] !== ''): ?><p class="descripcion"><?= nl2br(e($doc['descripcion'])) ?></p><?php endif ?>
      <?php if (!usuario()): ?>
        <div class="vacio"><p>Inicia sesión para ver y descargar este documento.</p><a class="boton" href="/documentos/<?= $doc['id'] ?>/descargar">Iniciar sesión</a></div>
      <?php elseif ($doc['extension'] === 'pdf'): ?>
        <iframe class="visor" src="/documentos/<?= $doc['id'] ?>/ver" title="Vista previa de <?= e($doc['titulo']) ?>"></iframe>
      <?php elseif ($visible): ?>
        <img class="visor-imagen" src="/documentos/<?= $doc['id'] ?>/ver" alt="Vista previa de <?= e($doc['titulo']) ?>">
      <?php else: ?>
        <div class="vacio"><p>Los archivos .<?= e($doc['extension']) ?> no tienen vista previa. Descárgalo para abrirlo.</p></div>
      <?php endif ?>
    </div>
    <aside class="panel">
      <?php if (usuario()): ?><a class="boton lleno" href="/documentos/<?= $doc['id'] ?>/descargar">Descargar (<?= tamano((int) $doc['tamano']) ?>)</a><?php endif ?>
      <dl>
        <dt>Compartido por</dt><dd><?= e(autor($doc)) ?><?= $doc['rango'] === 'profesor' && $doc['mostrar_nombre'] ? ' <span class="sello">Profesor</span>' : '' ?></dd>
        <dt>Materia</dt><dd><?= e($doc['materia']) ?></dd>
        <?php if ($doc['semestre']): ?><dt>Semestre</dt><dd><?= e(SEMESTRES[$doc['semestre']]) ?></dd><?php endif ?>
        <?php if ($doc['profesor'] !== ''): ?><dt>Profesor</dt><dd><?= e($doc['profesor']) ?></dd><?php endif ?>
        <dt>Fecha</dt><dd><?= fecha($doc['creado']) ?></dd>
        <dt>Archivo</dt><dd><?= e($doc['nombre_original']) ?></dd>
        <dt>Descargas</dt><dd><?= $doc['descargas'] ?></dd>
        <?php if ($propio): ?><dt>Visibilidad</dt><dd><?= $doc['publico'] ? 'Público' : 'Privado: solo lo ves tú' ?></dd><?php endif ?>
      </dl>
      <?php if ($propio): ?>
        <div class="acciones"><a href="/documentos/<?= $doc['id'] ?>/editar">Editar</a>
        <form method="post" action="/documentos/<?= $doc['id'] ?>/eliminar" data-confirmar="¿Eliminar este documento? No se puede recuperar."><?= campo_csrf() ?><button class="enlace peligro">Eliminar</button></form></div>
      <?php elseif (usuario()): ?>
        <div class="acciones"><a href="/documentos/<?= $doc['id'] ?>/denunciar">Denunciar documento</a></div>
      <?php endif ?>
    </aside>
  </div>
</article>
