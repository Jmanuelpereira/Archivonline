<section class="tarjeta">
  <h1>Crear cuenta</h1>
  <p class="intro">Con tu cuenta puedes descargar documentos y compartir los tuyos.</p>
  <form method="post" action="/registro">
    <?= campo_csrf() ?>
    <?php parcial('_personales', compact('d', 'errores'));
    parcial('_campo', ['n' => 'correo', 'etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'valor' => $d['correo'] ?? '', 'error' => $errores['correo'] ?? null, 'extra' => 'required maxlength="190" autocomplete="email"']);
    parcial('_campo', ['n' => 'clave', 'etiqueta' => 'Contraseña', 'tipo' => 'password', 'error' => $errores['clave'] ?? null, 'ayuda' => 'Mínimo 8 caracteres.', 'extra' => 'required minlength="8" autocomplete="new-password"']); ?>
    <button class="boton">Crear cuenta</button>
  </form>
  <p class="cierre">¿Ya tienes cuenta? <a href="/entrar">Inicia sesión</a></p>
</section>
