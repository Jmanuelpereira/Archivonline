<?php // Campo de formulario: $n nombre, $etiqueta, $valor, $error, $tipo, $extra (atributos), $ayuda
$tipo ??= 'text'; $valor ??= ''; $error ??= null; $extra ??= ''; $ayuda ??= null; ?>
<div class="campo">
  <label for="c-<?= $n ?>"><?= e($etiqueta) ?></label>
  <input id="c-<?= $n ?>" name="<?= $n ?>" type="<?= $tipo ?>" value="<?= e($valor) ?>" <?= $extra ?><?= $error || $ayuda ? " aria-describedby=\"a-$n\"" : '' ?><?= $error ? ' aria-invalid="true"' : '' ?>>
  <?php if ($error || $ayuda): ?><p id="a-<?= $n ?>" class="<?= $error ? 'error' : 'ayuda' ?>"><?= e($error ?: $ayuda) ?></p><?php endif ?>
</div>
