<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error'=>'Solo POST']));
}

$token = getenv('PREVERIX_N8N_TOKEN');
$authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
if ($token ? !hash_equals('Bearer '.$token, $authorization) : !$local) {
    http_response_code(403);
    exit(json_encode(['error'=>'Escritura no autorizada']));
}

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
if ($contentType !== 'application/json') {
    http_response_code(415);
    exit(json_encode(['error'=>'Se requiere application/json']));
}

$datos = json_decode(file_get_contents('php://input'),true);
$resumen = $datos['resumen'] ?? null;
$expediente = find_expediente($pdo, $datos['expediente_id'] ?? null);
if (!$expediente) {
    http_response_code(404);
    exit(json_encode(['error'=>'Expediente no encontrado']));
}

if (!is_string($resumen) ||
    trim($resumen)==='' ||
    mb_strlen($resumen)>1000) {
    http_response_code(422);
    exit(json_encode(['error'=>'Resumen invalido']));
}

try {
    $stmt = $pdo->prepare(
        "INSERT INTO reporte_automatizacion
        (expediente_id, origen, resumen)
        VALUES (?, 'n8n', ?)"
    );

    $stmt->execute([$expediente['id'], trim($resumen)]);

    echo json_encode([
        'ok'=>true,
        'reporte_id'=>$pdo->lastInsertId(),
        'mensaje'=>'Resumen almacenado en base de datos'
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error'=>'No se pudo guardar']);
}