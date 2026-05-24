<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

$apiToken = "BIeerB05UhwD4rQHkv4QPWRx0sRZP7AW7DGbpTcGUeWxQMMZYo";

// Obtener los datos del POST
$tipo = $_POST['tipo'] ?? '';
$numero = $_POST['numero'] ?? '';

if (empty($tipo) || empty($numero)) {
    http_response_code(400);
    echo json_encode(['error' => 'Parámetros incompletos']);
    exit;
}

// Validar el tipo de consulta
if (!in_array($tipo, ['dni', 'ruc'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Tipo de consulta no válido']);
    exit;
}

// Validar el número según el tipo
if ($tipo === 'dni' && strlen($numero) !== 8) {
    http_response_code(400);
    echo json_encode(['error' => 'DNI debe tener 8 dígitos']);
    exit;
}

if ($tipo === 'ruc' && strlen($numero) !== 11) {
    http_response_code(400);
    echo json_encode(['error' => 'RUC debe tener 11 dígitos']);
    exit;
}

// Construir la URL de la API
$url = "https://api.perufacturacion.com/api?api_token=$apiToken&json=$tipo&id=$numero";

// Inicializar cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

// Ejecutar la consulta
$response = curl_exec($ch);

// Verificar errores
if (curl_errno($ch)) {
    http_response_code(500);
    echo json_encode(['error' => 'Error en la conexión: ' . curl_error($ch)]);
    curl_close($ch);
    exit;
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    http_response_code($httpCode);
    echo json_encode(['error' => 'Error en la API externa', 'code' => $httpCode]);
    exit;
}

// Devolver la respuesta de la API tal cual
echo $response;
?>