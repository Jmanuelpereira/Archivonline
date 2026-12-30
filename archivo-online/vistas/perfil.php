<div class="ancho pagina">
  <h1>Mi perfil</h1>
  <p class="intro"><?= e($d['correo']) ?> · <?= e(RANGOS[$d['rango']]) ?></p>
  <div class="columnas">
    <form class="panel" method="post" action="/perfil">
      <h2>Tus datos</h2>
      <?= campo_csrf() ?>
      <?php parcial('_personales', compact('d', 'errores')) ?>
      <label class="casilla"><input type="checkbox" name="mostrar_nombre" value="1"<?= $d['mostrar_nombre'] ? ' checked' : '' ?>> <span>Mostrar mi nombre en los documentos que comparto</span></label>
      <button class="boton">Guardar perfil</button>
    </form>
    <form class="panel" method="post" action="/perfil/clave">
      <h2>Cambiar contraseña</h2>
      <?= campo_csrf() ?>
      <?php parcial('_campo', ['n' => 'actual', 'etiqueta' => 'Contraseña actual', 'tipo' => 'password', 'error' => $errores['actual'] ?? null, 'extra' => 'required autocomplete="current-password"']);
      parcial('_campo', ['n' => 'clave', 'etiqueta' => 'Contraseña nueva', 'tipo' => 'password', 'error' => $errores['clave'] ?? null, 'ayuda' => 'Mínimo 8 caracteres.', 'extra' => 'required minlength="8" autocomplete="new-password"']); ?>
      <button class="boton">Cambiar contraseña</button>
    </form>
  </div>
</div>
