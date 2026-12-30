<ul class="hojas">
<?php foreach ($docs as $doc): ?>
  <li>
    <span class="tipo t-<?= e($doc['extension']) ?>" aria-hidden="true"><?= e($doc['extension']) ?></span>
    <div>
      <h3><a href="/documentos/<?= $doc['id'] ?>"><?= e($doc['titulo']) ?></a></h3>
      <p><?= e($doc['materia']) ?> · <?= e(CARRERAS[$doc['carrera']]) ?><?= $doc['semestre'] ? ' · ' . e(SEMESTRES[$doc['semestre']]) : '' ?></p>
      <p class="tenue"><?php if (!empty($propios)): ?><?= $doc['publico'] ? 'Público' : '<strong>Privado</strong>' ?><?php else: ?><?= e(autor($doc)) ?><?= $doc['rango'] === 'profesor' && $doc['mostrar_nombre'] ? ' <span class="sello">Profesor</span>' : '' ?><?php endif ?> · <?= fecha($doc['creado']) ?> · <?= $doc['descargas'] ?> <?= $doc['descargas'] == 1 ? 'descarga' : 'descargas' ?></p>
    </div>
    <?php if (!empty($propios)): ?><div class="acciones"><a href="/documentos/<?= $doc['id'] ?>/editar" aria-label="Editar <?= e($doc['titulo']) ?>">Editar</a></div><?php endif ?>
  </li>
<?php endforeach ?>
</ul>
