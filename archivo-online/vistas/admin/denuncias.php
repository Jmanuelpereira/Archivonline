<div class="ancho pagina">
  <h1>Administrar</h1>
  <?php parcial('admin/_pestanas', ['activa' => 'denuncias']) ?>
  <?php if (!$denuncias): ?><div class="vacio"><p>No hay denuncias pendientes.</p></div><?php endif ?>
  <?php foreach ($denuncias as $x): ?>
    <div class="panel denuncia">
      <h2><a href="/documentos/<?= $x['documento_id'] ?>"><?= e($x['titulo']) ?></a></h2>
      <p><strong><?= e(RAZONES[$x['razon']]) ?></strong><?= $x['comentario'] !== '' ? ': ' . e($x['comentario']) : '' ?></p>
      <p class="tenue"><?= e($x['correo']) ?> · <?= fecha($x['creado']) ?></p>
      <div class="acciones">
        <form method="post" action="/admin/denuncias/<?= $x['id'] ?>"><?= campo_csrf() ?><button class="boton secundario" name="accion" value="descartar">Descartar denuncia</button></form>
        <form method="post" action="/admin/denuncias/<?= $x['id'] ?>" data-confirmar="¿Eliminar el documento denunciado? No se puede recuperar."><?= campo_csrf() ?><input type="hidden" name="accion" value="eliminar"><button class="enlace peligro">Eliminar documento</button></form>
      </div>
    </div>
  <?php endforeach ?>
</div>
