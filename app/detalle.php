<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$type = isset($_GET['tipo']) && is_string($_GET['tipo']) ? $_GET['tipo'] : '';
$id = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
$errors = [];
$entity = null;
$subject = '';
$entityIdentifier = '';
$entityTitle = 'Base de evidencias';

if ($type === 'cargo' && ctype_digit($id)) {
    $statement = $pdo->prepare(
        "SELECT c.*, f.enlace AS fuente_url, f.codigo_demo AS fuente_demo, s.nombre AS sede, o.razon_social
         FROM cargo AS c
         JOIN fuente AS f ON f.id = c.fuente_id
         LEFT JOIN sede AS s ON s.id = c.sede_id
         LEFT JOIN organizacion AS o ON o.id = s.organizacion_id
         WHERE c.id = :id
           AND (o.razon_social = 'Minera Las Bambas'
             OR o.nombre_comercial = 'Las Bambas'
             OR o.alias_espanol = 'Minera Las Bambas' OR c.es_simulado = TRUE
             OR EXISTS (
                 SELECT 1 FROM extraccion_entidad ee
                 WHERE ee.tipo_entidad = 'cargo'
                   AND CONVERT(ee.identificador USING utf8mb4) COLLATE utf8mb4_unicode_ci =
                       (CASE WHEN c.es_simulado = TRUE THEN c.codigo_demo ELSE CAST(c.id AS CHAR CHARACTER SET utf8mb4) END) COLLATE utf8mb4_unicode_ci
             ))"
    );
    $statement->execute(['id' => (int) $id]);
    $entity = $statement->fetch() ?: null;
    if ($entity !== null) {
        $subject = $entity['codigo_demo'] ?? $entity['titulo_original'];
        $entityIdentifier = $entity['es_simulado'] ? (string) $entity['codigo_demo'] : (string) $entity['id'];
        $entityTitle = $entity['titulo_original'];
    } else {
        $errors[] = 'No se encontro el cargo solicitado.';
    }
} elseif ($type === 'persona' && (str_starts_with($id, 'DEMO-PERSONA-') || str_starts_with($id, 'PUB-'))) {
    $statement = $pdo->prepare(
        "SELECT id, es_simulada, nombre_ficticio, nombre_publicado, fuente_id
         FROM persona
         WHERE id = :id
           AND ((id LIKE 'DEMO-PERSONA-%' AND es_simulada = TRUE)
             OR (id LIKE 'PUB-%' AND es_simulada = FALSE AND fuente_id IS NOT NULL))"
    );
    $statement->execute(['id' => $id]);
    $entity = $statement->fetch() ?: null;
    if ($entity !== null) {
        $subject = $entity['id'];
        $entityIdentifier = $entity['id'];
        $entityTitle = $entity['nombre_ficticio'] ?? $entity['nombre_publicado'];
    } else {
        $errors[] = 'No se encontro la persona solicitada o su identificador no corresponde a su naturaleza.';
    }
} elseif ($type !== '' || $id !== '') {
    $errors[] = 'Selecciona un cargo existente o una persona con identificador DEMO- o PUB-.';
}

$assertions = [];
if ($subject !== '') {
    $statement = $pdo->prepare(
        "SELECT a.id AS afirmacion_id, av.sujeto, av.atributo,
                av.numero_version, av.valor AS valor_version,
                (
                    SELECT NULLIF(JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.traduccion_es')), 'null')
                    FROM extraccion_entidad ee
                    WHERE ee.extraccion_corrida_id = av.extraccion_corrida_id
                      AND CONVERT(ee.identificador USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(:translation_identifier USING utf8mb4) COLLATE utf8mb4_unicode_ci
                      AND JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.atributo')) = 'titulo'
                      AND av.atributo = 'titulo'
                      AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.valor')) USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(av.valor USING utf8mb4) COLLATE utf8mb4_unicode_ci
                      AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.texto_literal')) USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(av.texto_literal USING utf8mb4) COLLATE utf8mb4_unicode_ci
                    ORDER BY ee.id DESC
                    LIMIT 1
                ) AS traduccion_es,
                av.texto_literal, av.estado_evidencia, av.vigencia,
                av.tipo_afirmacion, av.es_simulada,
                CASE
                    WHEN f.fecha_dato IS NULL OR CURRENT_DATE > DATE_ADD(f.fecha_dato, INTERVAL 24 MONTH)
                    THEN CONCAT(av.vigencia, ' · Vigencia pendiente')
                    ELSE av.vigencia
                END AS vigencia_mostrada,
                av.estado_version, av.creada_en,
                f.enlace, f.codigo_demo, f.fecha_dato, f.fecha_consulta
         FROM afirmacion AS a
         JOIN afirmacion_version AS av ON av.afirmacion_id = a.id
         JOIN fuente AS f ON f.id = av.fuente_id
         WHERE (CONVERT(av.sujeto USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(:subject USING utf8mb4) COLLATE utf8mb4_unicode_ci OR EXISTS (
             SELECT 1 FROM extraccion_entidad ee
             WHERE ee.extraccion_corrida_id = av.extraccion_corrida_id
               AND CONVERT(ee.identificador USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(:entity_identifier USING utf8mb4) COLLATE utf8mb4_unicode_ci
               AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.atributo')) USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(av.atributo USING utf8mb4) COLLATE utf8mb4_unicode_ci
               AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.valor')) USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(av.valor USING utf8mb4) COLLATE utf8mb4_unicode_ci
               AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(ee.candidato_original, '$.texto_literal')) USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(av.texto_literal USING utf8mb4) COLLATE utf8mb4_unicode_ci
         ))
           AND av.estado_version IN ('vigente', 'historico')
         ORDER BY a.id, av.numero_version DESC"
    );
    $statement->execute(['subject' => $subject, 'entity_identifier' => $entityIdentifier, 'translation_identifier' => $entityIdentifier]);
    $assertions = $statement->fetchAll();
}

$links = [];
if ($type === 'persona' && $entity !== null) {
    $linkStatement = $pdo->prepare(
        'SELECT v.id, v.rol, v.fecha_inicio, v.fecha_fin,
                o.razon_social, c.titulo_original, f.enlace, f.codigo_demo,
                f.procedencia, f.fecha_dato, f.fecha_consulta
         FROM vinculo v
         JOIN organizacion o ON o.id = v.organizacion_id
         LEFT JOIN cargo c ON c.id = v.cargo_id
         JOIN fuente f ON f.id = v.fuente_id
         WHERE v.persona_id = :person_id
         ORDER BY v.id'
    );
    $linkStatement->execute(['person_id' => $entity['id']]);
    $links = $linkStatement->fetchAll();
}

page_start($entityTitle);
render_errors($errors);
if ($type === '' && $id === ''):
    $recientes = $pdo->query(
        'SELECT id, sujeto, atributo, valor, estado_evidencia, es_simulada, fuente_es_simulada,
            codigo_demo, enlace, fecha_dato, fecha_consulta,
            CASE WHEN fecha_dato IS NULL OR CURRENT_DATE > DATE_ADD(fecha_dato, INTERVAL 24 MONTH)
                THEN CONCAT(vigencia, " · Vigencia pendiente") ELSE vigencia END AS vigencia_mostrada
         FROM vista_afirmacion_actual ORDER BY id DESC LIMIT 50'
    )->fetchAll();
    ?>
    <section class="panel">
        <div class="section-heading">
            <h2>Afirmaciones recientes</h2>
            <a class="primary-button" href="afirmacion.php">Registrar afirmación</a>
        </div>
        <?php if (!$recientes): ?><p>Aún no hay afirmaciones registradas.</p><?php endif; ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Afirmaciones recientes">
            <table>
                <thead><tr><th>Afirmación</th><th>Evidencia</th><th>Vigencia</th><th>Fuente</th><th>Acción</th></tr></thead>
                <tbody><?php foreach ($recientes as $fila): ?>
                    <tr>
                        <td><strong><?= e($fila['sujeto']) ?></strong><br><?= e($fila['atributo'].' · '.$fila['valor']) ?></td>
                        <td><?= evidence_badge($fila['estado_evidencia']) ?>
                            <?php if ($fila['es_simulada'] || $fila['fuente_es_simulada']): ?><span class="badge badge-demo">DEMO</span><?php endif; ?></td>
                        <td><?= e(label_value($fila['vigencia_mostrada'])) ?></td>
                        <td><?php if ($fila['enlace']): ?><a href="<?= e($fila['enlace']) ?>" rel="noreferrer">Abrir fuente</a>
                            <?php else: ?><?= e($fila['codigo_demo']) ?><?php endif; ?>
                            <br><small>Dato <?= e($fila['fecha_dato'] ?? 'sin fecha') ?> · consulta <?= e($fila['fecha_consulta']) ?></small></td>
                        <td><a href="afirmacion.php?id=<?= e($fila['id']) ?>">Corregir #<?= e($fila['id']) ?></a></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table>
        </div>
    </section>
<?php endif;
if ($entity !== null && $type === 'cargo'): ?>
    <section class="panel">
        <h2>Datos del cargo</h2><?php if ($entity['es_simulado']): ?><span class="badge badge-demo">Simulado</span><?php endif; ?>
        <dl class="detail-list">
            <dt>Título original (sin modificar)</dt><dd><?= e($entity['titulo_original']) ?></dd>
            <dt>Idioma</dt><dd><?= e($entity['idioma']) ?></dd>
            <dt>Traducción al español</dt><dd><?= e($entity['titulo_traduccion'] ?? 'No registrada') ?></dd>
            <dt>Familia</dt><dd><?= e($entity['familia'] ?? 'Sin clasificar') ?></dd>
            <dt>Nivel</dt><dd><?= e($entity['nivel'] ?? 'Sin clasificar') ?></dd>
            <dt>Organizacion de la sede</dt><dd><?= e($entity['razon_social'] ?? 'No especificada') ?></dd>
            <dt>Autoridad de compra</dt><dd>No declarada por defecto; no se infiere por jerarquia.</dd>
            <dt>Fuente del cargo</dt><dd><?php if ($entity['fuente_url']): ?><a href="<?= e($entity['fuente_url']) ?>" rel="noreferrer">Fuente oficial</a><?php else: ?><?= e($entity['fuente_demo']) ?> · Simulada<?php endif; ?></dd>
        </dl>
    </section>
<?php elseif ($entity !== null && $type === 'persona'): ?>
    <section class="panel">
        <h2>Persona</h2>
        <?php if ($entity['es_simulada']): ?>
            <p><span class="badge badge-demo">Simulado · <?= e($entity['id']) ?></span></p>
            <p><?= e($entity['nombre_ficticio']) ?></p>
        <?php else: ?>
            <p><span class="badge">Publicado · <?= e($entity['id']) ?></span></p>
            <p><?= e($entity['nombre_publicado']) ?></p>
        <?php endif; ?>
        <p>No se muestran ni almacenan datos de contacto personales.</p>
    </section>
<?php elseif ($entity === null && $errors === []): ?>
    <section class="panel">
        <p>Abre este detalle desde un cargo o una persona del directorio. Las personas DEMO y publicadas mantienen identificadores separados.</p>
        <form method="get" class="form-grid">
            <label>Tipo
                <select name="tipo"><option value="cargo">Cargo</option><option value="persona">Persona</option></select>
            </label>
            <label>ID del cargo o identificador DEMO
                <input name="id" required placeholder="ID numérico, DEMO-PERSONA-… o PUB-…">
            </label>
            <div><button type="submit">Consultar</button></div>
        </form>
    </section>
<?php endif; ?>

<?php if ($links !== []): ?>
    <section class="panel">
        <h2>Vínculos explícitos</h2>
        <div class="table-wrap"><table>
            <thead><tr><th>Organización</th><th>Cargo / rol</th><th>Fechas</th><th>Fuente y vigencia</th></tr></thead>
            <tbody><?php foreach ($links as $link): ?>
                <tr>
                    <td><?= e($link['razon_social']) ?></td>
                    <td><?= e($link['titulo_original'] ?? $link['rol'] ?? 'Sin cargo asociado') ?></td>
                    <td><?= e($link['fecha_inicio'] ?? 'Sin fecha de inicio') ?> · <?= e($link['fecha_fin'] ?? 'Sin fecha de término') ?></td>
                    <td><?php if ($link['enlace']): ?><a href="<?= e($link['enlace']) ?>" rel="noreferrer">Fuente</a><?php else: ?><?= e($link['codigo_demo'] ?? 'Fuente no visible') ?><?php endif; ?><br>
                        <?= e(label_value($link['procedencia'])) ?><br>
                        Dato: <?= e($link['fecha_dato'] ?? 'Sin fecha') ?> · Consulta: <?= e($link['fecha_consulta']) ?>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </section>
<?php endif; ?>

<?php if ($subject !== ''): ?>
    <section class="panel">
        <h2>Afirmaciones y versiones</h2>
        <?php if ($assertions === []): ?>
            <p>No hay afirmaciones asociadas a este sujeto. La falta de un registro no demuestra que el dato no exista.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Afirmacion / version</th><th>Valor guardado</th><th>Cita literal</th><th>Estado / vigencia</th><th>Fuente y fechas</th></tr></thead>
                <tbody><?php foreach ($assertions as $assertion): ?>
                    <tr class="<?= $assertion['estado_version'] === 'historico' ? 'row-history' : '' ?>">
                        <td>#<?= e($assertion['afirmacion_id']) ?> · v<?= e($assertion['numero_version']) ?><br><?= e($assertion['atributo']) ?><br><a href="afirmacion.php?id=<?= e($assertion['afirmacion_id']) ?>">Corregir</a><br><span class="badge"><?= e(label_value($assertion['estado_version'])) ?></span></td>
                        <td><?= e($assertion['valor_version']) ?><?php if (!empty($assertion['traduccion_es'])): ?><br><strong>Traduccion al español:</strong> <?= e($assertion['traduccion_es']) ?><?php endif; ?></td>
                        <td><?= nl2br(e($assertion['texto_literal'])) ?></td>
                        <td><?= evidence_badge($assertion['estado_evidencia']) ?><br><?= e(label_value($assertion['vigencia_mostrada'])) ?></td>
                        <td><?php if ($assertion['enlace']): ?><a href="<?= e($assertion['enlace']) ?>" rel="noreferrer">Fuente oficial</a><?php else: ?>Simulado · <?= e($assertion['codigo_demo']) ?><?php endif; ?><br>
                            Dato: <?= e($assertion['fecha_dato'] ?? 'No publicada') ?><br>Consulta: <?= e($assertion['fecha_consulta']) ?></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php page_end(); ?>
