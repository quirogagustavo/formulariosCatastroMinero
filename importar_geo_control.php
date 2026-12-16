<?php
/**
 * Control para importar GeoJSON / Shapefile (ver importar_geo.js).
 * Definir antes de incluir:
 *   $geo_id      id del <input type="file">
 *   $geo_funcion función JS que recibe el botón
 *   $geo_titulo  título del control
 *   $geo_ayuda   qué geometría se espera
 */
?>
<div class="border rounded bg-light p-3 my-3">
  <label for="<?= $geo_id ?>" class="form-label fw-bold"><?= $geo_titulo ?></label>
  <div class="input-group">
    <input type="file" id="<?= $geo_id ?>" class="form-control" multiple accept=".geojson,.json,.zip,.shp,.shx,.dbf,.prj,.cpg">
    <button type="button" class="btn btn-primary" onclick="<?= $geo_funcion ?>(this)">Importar</button>
  </div>
  <small class="text-muted">
    <?= $geo_ayuda ?><br>
    GeoJSON (<code>.geojson</code>, <code>.json</code>) o Shapefile: un <code>.zip</code>, o juntos los archivos <code>.shp</code>, <code>.shx</code>, <code>.dbf</code> y <code>.prj</code>.
    Se guarda en POSGAR 2007: si el archivo indica su sistema se convierte desde ese; si no, se toma el sistema seleccionado en el formulario (o WGS84 si son lat/lon).
  </small>
</div>
