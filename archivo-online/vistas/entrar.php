<section class="tarjeta angosta">
  <h1>Iniciar sesión</h1>
  <?php if ($errores): ?><p class="error caja" role="alert"><?= e($errores['general']) ?></p><?php endif ?>
  <form method="post" action="/entrar">
    <?= campo_csrf() ?>
    <?php parcial('_campo', ['n' => 'correo', 'etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'valor' => $correo, 'extra' => 'required autocomplete="email"']);
    parcial('_campo', ['n' => 'clave', 'etiqueta' => 'Contraseña', 'tipo' => 'password', 'extra' => 'required autocomplete="current-password"']); ?>
    <button class="boton">Iniciar sesión</button>
  </form>
  <p class="cierre"><a href="/recuperar">¿Olvidaste la contraseña?</a><a href="/registro">Crear cuenta</a></p>
</section>
