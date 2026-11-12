<?php
function coordenadas_cantera_para_reporte(array $punto): array {
    // El guardado anterior almacenaba NORTE como X y ESTE como Y.
    if ($punto['x'] >= 6000000 && $punto['x'] < 7000000
        && $punto['y'] >= 2000000 && $punto['y'] < 3000000) {
        return ['x' => $punto['y'], 'y' => $punto['x']];
    }

    return $punto;
}
