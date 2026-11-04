<?php
function datos_expediente(array $datos, bool $requiere_denominacion = false): array {
    $expediente = $datos['nroexpediente_usado'] ?? '';
    if (($datos['carga_manual'] ?? '0') !== '1') {
        return [$expediente, ''];
    }

    foreach (['reparticion', 'num_exp', 'ano', 'tipo_expediente_manual', 'iniciador'] as $campo) {
        if (!isset($datos[$campo]) || !is_string($datos[$campo]) || trim($datos[$campo]) === '') {
            http_response_code(400);
            exit('Faltan datos mínimos del expediente para la carga manual.');
        }
    }
    $reparticion = strtoupper(trim($datos['reparticion']));
    $numero = trim($datos['num_exp']);
    $ano = trim($datos['ano']);
    $tipo = $datos['tipo_expediente_manual'];
    if (!preg_match('/^[A-Z0-9]+$/', $reparticion)
        || !preg_match('/^[0-9]+$/', $numero)
        || !preg_match('/^[0-9]{4}$/', $ano) || (int)$ano < 1900 || (int)$ano > 2100
        || !in_array($tipo, ['EXP', 'EXP-CATEO', 'HIST', 'EXP-MANIF'], true)) {
        http_response_code(400);
        exit('Identificación de expediente inválida para la carga manual.');
    }
    if ($requiere_denominacion
        && (!isset($datos['denominacion']) || !is_string($datos['denominacion']) || trim($datos['denominacion']) === '')) {
        http_response_code(400);
        exit('Falta la denominación para la carga manual.');
    }

    // Reconstruir en el servidor: no confiar en el identificador oculto enviado.
    $expediente = $reparticion . '-' . str_pad($numero, 6, '0', STR_PAD_LEFT) . '-' . $ano . '-' . $tipo;
    $observaciones = 'Carga manual: expediente no encontrado en la consulta. Iniciador / Asunto: '
        . trim($datos['iniciador']);
    return [$expediente, $observaciones];
}
