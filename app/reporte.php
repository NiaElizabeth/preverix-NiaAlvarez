<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

require_once __DIR__.'/services/AuditorService.php';

$planId = filter_input(INPUT_GET, 'plan', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($planId === null && !empty($_SESSION['plan_r01_id'])) {
    $planId = (int) $_SESSION['plan_r01_id'];
}
$consulta = $pdo->prepare("SELECT p.*, o.razon_social FROM plan_accion p
    JOIN expediente e ON e.id = p.expediente_id
    JOIN organizacion o ON o.id = e.cliente_organizacion_id
    WHERE p.id = ? AND p.ruta = 'R01'");
$consulta->execute([$planId ?: 0]);
$plan = $consulta->fetch();
if (!$plan) {
    http_response_code(404);
    page_start('Reporte R01');
    echo '<p class="notice notice-warning">Selecciona un plan guardado.</p><a href="plan.php">Abrir planes</a>';
    page_end();
    exit;
}

$q = $pdo->prepare('SELECT * FROM accion WHERE plan_accion_id = ? ORDER BY id');
$q->execute([$plan['id']]);
$acciones = $q->fetchAll();
$auditoria = auditarExpediente($pdo, (int) $plan['expediente_id']);
page_start('Reporte R01');
?>
<div class="report-controls section-heading">
    <a class="secondary-button" href="plan.php?id=<?= e($plan['expediente_id']) ?>">Volver a planes</a>
    <button onclick="window.print()">Imprimir / Guardar PDF</button>
</div>
<article class="panel report">
<h2><?= e($plan['razon_social']) ?> · Plan R01 #<?= e($plan['id']) ?></h2>
<p>Escenario DEMO · Oferta hipotética FRP/PRFV</p>
<p>Guardado: <?= e($plan['generada_en']) ?></p>

<h2>Matriz de evidencia</h2>
<p><?= e($auditoria['total_vacios']) ?> vacíos en la auditoría actual.</p>
<div class="matrix-grid">
<?php foreach ($auditoria['celdas'] as $v): ?>
<div class="matrix-card">
<strong><?= e($v['dimension']) ?></strong><br>
<?= e($v['celda']) ?><br>
<?= e($v['resultado']) ?>
</div>
<?php endforeach; ?>
</div>

<h2>Acciones guardadas</h2>
<div class="table-wrap" tabindex="0" role="region" aria-label="Acciones guardadas"><table>
<thead><tr>
<th>Acción</th>
<th>Canal por verificar</th>
<th>Pertinencia</th>
<th>Confianza</th>
<th>Estado</th>
</tr></thead><tbody>
<?php foreach($acciones as $a): ?>
<tr>
<td><?= e($a['paso']) ?></td>
<td><?= e($a['canal']) ?></td>
<td><?= e($a['pertinencia']) ?></td>
<td><?= e(label_value($a['confianza'])) ?></td>
<td><?= e(label_value($a['estado'])) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>

<h2>Evidencias y limitaciones</h2>
<?php
$qCitas=$pdo->prepare(
    "SELECT DISTINCT v.id,v.sujeto,v.atributo,
     v.es_simulada,v.fuente_es_simulada,v.estado_evidencia,v.enlace
     FROM accion_afirmacion aa
     JOIN accion a ON a.id=aa.accion_id
     JOIN vista_afirmacion_actual v ON v.id=aa.afirmacion_id
     WHERE a.plan_accion_id=?"
);
$qCitas->execute([$plan['id']]);
$citas = $qCitas->fetchAll();
if (!$citas): ?><p>El plan contiene tareas de verificación pendientes de respaldo documental.</p><?php endif;
foreach ($citas as $c):
?>
<p>
#<?= e($c['id']) ?> |
<?= e($c['sujeto']) ?> |
<?= e($c['atributo']) ?> |
<?= ($c['es_simulada'] || $c['fuente_es_simulada']) ? 'DEMO' : e(label_value($c['estado_evidencia'])) ?>
<?php if($c['enlace']): ?>
<a href="<?= e($c['enlace']) ?>">Fuente</a>
<?php endif; ?>
</p>
<?php endforeach; ?>
<p>Las referencias se usan para verificar las acciones. El contacto automático está excluido.</p>

<p><strong>El plan no garantiza una solicitud de cotización.</strong></p>
</article>
<?php page_end((int) $plan['expediente_id']); ?>