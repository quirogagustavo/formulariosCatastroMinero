<?php
require_once __DIR__ . '/../coordenadas_canteras.php';

function verificar_coordenadas($condicion, $mensaje) {
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$esperado = ['x' => '2492370.91', 'y' => '6677723.79'];
$historico = ['x' => '6677723.79', 'y' => '2492370.91'];
verificar_coordenadas(coordenadas_cantera_para_reporte($historico) === $esperado,
    'No se corrigió el orden del registro histórico');
verificar_coordenadas(coordenadas_cantera_para_reporte($esperado) === $esperado,
    'Se alteró un registro que ya estaba en ESTE, NORTE');
verificar_coordenadas($historico['x'] === '6677723.79', 'Se modificó el dato original');

foreach ([
    ['x' => 6000000, 'y' => 2000000],
    ['x' => 6999999.99, 'y' => 2999999.99]
] as $punto) {
    verificar_coordenadas(coordenadas_cantera_para_reporte($punto)
        === ['x' => $punto['y'], 'y' => $punto['x']], 'Error en límites del rango histórico');
}
foreach ([
    ['x' => 7000000, 'y' => 2492370.91],
    ['x' => 6677723.79, 'y' => 3000000],
    ['x' => 5999999.99, 'y' => 2492370.91],
    ['x' => 6677723.79, 'y' => 1999999.99]
] as $punto) {
    verificar_coordenadas(coordenadas_cantera_para_reporte($punto) === $punto,
        'Se intercambiaron valores fuera del patrón histórico conocido');
}

$puntos = [
    ['x' => 6677723.79, 'y' => 2492370.91],
    ['x' => 6677723.79, 'y' => 2492470.91],
    ['x' => 6677623.79, 'y' => 2492470.91]
];
$guardado = file_get_contents(__DIR__ . '/../guardar_formulario_solicitud_canteras.php');
verificar_coordenadas(preg_match('/\$coords = array_map\(function\(\$p\) \{.*?\}, \$puntos\);/s', $guardado, $bloque) === 1,
    'No se encontró la construcción de coordenadas del guardado');
eval($bloque[0]);
verificar_coordenadas($coords === [
    '2492370.91 6677723.79',
    '2492470.91 6677723.79',
    '2492470.91 6677623.79'
], 'Las nuevas geometrías no se construyen en ESTE, NORTE o se alteró la secuencia');
foreach ($puntos as $indice => $punto) {
    $reporte = coordenadas_cantera_para_reporte($punto);
    verificar_coordenadas($coords[$indice] === "{$reporte['x']} {$reporte['y']}",
        'La presentación histórica y el guardado nuevo no coinciden');
}

foreach (['reporte_solicitud_canteras.php', 'exportar_solicitud_canteras.php'] as $archivo) {
    $contenido = file_get_contents(__DIR__ . '/../' . $archivo);
    verificar_coordenadas(strpos($contenido, "require_once 'coordenadas_canteras.php';") !== false
        && strpos($contenido, '$points[] = coordenadas_cantera_para_reporte($p);') !== false,
        "Falta integrar la compatibilidad histórica en $archivo");
    verificar_coordenadas(strpos($contenido, 'ESTE (X)</th>') < strpos($contenido, 'NORTE (Y)</th>'),
        "Las columnas no están en ESTE, NORTE en $archivo");
}
echo "OK: canteras históricas y nuevas en ESTE, NORTE; sin alterar la secuencia de vértices.\n";
