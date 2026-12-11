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
    $conditions[] = 'NOT EXISTS (SELECT 1 FROM vinculo AS vx WHERE vx.cargo_id = c.id
        AND (vx.fecha_inicio IS NULL OR vx.fecha_inicio <= CURRENT_DATE)
        AND (vx.fecha_fin IS NULL OR vx.fecha_fin >= CURRENT_DATE))';
}
$cargoIdentifier = '(CASE WHEN c.es_simulado = TRUE THEN c.codigo_demo ELSE CAST(c.id AS CHAR CHARACTER SET utf8mb4) END) COLLATE utf8mb4_unicode_ci';
$cargoCandidateMatch = "
    CONVERT(ee.identificador USING utf8mb4) COLLATE utf8mb4_unicode_ci = {$cargoIdentifier}
    AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.atributo')) USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(av.atributo USING utf8mb4) COLLATE utf8mb4_unicode_ci
    AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.valor')) USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(av.valor USING utf8mb4) COLLATE utf8mb4_unicode_ci
    AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.texto_literal')) USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(av.texto_literal USING utf8mb4) COLLATE utf8mb4_unicode_ci";
$cargoMaterializedEvidence = "(SELECT av.estado_evidencia
    FROM extraccion_entidad ee
    JOIN afirmacion a ON a.extraccion_corrida_id = ee.extraccion_corrida_id
    JOIN vista_afirmacion_actual av ON av.id = a.id
    WHERE {$cargoCandidateMatch}
    ORDER BY av.id DESC LIMIT 1)";
$cargoLegacyEvidence = "(SELECT a.estado_evidencia FROM vista_afirmacion_actual a
    WHERE CONVERT(a.sujeto USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(COALESCE(c.codigo_demo,c.titulo_original) USING utf8mb4) COLLATE utf8mb4_unicode_ci
    ORDER BY a.id DESC LIMIT 1)";
$cargoMaterializedValidity = "(SELECT CASE
    WHEN av.vigencia <> 'historico' AND (av.fecha_dato IS NULL
        OR CURRENT_DATE > DATE_ADD(av.fecha_dato, INTERVAL 24 MONTH))
    THEN 'vigencia_pendiente' ELSE av.vigencia END
    FROM extraccion_entidad ee
    JOIN afirmacion a ON a.extraccion_corrida_id = ee.extraccion_corrida_id
    JOIN vista_afirmacion_actual av ON av.id = a.id
    WHERE {$cargoCandidateMatch}
    ORDER BY av.id DESC LIMIT 1)";
$cargoLegacyValidity = "(SELECT CASE
    WHEN a.vigencia <> 'historico' AND (a.fecha_dato IS NULL
        OR CURRENT_DATE > DATE_ADD(a.fecha_dato, INTERVAL 24 MONTH))
    THEN 'vigencia_pendiente' ELSE a.vigencia END FROM vista_afirmacion_actual a
    WHERE CONVERT(a.sujeto USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(COALESCE(c.codigo_demo,c.titulo_original) USING utf8mb4) COLLATE utf8mb4_unicode_ci
    ORDER BY a.id DESC LIMIT 1)";
$evidenceConditions = [];
if ($state !== '') {
    $evidenceConditions[] = "COALESCE({$cargoMaterializedEvidence}, {$cargoLegacyEvidence}) = :cargo_state";
    $cargoParams['cargo_state'] = $state;
}
if ($validity !== '') {
    $evidenceConditions[] = "COALESCE({$cargoMaterializedValidity}, {$cargoLegacyValidity}) = :cargo_validity";
    $cargoParams['cargo_validity'] = $validity;
}
$evidenceSql = $evidenceConditions === [] ? '' : ' AND ' . implode(' AND ', $evidenceConditions);
$conditionSql = $conditions === [] ? '' : ' AND ' . implode(' AND ', $conditions);
$cargoSql = "
    SELECT c.id, c.codigo_demo, c.titulo_original, c.idioma, c.titulo_traduccion, c.familia, c.nivel,
           o.razon_social, f.procedencia AS fuente_procedencia, f.fecha_dato,
           f.enlace AS fuente_url, f.codigo_demo AS fuente_demo,
           COALESCE({$cargoMaterializedEvidence}, {$cargoLegacyEvidence}) AS estado_evidencia,
           COALESCE((SELECT CASE
                WHEN vf.fecha_dato IS NULL OR CURRENT_DATE > DATE_ADD(vf.fecha_dato, INTERVAL 24 MONTH)
                THEN CONCAT(av.vigencia, ' · Vigencia pendiente')
                ELSE av.vigencia
             END
             FROM extraccion_entidad ee
             JOIN afirmacion a ON a.extraccion_corrida_id = ee.extraccion_corrida_id
             JOIN vista_afirmacion_actual av ON av.id = a.id
             JOIN fuente vf ON vf.id = av.fuente_id
             WHERE {$cargoCandidateMatch}
             ORDER BY av.id DESC LIMIT 1),
             (SELECT CASE
                WHEN vf.fecha_dato IS NULL OR CURRENT_DATE > DATE_ADD(vf.fecha_dato, INTERVAL 24 MONTH)
                THEN CONCAT(av.vigencia, ' · Vigencia pendiente')
                ELSE av.vigencia
             END
             FROM vista_afirmacion_actual av
             JOIN fuente vf ON vf.id = av.fuente_id
             WHERE CONVERT(av.sujeto USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(COALESCE(c.codigo_demo,c.titulo_original) USING utf8mb4) COLLATE utf8mb4_unicode_ci
             ORDER BY av.id DESC LIMIT 1)) AS vigencia,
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
        OR o.alias_espanol = 'Minera Las Bambas' OR c.es_simulado = TRUE
        OR EXISTS (
            SELECT 1 FROM extraccion_entidad ee
            WHERE ee.tipo_entidad = 'cargo'
              AND CONVERT(ee.identificador USING utf8mb4) COLLATE utf8mb4_unicode_ci = {$cargoIdentifier}
        )){$conditionSql}{$evidenceSql}
    ORDER BY FIELD(c.nivel, 'Gerencia', 'Jefatura / Superintendencia', 'Profesional'),
             c.familia, c.titulo_original";
$cargoStatement = $pdo->prepare($cargoSql);
$cargoStatement->execute($cargoParams);
$cargos = $cargoStatement->fetchAll();

$personParams = [];
$personCandidateMatch = "
    CONVERT(ee.identificador USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(p.id USING utf8mb4) COLLATE utf8mb4_unicode_ci
    AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.atributo')) USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(av.atributo USING utf8mb4) COLLATE utf8mb4_unicode_ci
    AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.valor')) USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(av.valor USING utf8mb4) COLLATE utf8mb4_unicode_ci
    AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.texto_literal')) USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(av.texto_literal USING utf8mb4) COLLATE utf8mb4_unicode_ci";
$personMaterializedEvidence = "(SELECT av.estado_evidencia
    FROM extraccion_entidad ee
    JOIN afirmacion a ON a.extraccion_corrida_id = ee.extraccion_corrida_id
    JOIN vista_afirmacion_actual av ON av.id = a.id
    WHERE {$personCandidateMatch}
    ORDER BY av.id DESC LIMIT 1)";
$personLegacyEvidence = "(SELECT a.estado_evidencia FROM vista_afirmacion_actual a
    WHERE CONVERT(a.sujeto USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(p.id USING utf8mb4) COLLATE utf8mb4_unicode_ci ORDER BY a.id DESC LIMIT 1)";
$personMaterializedValidity = "(SELECT CASE
    WHEN av.vigencia <> 'historico' AND (av.fecha_dato IS NULL
        OR CURRENT_DATE > DATE_ADD(av.fecha_dato, INTERVAL 24 MONTH))
    THEN 'vigencia_pendiente' ELSE av.vigencia END
    FROM extraccion_entidad ee
    JOIN afirmacion a ON a.extraccion_corrida_id = ee.extraccion_corrida_id
    JOIN vista_afirmacion_actual av ON av.id = a.id
    WHERE {$personCandidateMatch}
    ORDER BY av.id DESC LIMIT 1)";
$personLegacyValidity = "(SELECT CASE
    WHEN a.vigencia <> 'historico' AND (a.fecha_dato IS NULL
        OR CURRENT_DATE > DATE_ADD(a.fecha_dato, INTERVAL 24 MONTH))
    THEN 'vigencia_pendiente' ELSE a.vigencia END FROM vista_afirmacion_actual a
    WHERE CONVERT(a.sujeto USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(p.id USING utf8mb4) COLLATE utf8mb4_unicode_ci ORDER BY a.id DESC LIMIT 1)";
$personEvidenceConditions = [];
if ($state !== '') {
    $personEvidenceConditions[] = "COALESCE({$personMaterializedEvidence}, {$personLegacyEvidence}) = :person_state";
    $personParams['person_state'] = $state;
}
if ($validity !== '') {
    $personEvidenceConditions[] = "COALESCE({$personMaterializedValidity}, {$personLegacyValidity}) = :person_validity";
    $personParams['person_validity'] = $validity;
}
$personEvidenceSql = $personEvidenceConditions === [] ? '' : ' AND ' . implode(' AND ', $personEvidenceConditions);
$personNoCargoSql = $onlyWithoutCargo ? ' AND NOT EXISTS (SELECT 1 FROM vinculo vx WHERE vx.persona_id=p.id AND vx.cargo_id IS NOT NULL)' : '';
$personSql = "
    SELECT p.id, p.es_simulada, p.nombre_ficticio, p.nombre_publicado,
           COALESCE(p.nombre_ficticio, p.nombre_publicado) AS nombre,
           (SELECT GROUP_CONCAT(COALESCE(c.titulo_original, v.rol)) FROM vinculo v LEFT JOIN cargo c ON c.id=v.cargo_id WHERE v.persona_id=p.id) AS cargos,
           COALESCE({$personMaterializedEvidence}, {$personLegacyEvidence}) AS evidencia,
           COALESCE({$personMaterializedValidity}, {$personLegacyValidity}) AS vigencia,
           f.enlace AS fuente_url, f.codigo_demo AS fuente_demo, f.procedencia AS fuente_procedencia
    FROM persona AS p
    LEFT JOIN fuente f ON f.id = p.fuente_id
    WHERE ((p.es_simulada = TRUE AND p.id LIKE 'DEMO-PERSONA-%')
        OR (p.es_simulada = FALSE AND p.id LIKE 'PUB-%' AND p.fuente_id IS NOT NULL))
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
    <p class="muted">Familia, nivel y «sin titular» se aplican a cargos; «sin cargo» a personas. Los filtros de evidencia y vigencia usan la afirmación más reciente del sujeto y el umbral de 24 meses.</p>
</section>

<section class="panel">
    <h2>Cargos <span class="count"><?= count($cargos) ?></span></h2>
    <?php if ($cargos === []): ?>
        <p>No hay cargos que coincidan con los filtros. Prueba otros criterios.</p>
    <?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Resultados del directorio"><table>
            <thead><tr><th>Título original</th><th>Traducción</th><th>Familia / nivel</th><th>Titular registrado</th><th>Estado / vigencia</th><th>Fuente</th></tr></thead>
            <tbody><?php foreach ($cargos as $cargo): ?>
                <tr>
                    <td><a href="detalle.php?tipo=cargo&amp;id=<?= e($cargo['id']) ?>"><?= e($cargo['titulo_original']) ?></a><br><span class="muted"><?= e($cargo['idioma']) ?></span><?php if ($cargo['codigo_demo']): ?> <span class='badge badge-demo'>Simulado</span><?php endif; ?></td>
                    <td><?= e($cargo['titulo_traduccion'] ?? '—') ?></td>
                    <td><?= e($cargo['familia'] ?? 'Sin clasificar') ?><br><?= e($cargo['nivel'] ?? 'Sin clasificar') ?></td>
                    <td><?= $cargo['titulares'] === null ? 'Sin titular registrado' : e($cargo['titulares']) ?></td>
                    <td><?= evidence_badge($cargo['estado_evidencia']) ?><br><?= e(label_value($cargo['vigencia'])) ?></td>
                    <td><?php if ($cargo['fuente_url']): ?><a href="<?= e($cargo['fuente_url']) ?>" rel="noreferrer">Abrir</a><?php else: ?><?= e($cargo['fuente_demo'] ?? 'Sin fuente visible') ?><?php endif; ?>
                        <?php if ($cargo['fuente_procedencia']): ?><br><?= e(label_value($cargo['fuente_procedencia'])) ?><?php endif; ?>
                        <br>Dato: <?= e($cargo['fecha_dato'] ?? 'Sin fecha') ?>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Personas respaldadas por afirmaciones <span class="count"><?= count($peopleWithoutCargo) ?></span></h2>
    <?php if ($peopleWithoutCargo === []): ?>
        <p>No hay personas simuladas que coincidan con los filtros.</p>
    <?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Resultados del directorio"><table>
            <thead><tr><th>Identificador</th><th>Nombre</th><th>Vínculos y evidencia</th><th>Naturaleza / fuente</th></tr></thead>
            <tbody><?php foreach ($peopleWithoutCargo as $person): ?>
                <tr>
                    <td><?= e($person['id']) ?></td>
                    <td><a href="detalle.php?tipo=persona&amp;id=<?= rawurlencode($person['id']) ?>"><?= e($person['nombre']) ?></a></td>
                    <td><?= e($person['cargos'] ?? 'Sin vínculo registrado') ?><br><?= evidence_badge($person['evidencia']) ?><br><?= e(label_value($person['vigencia'])) ?></td>
                    <td><?php if ($person['es_simulada']): ?><span class="badge badge-demo">Simulado</span><?php else: ?>Real<?php endif; ?><br>
                        <?php if ($person['fuente_url']): ?><a href="<?= e($person['fuente_url']) ?>" rel="noreferrer">Fuente</a><?php else: ?><?= e($person['fuente_demo'] ?? 'Fuente no visible') ?><?php endif; ?>
                        <?php if ($person['fuente_procedencia']): ?><br><?= e(label_value($person['fuente_procedencia'])) ?><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php page_end(); ?>
