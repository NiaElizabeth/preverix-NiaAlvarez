<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$id = max(1, (int) ($_GET['id'] ?? 1));

$sql = "SELECT m.*, a.estado_evidencia,
               a.es_simulada, a.fuente_es_simulada,
               a.procedencia, a.vigencia, a.fecha_dato,
               a.enlace,
               (SELECT COUNT(*) FROM cargo c
                WHERE c.familia=m.celda
                AND c.nivel=m.dimension) AS cargos,
(SELECT COUNT(*) FROM cargo c
 WHERE c.familia=m.celda
 AND c.nivel=m.dimension
 AND c.es_simulado=1) AS simulados
        FROM celda_matriz m
        LEFT JOIN vista_afirmacion_actual a
          ON a.id=m.afirmacion_id
        WHERE m.expediente_id=?
        ORDER BY m.id";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$celdas = $stmt->fetchAll();

$vacios = [];

foreach ($celdas as &$c) {
    $estado = $c['estado_evidencia'];

    if (!$c['afirmacion_id'] || !$estado) {
        $c['resultado'] = 'Sin evidencia';
    } elseif ($estado === 'sugerido_por_preverix') {
        $c['resultado'] = 'Solo sugerida';
    } elseif (
        $estado === 'confirmado_por_el_cliente'
        && $c['procedencia'] === 'oficial_del_cliente'
        && !$c['es_simulada']
        && !$c['fuente_es_simulada']
        && $c['vigencia'] === 'vigente_con_evidencia'
        && $c['fecha_dato']
        && strtotime($c['fecha_dato'].' +24 months') >= strtotime('today')
    ) {
        $c['resultado'] = 'Con evidencia del cliente';
    } else {
        $c['resultado'] = 'Evidencia parcial';
    }

    if ($c['resultado'] !== 'Con evidencia del cliente') {
        $vacios[] = $c;
    }
}
unset($c);

page_start('Auditor y mapa de investigacion');

echo '<p>Expediente '.e($id).' | Escenario de demostracion</p>';
echo '<p>Celdas evaluadas: '.count($celdas).' de 9</p>';
echo '<p>Vacios detectados: '.count($vacios).'</p>';

echo '<style>
.mapa{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.celda{padding:16px;border-radius:10px;border:1px solid #ddd}
.rojo{background:#fee2e2;color:#991b1b}
.amarillo{background:#fef3c7;color:#92400e}
.verde{background:#dcfce7;color:#166534}
@media(max-width:700px){.mapa{grid-template-columns:1fr}}
</style>';

echo '<div class="mapa">';

foreach ($celdas as $c) {
    $color = match($c['resultado']) {
        'Con evidencia del cliente' => 'verde',
        'Evidencia parcial','Solo sugerida' => 'amarillo',
        default => 'rojo'
    };

    echo '<article class="celda '.$color.'">';
    echo '<strong>'.e($c['dimension']).'</strong>';
    echo '<p>'.e($c['celda']).'</p>';
    echo '<p>'.e($c['resultado']).'</p>';
    echo '<p>Cargos registrados: '.e($c['cargos']).'</p>';
    echo '<p>Afirmacion vinculada: '.($c['afirmacion_id'] ? 1 : 0).'</p>';
    echo '<p>Cargos simulados: '.e($c['simulados']).'</p>';
$url = 'directorio.php?'.http_build_query([
    'familia'=>$c['celda'],
    'nivel'=>$c['dimension']
]);
echo '<a href="'.e($url).'">Ver cargos de esta celda</a>';
    echo '</article>';
}

echo '</div><h2>Vacios y tareas correctivas</h2>';

if (!$vacios && count($celdas) === 9) {
    echo '<p>Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos</p>';
}

foreach ($vacios as $v) {
    echo '<article class="card">';
    echo '<h3>'.e($v['dimension'].' / '.$v['celda']).'</h3>';
    echo '<p>Motivo: '.e($v['resultado']).'</p>';
    echo '<p>Tarea: verificar el cargo y su evidencia mediante fuentes oficiales del cliente.</p>';
    echo '<p>Consulta sugerida: '.e($v['celda'].' '.$v['dimension'].' Las Bambas sitio oficial').'</p>';
    echo '</article>';
}

page_end();
