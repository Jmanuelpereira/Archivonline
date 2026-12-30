<section class="portada">
  <div class="ancho">
    <h1>Los apuntes de tu carrera, archivados.</h1>
    <p>Guías, resúmenes y trabajos que otros estudiantes ya compartieron.</p>
    <form class="buscador" action="/documentos" role="search">
      <label class="oculto" for="q">Buscar documentos</label>
      <input id="q" name="q" type="search" placeholder="Busca una materia, un tema o un profesor">
      <button class="boton amarillo">Buscar</button>
    </form>
  </div>
</section>
<section class="ancho carpetas" aria-label="Carreras">
  <?php foreach (CARRERAS as $n => $carrera): $c = (int) ($conteo[$n] ?? 0); ?>
    <a class="carpeta" href="/documentos?carrera=<?= $n ?>"><strong><?= e($carrera) ?></strong><span><?= $c === 0 ? 'Vacía por ahora' : ($c === 1 ? '1 documento' : "$c documentos") ?></span></a>
  <?php endforeach ?>
</section>
<section class="ancho pagina">
  <div class="titulo-fila"><h2>Recién archivados</h2><?php if ($recientes): ?><a href="/documentos">Ver todos</a><?php endif ?></div>
  <?php if ($recientes) {
      parcial('_lista', ['docs' => $recientes]);
  } else { ?>
    <div class="vacio"><p>Todavía no hay documentos públicos. El primero puede ser tuyo.</p><a class="boton" href="/subir">Subir documento</a></div>
  <?php } ?>
</section>
