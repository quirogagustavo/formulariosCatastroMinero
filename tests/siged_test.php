<?php
$endpoint = __DIR__ . '/../buscar_expediente_get.php';
$base = <<<'PHP'
foreach (['CURLOPT_RETURNTRANSFER', 'CURLOPT_CONNECTTIMEOUT', 'CURLOPT_TIMEOUT', 'CURLOPT_POST',
    'CURLOPT_POSTFIELDS', 'CURLOPT_HTTPHEADER', 'CURLOPT_USERPWD', 'CURLINFO_HTTP_CODE'] as $i => $constante) {
    define($constante, $i);
}
$intentos = 0;
function curl_init($url) { return true; }
function curl_setopt($ch, $opcion, $valor) { return true; }
function curl_exec($ch) {
    global $intentos, $caso;
    $intentos++;
    if ($caso === 'red') return false;
    if ($caso === 'json_invalido') return '<html>Error</html>';
    if ($caso === 'error_antes_encontrado' && $intentos === 1) {
        return '{"errorMessage":"Unexpected error executing if-then-else expression","errorCode":"OSB-382520"}';
    }
    if ($caso === 'error_antes_encontrado' && $intentos === 2) return '{"expediente":{"iniciador":"Titular"}}';
    if ($caso === 'encontrado' && $intentos === 4) return '{"expediente":{"iniciador":"Titular"}}';
    return '{"expediente":null}';
}
function curl_getinfo($ch, $opcion) {
    global $caso, $intentos;
    if ($caso === 'red') return 0;
    if ($caso === 'http_error') return 503;
    if (in_array($caso, ['error_antes_encontrado', 'error_y_ausentes'], true) && $intentos === 1) return 500;
    if ($caso === 'no_encontrado_http') return 404;
    return 200;
}
function curl_close($ch) {}
$_GET = ['reparticion' => 'DM', 'num_exp' => '123', 'ano' => '2024'];
register_shutdown_function(function () {
    global $intentos;
    echo "\n" . json_encode(['estado' => http_response_code() ?: 200, 'intentos' => $intentos]);
});
PHP;

foreach ([
    'encontrado' => [200, 4], 'no_encontrado' => [404, 4], 'no_encontrado_http' => [404, 4],
    'red' => [502, 4], 'http_error' => [502, 4], 'json_invalido' => [502, 4],
    'error_antes_encontrado' => [200, 2], 'error_y_ausentes' => [502, 4]
] as $caso => [$estado, $intentos]) {
    $codigo = '$caso = ' . var_export($caso, true) . ';' . $base
        . 'require ' . var_export($endpoint, true) . ';';
    $salida = shell_exec(escapeshellarg(PHP_BINARY) . ' -n -r ' . escapeshellarg($codigo));
    $lineas = explode("\n", trim($salida));
    $resultado = json_decode(array_pop($lineas), true);
    if ($resultado !== ['estado' => $estado, 'intentos' => $intentos]) {
        throw new RuntimeException("Respuesta incorrecta para $caso: $salida");
    }
    $respuesta = json_decode(implode("\n", $lineas), true);
    if ($estado === 200) {
        $sufijo = $caso === 'error_antes_encontrado' ? 'EXP-CATEO' : 'EXP-MANIF';
        if (($respuesta['expediente']['nroexpediente_usado'] ?? '') !== "DM-000123-2024-$sufijo") {
            throw new RuntimeException("No se completó el expediente para $caso.");
        }
    } elseif (empty($respuesta['error'])) {
        throw new RuntimeException("No se informó el error en $caso");
    }
}
echo "OK: cuatro sufijos, expediente ausente y errores HTTP, de red y JSON (servicio simulado).\n";
