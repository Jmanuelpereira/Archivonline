<section class="tarjeta angosta">
  <h1>Contraseña nueva</h1>
  <form method="post" action="/restablecer">
    <?= campo_csrf() ?><input type="hidden" name="token" value="<?= e($token) ?>">
    <?php parcial('_campo', ['n' => 'clave', 'etiqueta' => 'Contraseña nueva', 'tipo' => 'password', 'error' => $errores['clave'] ?? null, 'ayuda' => 'Mínimo 8 caracteres.', 'extra' => 'required minlength="8" autocomplete="new-password"']); ?>
    <button class="boton">Guardar contraseña</button>
  </form>
</section>
