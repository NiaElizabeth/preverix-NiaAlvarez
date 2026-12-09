<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require_once __DIR__.'/services/AuditorService.php';

header('Content-Type: application/json; charset=utf-8');

$r = auditarExpediente($pdo,1);
$r['escenario'] = 'DEMO';
$r['advertencia'] = 'El plan no garantiza una solicitud de cotización.';

echo json_encode($r,JSON_UNESCAPED_UNICODE);