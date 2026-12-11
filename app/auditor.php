<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_once __DIR__.'/services/AuditorService.php';

$expediente = find_expediente($pdo, $_GET['id'] ?? null);
if (!$expediente) {
    http_response_code(404);
    page_start('Auditoría');
    echo '<p class="notice notice-warning">Selecciona un expediente para consultar su auditoría.</p>';
    echo '<a href="expediente.php">Abrir expedientes</a>';
    page_end();
    exit;
}
$id = (int) $expediente['id'];

$auditoria = auditarExpediente($pdo,$id);
$celdas = $auditoria['celdas'];
$vacios = $auditoria['vacios'];
page_start('Auditoría de investigación');
echo '<section class="panel"><div class="section-heading">';
echo '<div><h2>'.e($expediente['razon_social']).'</h2>';
echo '<p class="muted">'.count($celdas).' de 9 celdas evaluadas · '.count($vacios).' vacíos</p></div>';
echo '<a class="secondary-button" href="expediente.php?id='.e($id).'">Abrir expediente</a>';
echo '</div>';

echo '<div class="mapa">';

foreach ($celdas as $c) {
    $color = match($c['resultado']) {
        'Con evidencia del cliente' => 'verde',
        'Evidencia parcial','Solo sugerida' => 'amarillo',
        default => 'rojo'
    };

    echo '<article class="celda '.$color.'">';
    echo '<small>'.e($c['dimension']).'</small><strong>'.e($c['celda']).'</strong>';
    echo '<span class="badge">'.e($c['resultado']).'</span>';
    echo '<p>Cargos registrados: '.e($c['cargos']).'</p>';
    echo '<p>Afirmacion vinculada: '.$c['afirmaciones'].'</p>';
    echo '<p>Cargos simulados: '.e($c['simulados']).'</p>';
$url = 'directorio.php?'.http_build_query([
    'familia'=>$c['celda'],
    'nivel'=>$c['dimension']
]);
echo '<a href="'.e($url).'">Ver cargos de esta celda</a>';
    echo '</article>';
}

echo '</div></section><h2>Vacíos y tareas correctivas</h2>';

$mensajeSinVacios = mensajeSinVaciosDetectados($celdas, $vacios);
if ($mensajeSinVacios !== null) {
    echo '<p>'.e($mensajeSinVacios).'</p>';
}

foreach ($vacios as $v) {
    echo '<article class="card">';
    echo '<h3>'.e($v['dimension'].' / '.$v['celda']).'</h3>';
    echo '<p>Motivo: '.e($v['motivo']).'</p>';
    echo '<p>Tarea: '.e($v['tarea']).'</p>';
    echo '<p>Consulta sugerida: '.e($v['celda'].' '.$v['dimension'].' Las Bambas sitio oficial').'</p>';
    echo '</article>';
}

page_end($id);
