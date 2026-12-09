<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error'=>'Solo POST']));
}

$datos = json_decode(file_get_contents('php://input'),true);
$resumen = $datos['resumen'] ?? null;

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
        VALUES (1, 'n8n', ?)"
    );

    $stmt->execute([trim($resumen)]);

    echo json_encode([
        'ok'=>true,
        'reporte_id'=>$pdo->lastInsertId(),
        'mensaje'=>'Resumen almacenado en base de datos'
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error'=>'No se pudo guardar']);
}