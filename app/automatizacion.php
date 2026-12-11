<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

$expediente = find_expediente($pdo, $_GET['id'] ?? null);
page_start('Reportes de automatización');

$stmt = $pdo->prepare(
    "SELECT * FROM reporte_automatizacion
    WHERE expediente_id=?
    ORDER BY id DESC LIMIT 10"
);

$stmt->execute([$expediente['id'] ?? 0]);
$reportes = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo '<h2>Resumen de vacios</h2>';

if (!$reportes) {
    echo '<p>No hay reportes registrados.</p>';
}

foreach ($reportes as $r) {
    echo '<article class="panel">';
    echo '<h3>Reporte #'.e((string)$r['id']).'</h3>';
    echo '<p>Origen: '.e($r['origen']).'</p>';
    echo '<p>Fecha: '.e($r['fecha_creacion']).'</p>';
    echo '<div style="white-space:pre-wrap">'.e($r['resumen']).'</div>';
    echo '</article>';
}

echo '<p>El plan no garantiza una solicitud de cotización.</p>';

page_end(isset($expediente['id']) ? (int) $expediente['id'] : null);