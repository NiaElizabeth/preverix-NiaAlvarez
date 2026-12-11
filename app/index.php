<?php
declare(strict_types=1);

require __DIR__.'/bootstrap.php';
require_once __DIR__.'/services/AuditorService.php';

$expediente = find_expediente($pdo);
$id = (int) ($expediente['id'] ?? 0);
$cobertura = $id ? auditarExpediente($pdo, $id) : null;
$totales = $pdo->query("SELECT
    (SELECT COUNT(*) FROM expediente) AS expedientes,
    (SELECT COUNT(*) FROM cargo) AS cargos,
    (SELECT COUNT(*) FROM vista_afirmacion_actual) AS afirmaciones,
    (SELECT COUNT(*) FROM plan_accion WHERE ruta = 'R01') AS planes")->fetch();

page_start('Panel general');
?>
<section class="dashboard-intro">
    <div class="dashboard-landscape" aria-hidden="true"><span></span><span></span><span></span></div>
    <div>
        <h2><?= e($expediente['razon_social'] ?? 'Inicia un expediente') ?></h2>
        <p><?= e($expediente['oferta'] ?? 'Registra un cliente y su objetivo de investigación.') ?></p>
    </div>
    <a class="primary-button" href="expediente.php<?= $id ? '?id='.e($id) : '' ?>">Abrir expedientes</a>
</section>
<section class="metrics" aria-label="Indicadores del sistema">
    <?php foreach ([
        ['Expedientes', 'expedientes', 'expediente.php', '▤', 'turquesa'],
        ['Cargos registrados', 'cargos', 'directorio.php', '⊞', 'azul'],
        ['Afirmaciones registradas', 'afirmaciones', 'detalle.php', '⌕', 'esmeralda'],
        ['Planes R01 guardados', 'planes', 'plan.php', '▱', 'petroleo'],
    ] as [$nombre, $clave, $url, $icono, $tono]): ?>
        <a class="metric tone-<?= e($tono) ?>" href="<?= e($url) ?>">
            <span class="module-icon" aria-hidden="true"><?= e($icono) ?></span>
            <span class="metric-label"><?= e($nombre) ?></span>
            <strong><?= e($totales[$clave]) ?></strong>
        </a>
    <?php endforeach; ?>
</section>
<?php if ($cobertura): ?>
<section class="panel">
    <div class="section-heading">
        <div><h2>Cobertura de investigación</h2>
        <p class="muted"><?= count($cobertura['celdas']) ?> de 9 celdas evaluadas · <?= e($cobertura['total_vacios']) ?> vacíos</p></div>
        <a class="secondary-button" href="auditor.php?id=<?= e($id) ?>">Abrir auditoría</a>
    </div>
    <?php render_audit_coverage($cobertura['celdas']); ?>
    <div class="matrix-grid">
    <?php foreach ($cobertura['celdas'] as $celda): ?>
        <a class="matrix-card audit-<?= e(audit_tone($celda['resultado'])) ?>" href="directorio.php?<?= e(http_build_query(['familia'=>$celda['celda'], 'nivel'=>$celda['dimension']])) ?>">
            <small><?= e($celda['dimension']) ?></small>
            <strong><?= e($celda['celda']) ?></strong>
            <span class="badge"><?= e($celda['resultado']) ?></span>
        </a>
    <?php endforeach; ?>
    </div>
</section>
<?php endif; page_end(); ?>
