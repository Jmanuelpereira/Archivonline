<div class="par">
<?php parcial('_campo', ['n' => 'nombre', 'etiqueta' => 'Nombre', 'valor' => $d['nombre'] ?? '', 'error' => $errores['nombre'] ?? null, 'extra' => 'required maxlength="80" autocomplete="given-name"']);
parcial('_campo', ['n' => 'apellido', 'etiqueta' => 'Apellido', 'valor' => $d['apellido'] ?? '', 'error' => $errores['apellido'] ?? null, 'extra' => 'required maxlength="80" autocomplete="family-name"']); ?>
</div>
<div class="campo"><label for="c-universidad">Universidad <span class="opcional">(opcional)</span></label><select id="c-universidad" name="universidad"><?= opciones(UNIVERSIDADES, $d['universidad'] ?? '', 'Escoge una universidad') ?></select></div>
<div class="par">
  <div class="campo"><label for="c-carrera">Carrera <span class="opcional">(opcional)</span></label><select id="c-carrera" name="carrera"><?= opciones(CARRERAS, $d['carrera'] ?? '', 'Selecciona tu carrera') ?></select></div>
  <div class="campo"><label for="c-semestre">Semestre <span class="opcional">(opcional)</span></label><select id="c-semestre" name="semestre"><?= opciones(SEMESTRES, $d['semestre'] ?? '', 'Semestre') ?></select></div>
</div>
