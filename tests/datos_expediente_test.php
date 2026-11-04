<?php
require_once __DIR__ . '/../datos_expediente.php';

function verificar($condicion, $mensaje) {
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$datos = [
    'carga_manual' => '1', 'reparticion' => ' dm ', 'num_exp' => '123',
    'ano' => '2024', 'tipo_expediente_manual' => 'HIST',
    'iniciador' => ' Titular / Asunto ', 'denominacion' => 'Mina',
    'nroexpediente_usado' => 'NO-CONFIAR-EN-ESTE-VALOR'
];
foreach (['EXP', 'EXP-CATEO', 'HIST', 'EXP-MANIF'] as $tipo) {
    $datos['tipo_expediente_manual'] = $tipo;
    [$numero, $observaciones] = datos_expediente($datos, true);
    verificar($numero === "DM-000123-2024-$tipo", 'Identificador manual incorrecto');
    verificar(strpos($observaciones, 'Carga manual:') === 0, 'Falta procedencia manual');
    verificar(strpos($observaciones, 'Titular / Asunto') !== false, 'Falta iniciador');
}
verificar(datos_expediente(['nroexpediente_usado' => 'DM-000123-2024-EXP'])
    === ['DM-000123-2024-EXP', ''], 'Cambió el flujo SIGED');

foreach (['iniciador', 'denominacion', 'tipo_expediente_manual', 'reparticion', 'ano', 'num_exp'] as $campo) {
    $invalido = $datos;
    $invalido[$campo] = ' ';
    $codigo = 'require ' . var_export(__DIR__ . '/../datos_expediente.php', true)
        . '; datos_expediente(' . var_export($invalido, true) . ', true); echo "ACEPTADO";';
    $salida = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($codigo));
    verificar(strpos($salida, 'ACEPTADO') === false && strlen($salida) > 0, "Se aceptó $campo vacío");
}
foreach (['tipo_expediente_manual' => 'OTRO', 'ano' => '2101', 'num_exp' => 'abc', 'reparticion' => 'DM-EXP'] as $campo => $valor) {
    $invalido = $datos;
    $invalido[$campo] = $valor;
    $codigo = 'require ' . var_export(__DIR__ . '/../datos_expediente.php', true)
        . '; datos_expediente(' . var_export($invalido, true) . '); echo "ACEPTADO";';
    $salida = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($codigo));
    verificar(strpos($salida, 'ACEPTADO') === false && strlen($salida) > 0, "Se aceptó $campo inválido");
}
echo "OK: normalización, procedencia, flujo SIGED y rechazo de datos manuales incompletos o inválidos.\n";
