<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require_once __DIR__.'/services/AuditorService.php';

header('Content-Type: application/json; charset=utf-8');

$expediente = find_expediente($pdo, $_GET['id'] ?? null);
if (!$expediente) {
    http_response_code(404);
    exit(json_encode(['error' => 'Expediente no encontrado']));
}
$r = auditarExpediente($pdo, (int) $expediente['id']);
$r['escenario'] = 'DEMO';
$r['advertencia'] = 'El plan no garantiza una solicitud de cotización.';

$mensaje = mensajeSinVaciosDetectados($r['celdas'], $r['vacios']);
if ($mensaje !== null) {
    $r['mensaje'] = $mensaje;
}

echo json_encode($r,JSON_UNESCAPED_UNICODE);