<section class="tarjeta angosta">
  <h1>Denunciar documento</h1>
  <p class="intro"><?= e($doc['titulo']) ?></p>
  <form method="post" action="/documentos/<?= $doc['id'] ?>/denunciar">
    <?= campo_csrf() ?>
    <fieldset><legend>Razón</legend>
      <?php foreach (RAZONES as $n => $razon): ?><label class="casilla"><input type="radio" name="razon" value="<?= $n ?>" required> <span><?= e($razon) ?></span></label><?php endforeach ?>
      <?php if ($errores): ?><p class="error"><?= e($errores['razon']) ?></p><?php endif ?>
    </fieldset>
    <div class="campo"><label for="c-comentario">Explicación <span class="opcional">(opcional)</span></label><textarea id="c-comentario" name="comentario" rows="4" maxlength="1000"><?= e($comentario) ?></textarea></div>
    <button class="boton">Enviar denuncia</button>
  </form>
  <p class="cierre"><a href="/documentos/<?= $doc['id'] ?>">Volver al documento</a></p>
</section>
