<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$families = [
    'Compras de bienes',
    'Contratos',
    'Usuario técnico (Mantenimiento / Planta)',
];
$levels = ['Gerencia', 'Jefatura / Superintendencia', 'Profesional'];
$evidenceStates = ['confirmado_por_el_cliente','declarado_por_el_profesional','corroborado_por_fuentes_independientes','reportado_por_tercero','sugerido_por_preverix','pendiente_o_en_conflicto','validado_por_el_usuario'];
$validities = ['vigente_con_evidencia','vigencia_pendiente','historico'];

$family = isset($_GET['familia']) && is_string($_GET['familia']) ? $_GET['familia'] : '';
$level = isset($_GET['nivel']) && is_string($_GET['nivel']) ? $_GET['nivel'] : '';
$state = isset($_GET['estado']) && is_string($_GET['estado']) ? $_GET['estado'] : '';
$validity = isset($_GET['vigencia']) && is_string($_GET['vigencia']) ? $_GET['vigencia'] : '';
$onlyWithoutHolder = ($_GET['sin_titular'] ?? '') === '1';
$onlyWithoutCargo = ($_GET['sin_cargo'] ?? '') === '1';
if (!in_array($family, $families, true)) {
    $family = '';
}
if (!in_array($level, $levels, true)) {
    $level = '';
}
if (!in_array($state, $evidenceStates, true)) {
    $state = '';
}
if (!in_array($validity, $validities, true)) {
    $validity = '';
}

$conditions = [];
$cargoParams = [];
if ($family !== '') {
    $conditions[] = 'c.familia = :family';
    $cargoParams['family'] = $family;
}
if ($level !== '') {
    $conditions[] = 'c.nivel = :level';
    $cargoParams['level'] = $level;
}
if ($onlyWithoutHolder) {
    $conditions[] = 'NOT EXISTS (SELECT 1 FROM vinculo AS vx WHERE vx.cargo_id = c.id)';
}
$evidenceSql = evidence_filter_clause('COALESCE(c.codigo_demo,c.titulo_original)', $state, $validity, 'cargo', $cargoParams);
$conditionSql = $conditions === [] ? '' : ' AND ' . implode(' AND ', $conditions);
$cargoSql = "
    SELECT c.id, c.codigo_demo, c.titulo_original, c.idioma, c.titulo_traduccion, c.familia, c.nivel,
           o.razon_social,
           f.enlace AS fuente_url, f.codigo_demo AS fuente_demo,
           (SELECT a.estado_evidencia FROM afirmacion AS a
            WHERE a.sujeto = COALESCE(c.codigo_demo,c.titulo_original) ORDER BY a.id DESC LIMIT 1) AS estado_evidencia,
           (SELECT CASE
                WHEN vf.fecha_dato IS NULL OR CURRENT_DATE > DATE_ADD(vf.fecha_dato, INTERVAL 24 MONTH)
                THEN CONCAT(a.vigencia, ' · Vigencia pendiente')
                ELSE a.vigencia
            END
            FROM afirmacion AS a
            JOIN fuente AS vf ON vf.id = a.fuente_id
            WHERE a.sujeto = COALESCE(c.codigo_demo,c.titulo_original) ORDER BY a.id DESC LIMIT 1) AS vigencia,
           (SELECT GROUP_CONCAT(
                CASE WHEN p.es_simulada = TRUE
                     THEN CONCAT('[Simulado] ', p.nombre_ficticio)
                     ELSE p.nombre_publicado END SEPARATOR ', ')
            FROM vinculo AS v
            JOIN persona AS p ON p.id = v.persona_id
            WHERE v.cargo_id = c.id) AS titulares
    FROM cargo AS c
    JOIN fuente AS f ON f.id = c.fuente_id
    LEFT JOIN sede AS s ON s.id = c.sede_id
    LEFT JOIN organizacion AS o ON o.id = s.organizacion_id
    WHERE (o.razon_social = 'Minera Las Bambas'
        OR o.nombre_comercial = 'Las Bambas'
        OR o.alias_espanol = 'Minera Las Bambas' OR c.es_simulado = TRUE){$conditionSql}{$evidenceSql}
    ORDER BY FIELD(c.nivel, 'Gerencia', 'Jefatura / Superintendencia', 'Profesional'),
             c.familia, c.titulo_original";
$cargoStatement = $pdo->prepare($cargoSql);
$cargoStatement->execute($cargoParams);
$cargos = $cargoStatement->fetchAll();

$personParams = [];
$personEvidenceSql = evidence_filter_clause('p.id', $state, $validity, 'persona', $personParams);
$personNoCargoSql = $onlyWithoutCargo ? ' AND NOT EXISTS (SELECT 1 FROM vinculo vx WHERE vx.persona_id=p.id AND vx.cargo_id IS NOT NULL)' : '';
$personSql = "
    SELECT p.id, p.nombre_ficticio, (SELECT GROUP_CONCAT(c.titulo_original) FROM vinculo v JOIN cargo c ON c.id=v.cargo_id WHERE v.persona_id=p.id) AS cargos, (SELECT a.estado_evidencia FROM afirmacion a WHERE a.sujeto=p.id ORDER BY a.id DESC LIMIT 1) AS evidencia, (SELECT a.vigencia FROM afirmacion a WHERE a.sujeto=p.id ORDER BY a.id DESC LIMIT 1) AS vigencia
    FROM persona AS p
    WHERE p.es_simulada = TRUE
      AND p.id LIKE 'DEMO-PERSONA-%'
      {$personEvidenceSql}
      {$personNoCargoSql}
    ORDER BY p.id";
$personStatement = $pdo->prepare($personSql);
$personStatement->execute($personParams);
$peopleWithoutCargo = $personStatement->fetchAll();

page_start('Directorio');
?>
<p class="lead">Vista tabular de cargos y personas. Una persona DEMO no representa una relacion laboral real con Minera Las Bambas.</p>
<div class="notice notice-warning">
    Los cargos DEMO son simulados y no pertenecen a Las Bambas.
    No se crean cargos ni vinculos de Las Bambas sin respaldo verificable; por ello algunas listas pueden estar vacias.
</div>
<section class="panel">
    <h2>Filtros</h2>
    <form method="get" class="filter-grid">
        <label>Familia
            <select name="familia"><option value="">Todas</option>
                <?php foreach ($families as $option): ?><option value="<?= e($option) ?>" <?= $family === $option ? 'selected' : '' ?>><?= e(label_value($option)) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Nivel
            <select name="nivel"><option value="">Todos</option>
                <?php foreach ($levels as $option): ?><option value="<?= e($option) ?>" <?= $level === $option ? 'selected' : '' ?>><?= e(label_value($option)) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Estado de evidencia
            <select name="estado"><option value="">Todos</option>
                <?php foreach ($evidenceStates as $option): ?><option value="<?= e($option) ?>" <?= $state === $option ? 'selected' : '' ?>><?= e(label_value($option)) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Vigencia
            <select name="vigencia"><option value="">Todas</option>
                <?php foreach ($validities as $option): ?><option value="<?= e($option) ?>" <?= $validity === $option ? 'selected' : '' ?>><?= e(label_value($option)) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="filter-check"><input type="checkbox" name="sin_titular" value="1" <?= $onlyWithoutHolder ? 'checked' : '' ?>> Solo cargos sin titular</label>
        <label class="filter-check"><input type="checkbox" name="sin_cargo" value="1" <?= $onlyWithoutCargo ? 'checked' : '' ?>> Solo personas sin cargo</label>
        <button type="submit">Aplicar filtros</button><a class="secondary-button" href="directorio.php">Limpiar filtros</a>
    </form>
    <p class="muted">Familia, nivel y «sin titular» se aplican a cargos; «sin cargo» a personas. Estado y vigencia filtran por la afirmación más reciente del sujeto.</p>
</section>

<section class="panel">
    <h2>Cargos <span class="count"><?= count($cargos) ?></span></h2>
    <?php if ($cargos === []): ?>
        <p>No hay cargos que coincidan con los filtros. Prueba otros criterios.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Titulo original</th><th>Traduccion</th><th>Familia / nivel</th><th>Titular registrado</th><th>Estado / vigencia</th><th>Fuente</th></tr></thead>
            <tbody><?php foreach ($cargos as $cargo): ?>
                <tr>
                    <td><a href="detalle.php?tipo=cargo&amp;id=<?= e($cargo['id']) ?>"><?= e($cargo['titulo_original']) ?></a><br><span class="muted"><?= e($cargo['idioma']) ?></span><?php if ($cargo['codigo_demo']): ?> <span class='badge badge-demo'>Simulado</span><?php endif; ?></td>
                    <td><?= e($cargo['titulo_traduccion'] ?? '—') ?></td>
                    <td><?= e($cargo['familia'] ?? 'Sin clasificar') ?><br><?= e($cargo['nivel'] ?? 'Sin clasificar') ?></td>
                    <td><?= $cargo['titulares'] === null ? 'Sin titular registrado' : e($cargo['titulares']) ?></td>
                    <td><?= evidence_badge($cargo['estado_evidencia']) ?><br><?= e(label_value($cargo['vigencia'])) ?></td>
                    <td><?php if ($cargo['fuente_url']): ?><a href="<?= e($cargo['fuente_url']) ?>" rel="noreferrer">Abrir</a><?php else: ?><?= e($cargo['fuente_demo'] ?? 'Sin fuente visible') ?><?php endif; ?></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Personas simuladas <span class="count"><?= count($peopleWithoutCargo) ?></span></h2>
    <?php if ($peopleWithoutCargo === []): ?>
        <p>No hay personas simuladas que coincidan con los filtros.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Identificador</th><th>Nombre ficticio</th><th>Vinculo</th><th>Tipo</th></tr></thead>
            <tbody><?php foreach ($peopleWithoutCargo as $person): ?>
                <tr>
                    <td><?= e($person['id']) ?></td>
                    <td><a href="detalle.php?tipo=persona&amp;id=<?= rawurlencode($person['id']) ?>"><?= e($person['nombre_ficticio']) ?></a></td>
                    <td><?= e($person['cargos'] ?? 'Sin cargo conocido') ?><br><?= evidence_badge($person['evidencia']) ?><br><?= e(label_value($person['vigencia'])) ?></td>
                    <td><span class="badge badge-demo">Simulado</span></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php page_end(); ?>
