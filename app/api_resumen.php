<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if($_SERVER['REQUEST_METHOD']!=='POST'){
    http_response_code(405);
    exit(json_encode(['error'=>'Solo POST']));
}

$datos=json_decode(file_get_contents('php://input'),true);

$resumen=$datos['resumen']??null;

if(!is_string($resumen) ||
   trim($resumen)==='' ||
   mb_strlen($resumen)>1000){
    http_response_code(422);
    exit(json_encode(['error'=>'Resumen invalido']));
}

$reporte=[
    'expediente_id'=>1,
    'origen'=>'n8n',
    'fecha'=>date('c'),
    'resumen'=>$resumen,
    'advertencia'=>'El plan no garantiza una solicitud de cotización.'
];

$archivo=dirname(__DIR__).'/docs/resumen-n8n.json';

if(file_put_contents(
    $archivo,
    json_encode($reporte,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),
    LOCK_EX
)===false){
    http_response_code(500);
    exit(json_encode(['error'=>'No se pudo guardar']));
}

echo json_encode([
    'ok'=>true,
    'mensaje'=>'Resumen almacenado correctamente'
],JSON_UNESCAPED_UNICODE);