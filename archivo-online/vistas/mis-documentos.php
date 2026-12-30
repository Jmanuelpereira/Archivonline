<div class="ancho pagina">
  <div class="titulo-fila"><h1>Mis documentos</h1><a class="boton" href="/subir">Subir documento</a></div>
  <?php if ($docs) {
      parcial('_lista', ['docs' => $docs, 'propios' => true]);
  } else { ?>
    <div class="vacio"><p>Aquí verás los documentos que subas, públicos y privados.</p></div>
  <?php } ?>
</div>
