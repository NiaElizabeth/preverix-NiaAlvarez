<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

page_start('Reporte de automatizacion');

$stmt = $pdo->query(
    "SELECT * FROM reporte_automatizacion
    WHERE expediente_id=1
    ORDER BY id DESC LIMIT 10"
);

$reportes = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo '<h2>Resumen de vacios</h2>';

if (!$reportes) {
    echo '<p>No hay reportes registrados.</p>';
}

foreach ($reportes as $r) {
    echo '<article style="padding:20px;margin:15px 0;border:1px solid #ddd;border-radius:12px">';
    echo '<h3>Reporte #'.e((string)$r['id']).'</h3>';
    echo '<p>Origen: '.e($r['origen']).'</p>';
    echo '<p>Fecha: '.e($r['fecha_creacion']).'</p>';
    echo '<div style="white-space:pre-wrap">'.e($r['resumen']).'</div>';
    echo '</article>';
}

echo '<p>El plan no garantiza una solicitud de cotización.</p>';

page_end();