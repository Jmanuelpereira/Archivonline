<section class="tarjeta">
  <h1><?= $id ? 'Editar documento' : 'Subir documento' ?></h1>
  <form method="post" action="<?= $id ? "/documentos/$id/editar" : '/subir' ?>" enctype="multipart/form-data">
    <?= campo_csrf() ?>
    <?php if (!$id) {
        $tipos = '.' . implode(',.', array_keys(EXTENSIONES));
        parcial('_campo', ['n' => 'archivo', 'etiqueta' => 'Archivo', 'tipo' => 'file', 'error' => $errores['archivo'] ?? (($errores && !isset($errores['archivo'])) ? 'Vuelve a seleccionar el archivo.' : null),
            'ayuda' => 'Documentos, presentaciones, hojas de cálculo, imágenes, zip, rar o pkt. Máximo ' . tamano(limite_subida()) . '.', 'extra' => "required accept=\"$tipos\" data-max=\"" . limite_subida() . '"']);
    }
    parcial('_campo', ['n' => 'titulo', 'etiqueta' => 'Título', 'valor' => $d['titulo'] ?? '', 'error' => $errores['titulo'] ?? null, 'extra' => 'required maxlength="150"']); ?>
    <div class="campo"><label for="c-descripcion">Descripción <span class="opcional">(opcional)</span></label><textarea id="c-descripcion" name="descripcion" rows="3" maxlength="2000"><?= e($d['descripcion'] ?? '') ?></textarea></div>
    <div class="par">
      <div class="campo"><label for="c-carrera">Carrera</label><select id="c-carrera" name="carrera" required<?= isset($errores['carrera']) ? ' aria-invalid="true"' : '' ?>><?= opciones(CARRERAS, $d['carrera'] ?? '', 'Elige una') ?></select><?php if (isset($errores['carrera'])): ?><p class="error"><?= e($errores['carrera']) ?></p><?php endif ?></div>
      <div class="campo"><label for="c-semestre">Semestre <span class="opcional">(opcional)</span></label><select id="c-semestre" name="semestre"><?= opciones(SEMESTRES, $d['semestre'] ?? '', 'Cualquiera') ?></select></div>
    </div>
    <div class="par">
      <?php parcial('_campo', ['n' => 'materia', 'etiqueta' => 'Materia', 'valor' => $d['materia'] ?? '', 'error' => $errores['materia'] ?? null, 'extra' => 'required maxlength="80" list="materias" autocomplete="off"']);
      parcial('_campo', ['n' => 'profesor', 'etiqueta' => 'Profesor', 'ayuda' => 'Opcional.', 'valor' => $d['profesor'] ?? '', 'extra' => 'maxlength="80"']); ?>
    </div>
    <datalist id="materias"><?php foreach (materias() as $m): ?><option value="<?= e($m) ?>"><?php endforeach ?></datalist>
    <fieldset>
      <legend>¿Quién puede verlo?</legend>
      <label class="casilla"><input type="radio" name="publico" value="1"<?= $d['publico'] ? ' checked' : '' ?>> <span><strong>Público.</strong> Aparece en las búsquedas y cualquier usuario puede descargarlo.</span></label>
      <label class="casilla"><input type="radio" name="publico" value="0"<?= $d['publico'] ? '' : ' checked' ?>> <span><strong>Privado.</strong> Solo lo ves tú.</span></label>
    </fieldset>
    <button class="boton"><?= $id ? 'Guardar cambios' : 'Subir documento' ?></button>
  </form>
</section>
