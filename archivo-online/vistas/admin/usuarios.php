<div class="ancho pagina">
  <h1>Administrar</h1>
  <?php parcial('admin/_pestanas', ['activa' => 'usuarios']) ?>
  <form class="filtros" action="/admin/usuarios" role="search"><div class="campo crece"><label for="q">Buscar usuario</label><input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Nombre o correo"></div><button class="boton">Buscar</button></form>
  <?php if (!$usuarios): ?><div class="vacio"><p>Ningún usuario coincide.</p></div><?php endif ?>
  <?php foreach ($usuarios as $x): $yo = $x['id'] == usuario()['id']; ?>
    <div class="panel usuario">
      <div><strong><?= e("{$x['nombre']} {$x['apellido']}") ?></strong><p class="tenue"><?= e($x['correo']) ?> · <?= $x['documentos'] ?> <?= $x['documentos'] == 1 ? 'documento' : 'documentos' ?> · desde <?= fecha($x['creado']) ?></p></div>
      <?php if ($yo): ?><span class="sello">Tu cuenta</span><?php else: ?>
      <form method="post" action="/admin/usuarios/<?= $x['id'] ?>"><?= campo_csrf() ?>
        <label class="oculto" for="r<?= $x['id'] ?>">Rango</label><select id="r<?= $x['id'] ?>" name="rango"><?php foreach (RANGOS as $r => $t): ?><option value="<?= $r ?>"<?= $r === $x['rango'] ? ' selected' : '' ?>><?= $t ?></option><?php endforeach ?></select>
        <label class="oculto" for="e<?= $x['id'] ?>">Estado</label><select id="e<?= $x['id'] ?>" name="activo"><option value="1">Activo</option><option value="0"<?= $x['activo'] ? '' : ' selected' ?>>Suspendido</option></select>
        <button class="boton secundario">Guardar</button></form><?php endif ?>
    </div>
  <?php endforeach ?>
</div>
