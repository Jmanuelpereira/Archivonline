<section class="tarjeta angosta">
  <h1>Recuperar contraseña</h1>
  <p class="intro">Escribe tu correo y te enviamos un enlace para elegir una nueva.</p>
  <form method="post" action="/recuperar">
    <?= campo_csrf() ?>
    <?php parcial('_campo', ['n' => 'correo', 'etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'error' => $errores['correo'] ?? null, 'extra' => 'required autocomplete="email"']); ?>
    <button class="boton">Enviar enlace</button>
  </form>
  <p class="cierre"><a href="/entrar">Volver a iniciar sesión</a></p>
</section>
