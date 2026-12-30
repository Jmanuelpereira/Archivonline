<?php $enlace = fn(int $p) => '/documentos?' . e(http_build_query(array_filter($f) + ['pagina' => $p]));
$hay_filtro = $f['q'] !== '' || $f['carrera'] || $f['semestre'] || $f['materia'] !== ''; ?>
<div class="ancho pagina">
  <h1>Documentos públicos</h1>
  <form class="filtros" action="/documentos" role="search">
    <div class="campo crece"><label for="q">Buscar</label><input id="q" name="q" type="search" value="<?= e($f['q']) ?>" placeholder="Título, tema o profesor"></div>
    <div class="campo"><label for="f-carrera">Carrera</label><select id="f-carrera" name="carrera"><?= opciones(CARRERAS, $f['carrera'], 'Todas') ?></select></div>
    <div class="campo"><label for="f-semestre">Semestre</label><select id="f-semestre" name="semestre"><?= opciones(SEMESTRES, $f['semestre'], 'Todos') ?></select></div>
    <div class="campo"><label for="f-materia">Materia</label><select id="f-materia" name="materia"><?= opciones(materias(), $f['materia'], 'Todas') ?></select></div>
    <div class="campo"><label for="f-orden">Ordenar por</label><select id="f-orden" name="orden"><?= opciones(['descargas' => 'Más descargados'], $f['orden'], 'Más recientes') ?></select></div>
    <button class="boton">Buscar</button>
  </form>
  <p class="resultado"><?= $total === 1 ? '1 documento' : "$total documentos" ?><?php if ($hay_filtro): ?> · <a href="/documentos">Quitar filtros</a><?php endif ?></p>
  <?php if ($docs) {
      parcial('_lista', ['docs' => $docs]);
  } else { ?>
    <div class="vacio"><p><?= $hay_filtro ? 'Nada coincide con esa búsqueda. Prueba con menos filtros.' : 'Todavía no hay documentos en esta página.' ?></p><a class="boton" href="/subir">Subir documento</a></div>
  <?php } ?>
  <?php if ($paginas > 1): ?>
    <nav class="paginas" aria-label="Páginas">
      <?php if ($pagina > 1): ?><a rel="prev" href="<?= $enlace($pagina - 1) ?>">Anterior</a><?php endif ?>
      <span>Página <?= $pagina ?> de <?= $paginas ?></span>
      <?php if ($pagina < $paginas): ?><a rel="next" href="<?= $enlace($pagina + 1) ?>">Siguiente</a><?php endif ?>
    </nav>
  <?php endif ?>
</div>
