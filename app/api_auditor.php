<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$q=$pdo->query(
    "SELECT m.id,m.dimension,m.celda,
    a.estado_evidencia,a.es_simulada,
    a.fuente_es_simulada,a.procedencia,
    a.vigencia,a.fecha_dato
    FROM celda_matriz m
    LEFT JOIN vista_afirmacion_actual a
    ON a.id=m.afirmacion_id
    WHERE m.expediente_id=1
    AND (
        a.id IS NULL
        OR a.estado_evidencia<>'confirmado_por_el_cliente'
        OR a.es_simulada=1
        OR a.fuente_es_simulada=1
        OR a.procedencia IS NULL
        OR a.procedencia<>'oficial_del_cliente'
        OR a.vigencia<>'vigente_con_evidencia'
        OR a.fecha_dato IS NULL
        OR CURRENT_DATE>DATE_ADD(a.fecha_dato,INTERVAL 24 MONTH)
    )"
);

$vacios=$q->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'expediente_id'=>1,
    'escenario'=>'DEMO',
    'total_vacios'=>count($vacios),
    'vacios'=>$vacios,
    'advertencia'=>'El plan no garantiza una solicitud de cotización.'
],JSON_UNESCAPED_UNICODE);