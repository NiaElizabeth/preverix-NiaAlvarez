<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

page_start('Reporte de automatizacion');

$archivo=dirname(__DIR__).'/docs/resumen-n8n.json';

echo '<h2>Resumen de vacios</h2>';

if(is_file($archivo)){
    $r=json_decode(file_get_contents($archivo),true);
    echo '<p>Fecha: '.e($r['fecha']??'').'</p>';
    echo '<div style="white-space:pre-wrap">'.e($r['resumen']??'').'</div>';
}else{
    echo '<p>No hay reportes registrados.</p>';
}

echo '<p>El plan no garantiza una solicitud de cotización.</p>';

page_end();