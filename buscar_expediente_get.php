<?php
if (!isset($_GET['reparticion'], $_GET['num_exp'], $_GET['ano'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Faltan parámetros']);
    exit;
}

$num_exp_raw = trim($_GET['num_exp'] ?? '');
$reparticion = strtoupper(trim($_GET['reparticion'] ?? ''));
$num_exp = str_pad($num_exp_raw, 6, "0", STR_PAD_LEFT);
$ano = trim($_GET['ano'] ?? '');

function consultar_expediente($sufijo) {
    global $reparticion, $num_exp, $ano;

    $nroexpediente = "{$reparticion}-{$num_exp}-{$ano}-{$sufijo}";
    $datos = ["nroexpediente" => $nroexpediente];
    $jsonDatos = json_encode($datos);

    $url = "https://soa.sanjuan.gob.ar/ConsultaExpCatastroMineria";
    $usuario = "16666407.DNI.M.ws_exp_catastro_mineria";
    $password = "DD756BFA3F3F25E4";

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonDatos);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_USERPWD, "$usuario:$password");

    $respuesta = curl_exec($ch);
    $estado = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $datos_respuesta = $respuesta === false ? null : json_decode($respuesta, true);
    if ($estado === 404 && $respuesta !== false) {
        return ["respuesta_json" => [], "nroexpediente" => $nroexpediente];
    }
    if ($estado < 200 || $estado >= 300 || !is_array($datos_respuesta) || isset($datos_respuesta['error'])) {
        error_log("Error consultando SIGED: HTTP $estado o respuesta inválida.");
        return null;
    }

    return [
        "respuesta_json" => $datos_respuesta,
        "nroexpediente" => $nroexpediente
    ];
}


$consultaFallida = false;
foreach (['EXP', 'EXP-CATEO', 'HIST', 'EXP-MANIF'] as $sufijo) {
    $res = consultar_expediente($sufijo);
    if ($res === null) {
        $consultaFallida = true;
        continue;
    }
    $data = $res['respuesta_json'];
    if (!empty($data['expediente'])) {
        $data['expediente']['nroexpediente_usado'] = $res['nroexpediente'];
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}

header('Content-Type: application/json');
if ($consultaFallida) {
    http_response_code(502);
    echo json_encode(['error' => 'No se pudo consultar SIGED. Intente nuevamente.']);
    exit;
}

http_response_code(404);
echo json_encode(["error" => "Expediente no encontrado."]);
?>
