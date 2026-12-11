<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$errors = [];
$notice = '';
$states = ['confirmado_por_el_cliente','declarado_por_el_profesional','corroborado_por_fuentes_independientes','reportado_por_tercero','sugerido_por_preverix','pendiente_o_en_conflicto','validado_por_el_usuario'];
$validities = ['vigente_con_evidencia','vigencia_pendiente','historico'];
$assertionTypes = ['hecho', 'experiencia'];
$sourceRows = $pdo->query(
    "SELECT id, enlace, codigo_demo, tipo_fuente, es_simulada, procedencia, fecha_dato, fecha_consulta
     FROM fuente
     WHERE tipo_fuente IN ('oficial','demo')
     ORDER BY enlace"
)->fetchAll();
$sourceIds = array_map(static fn(array $row): int => (int) $row['id'], $sourceRows);
$subjectRows = $pdo->query(
    "SELECT razon_social AS sujeto FROM organizacion
     WHERE razon_social = 'Minera Las Bambas'
        OR nombre_comercial = 'Las Bambas'
        OR alias_espanol = 'Minera Las Bambas'
     UNION
     SELECT COALESCE(c.codigo_demo,c.titulo_original) AS sujeto
     FROM cargo AS c
     LEFT JOIN sede AS s ON s.id = c.sede_id
     LEFT JOIN organizacion AS o ON o.id = s.organizacion_id
     WHERE o.razon_social = 'Minera Las Bambas'
        OR o.nombre_comercial = 'Las Bambas'
        OR o.alias_espanol = 'Minera Las Bambas'
        OR c.es_simulado = TRUE
     UNION SELECT id FROM persona WHERE es_simulada=TRUE
     UNION SELECT sujeto FROM afirmacion WHERE sujeto LIKE 'DEMO-%'
     ORDER BY sujeto"
)->fetchAll();
$subjects = array_column($subjectRows, 'sujeto');
// Etiquetas legibles sin cambiar el valor real del identificador en MySQL.
$subjectLabels = [];
foreach ($pdo->query("SELECT codigo_demo, titulo_original, titulo_traduccion FROM cargo WHERE codigo_demo IS NOT NULL") as $cargoLabel) {
    $spanishName = $cargoLabel['titulo_traduccion'] ?: $cargoLabel['titulo_original'];
    $subjectLabels[$cargoLabel['codigo_demo']] = 'Cargo simulado: ' . $spanishName . ' (' . $cargoLabel['codigo_demo'] . ')';
}
foreach ($pdo->query("SELECT id FROM persona WHERE es_simulada = TRUE") as $personLabel) {
    $subjectLabels[$personLabel['id']] = 'Persona simulada (' . $personLabel['id'] . ')';
}
foreach ($subjects as $subjectLabel) {
    if (!isset($subjectLabels[$subjectLabel]) && str_starts_with($subjectLabel, 'DEMO-')) {
        $subjectLabels[$subjectLabel] = 'Registro simulado (' . $subjectLabel . ')';
    }
}
$sourceLabels = [
    'https://www.mmg.com/operations/las-bambas/' => 'MMG · Operaciones de Las Bambas',
    'https://www.mmg.com/investors/reports-and-presentations/las-bambas-sustainability-report-2024/' => 'MMG · Informe de sostenibilidad 2024',
    'https://www.mmg.com/investors/reports-and-presentations/las-bambas-outlook-investors-trip-on-may-2025/' => 'MMG · Presentación para inversionistas, mayo de 2025',
];

$queryId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
$postedId = post_value('afirmacion_id');
$assertionId = ctype_digit($postedId) ? (int) $postedId : (ctype_digit($queryId) ? (int) $queryId : 0);
$current = null;
if ($assertionId > 0) {
    $statement = $pdo->prepare('SELECT * FROM vista_afirmacion_actual WHERE id = :id');
    $statement->execute(['id' => $assertionId]);
    $current = $statement->fetch() ?: null;
    if ($current === null) {
        $errors[] = 'No se encontro la afirmacion que se desea corregir.';
    } elseif (!in_array($current['sujeto'], $subjects, true)) {
        // El sujeto ya pertenece a una afirmación existente y permanece inmutable al corregirla.
        $subjects[] = $current['sujeto'];
    }
}

$form = [
    'fuente_id' => $current ? (string) $current['fuente_id'] : '',
    'sujeto' => $current['sujeto'] ?? '',
    'atributo' => $current['atributo'] ?? '',
    'valor' => $current['valor'] ?? '',
    'texto_literal' => $current['texto_literal'] ?? '',
    'estado_evidencia' => $current['estado_evidencia'] ?? 'pendiente_o_en_conflicto',
    'vigencia' => $current['vigencia'] ?? 'vigencia_pendiente',
    'tipo_afirmacion' => $current['tipo_afirmacion'] ?? 'hecho',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        $errors[] = 'La sesion del formulario vencio. Recarga la pagina e intenta nuevamente.';
    }
    $form = [
        'fuente_id' => post_value('fuente_id'),
        'sujeto' => post_value('sujeto'),
        'atributo' => post_value('atributo'),
        'valor' => post_value('valor'),
        'texto_literal' => post_value('texto_literal'),
        'estado_evidencia' => post_value('estado_evidencia'),
        'vigencia' => post_value('vigencia'),
        'tipo_afirmacion' => post_value('tipo_afirmacion'),
    ];
    $sourceId = filter_var($form['fuente_id'], FILTER_VALIDATE_INT);
    if ($sourceId === false || !in_array((int) $sourceId, $sourceIds, true)) {
        $errors[] = 'Selecciona una fuente existente; la fuente es obligatoria.';
    }
    $procedencias = [
        'confirmado_por_el_cliente' => 'oficial_del_cliente',
        'declarado_por_el_profesional' => 'declaracion_del_profesional',
        'reportado_por_tercero' => 'tercero',
    ];
    foreach ($sourceRows as $src) {
        if ((int) $src['id'] !== (int) $sourceId) {
            continue;
        }
        if ((bool) $src['es_simulada'] !== str_starts_with($form['sujeto'], 'DEMO-')) {
            $errors[] = 'La identificación del sujeto debe corresponder a la naturaleza de la fuente.';
        }
        $procedencia = $procedencias[$form['estado_evidencia']] ?? null;
        $estadoLegadoDemo = (bool) $src['es_simulada']
            && $src['procedencia'] === null
            && $form['estado_evidencia'] === ($current['estado_evidencia'] ?? null);
        if ($procedencia !== null && $src['procedencia'] !== $procedencia && !$estadoLegadoDemo) {
            $errors[] = 'El estado seleccionado requiere una fuente con la procedencia correspondiente.';
        }
        if ($form['vigencia'] === 'vigente_con_evidencia' && $src['fecha_dato'] === null) {
            $errors[] = 'Una fuente sin fecha del dato requiere vigencia pendiente o histórica.';
        }
    }
    if (!in_array($form['sujeto'], $subjects, true)) {
        $errors[] = 'Selecciona un sujeto existente: organización objetivo o registro DEMO.';
    }
    foreach (['sujeto' => 500, 'atributo' => 500, 'valor' => 1000] as $field => $limit) {
        if ($form[$field] === '' || strlen($form[$field]) > $limit) {
            $errors[] = ucfirst($field) . ' es obligatorio y no debe superar ' . $limit . ' caracteres.';
        }
    }
    if ($form['texto_literal'] === '') {
        $errors[] = 'La cita literal es obligatoria.';
    }
    if ($form['estado_evidencia'] === 'corroborado_por_fuentes_independientes'
        && ($current === null || $form['atributo'] !== $current['atributo'] || $form['valor'] !== $current['valor'])) {
        $errors[] = 'Para corroborar, conserva el dato respaldado por los dos orígenes. Registra un dato distinto por separado.';
    } elseif (!in_array($form['estado_evidencia'], $states, true)) {
        $errors[] = 'El estado de evidencia no está soportado por el esquema.';
    }
    if (!in_array($form['vigencia'], $validities, true)) {
        $errors[] = 'La vigencia no esta soportada por el esquema.';
    }
    if (!in_array($form['tipo_afirmacion'], $assertionTypes, true)) {
        $errors[] = 'El tipo de afirmacion no esta soportado por el esquema.';
    }
    if ($assertionId > 0 && $current !== null && ($form['fuente_id'] !== (string)$current['fuente_id'] || $form['sujeto'] !== $current['sujeto'])) { $errors[] = 'Para cambiar sujeto o fuente registra una afirmación nueva.'; }
    if ($assertionId > 0 && $current === null) {
        $errors[] = 'No se puede corregir una afirmacion inexistente.';
    }

    if ($errors === []) {
        try {
            $pdo->beginTransaction();
            if ($assertionId > 0) {
                $lock = $pdo->prepare('SELECT id FROM afirmacion WHERE id = :id FOR UPDATE');
                $lock->execute(['id' => $assertionId]);
                if (!$lock->fetch()) {
                    $pdo->rollBack();
                    $errors[] = 'La afirmacion ya no existe; no se guardo la correccion.';
                } else {
                    if ($form['estado_evidencia'] === 'corroborado_por_fuentes_independientes') {
                        $origenes = $pdo->prepare(
                            "SELECT COALESCE(principal.origen, f.origen)
                             FROM afirmacion_fuente af JOIN fuente f ON f.id = af.fuente_id
                             LEFT JOIN fuente principal ON principal.id = f.origen_principal_id
                             WHERE af.afirmacion_id = ? AND f.es_simulada = ?
                               AND (principal.id IS NULL OR principal.es_simulada = f.es_simulada)"
                        );
                        $origenes->execute([$assertionId, (int) $current['es_simulada']]);
                        $independientes = [];
                        foreach ($origenes->fetchAll(PDO::FETCH_COLUMN) as $origen) {
                            $origen = rtrim(strtolower(trim((string) $origen)), '.');
                            if (preg_match('/(?:^|\.)(?:mmg\.com|lasbambas\.com)$/D', $origen)) {
                                $origen = 'mmg.com';
                            }
                            if ($origen !== '') {
                                $independientes[$origen] = true;
                            }
                        }
                        if (count($independientes) < 2) {
                            throw new DomainException('La corroboración requiere dos orígenes independientes. Las fuentes de MMG y Las Bambas comparten origen corporativo.');
                        }
                    }
                    $statement = $pdo->prepare(
                        "SELECT numero_version
                         FROM afirmacion_version
                         WHERE afirmacion_id = :id AND estado_version = 'vigente'
                         ORDER BY numero_version DESC
                         LIMIT 1
                         FOR UPDATE"
                    );
                    $statement->execute(['id' => $assertionId]);
                    $currentVersion = $statement->fetchColumn();
                    if ($currentVersion === false) {
                        $pdo->rollBack();
                        $errors[] = 'No existe una version vigente para corregir; no se guardo el cambio.';
                    } else {
                        $nextVersion = (int) $currentVersion + 1;
                        $statement = $pdo->prepare(
                            "INSERT INTO afirmacion_version
                             (afirmacion_id, numero_version, fuente_id, sujeto, atributo, valor,
                              texto_literal, estado_evidencia, vigencia, estado_version,
                              tipo_afirmacion, extraccion_corrida_id)
                             VALUES
                             (:id, :version, :source, :subject, :attribute, :value,
                              :literal, :evidence, :validity, 'preparando', :assertion_type, NULL)"
                        );
                        $statement->execute([
                            'id' => $assertionId,
                            'version' => $nextVersion,
                            'source' => (int) $sourceId,
                            'subject' => $form['sujeto'],
                            'attribute' => $form['atributo'],
                            'value' => $form['valor'],
                            'literal' => $form['texto_literal'],
                            'evidence' => $form['estado_evidencia'],
                            'validity' => $form['vigencia'],
                            'assertion_type' => $form['tipo_afirmacion'],
                        ]);
                        $statement = $pdo->prepare(
                            "UPDATE afirmacion_version
                             SET estado_version = 'historico'
                             WHERE afirmacion_id = :id
                               AND numero_version = :version
                               AND estado_version = 'vigente'"
                        );
                        $statement->execute([
                            'id' => $assertionId,
                            'version' => (int) $currentVersion,
                        ]);
                        if ($statement->rowCount() !== 1) {
                            throw new PDOException('No se pudo archivar exactamente la version anterior.');
                        }
                        $statement = $pdo->prepare(
                            "UPDATE afirmacion_version
                             SET estado_version = 'vigente'
                             WHERE afirmacion_id = :id
                               AND numero_version = :version
                               AND estado_version = 'preparando'"
                        );
                        $statement->execute(['id' => $assertionId, 'version' => $nextVersion]);
                        if ($statement->rowCount() !== 1) {
                            throw new PDOException('No se pudo activar la nueva version.');
                        }
                        $savedId = $assertionId;
                    }
                }
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO afirmacion
                     (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia, tipo_afirmacion)
                     VALUES (:source, :subject, :attribute, :value, :literal, :evidence, :validity, :assertion_type)'
                );
                $statement->execute([
                    'source' => (int) $sourceId,
                    'subject' => $form['sujeto'],
                    'attribute' => $form['atributo'],
                    'value' => $form['valor'],
                    'literal' => $form['texto_literal'],
                    'evidence' => $form['estado_evidencia'],
                    'validity' => $form['vigencia'],
                    'assertion_type' => $form['tipo_afirmacion'],
                ]);
                $savedId = (int) $pdo->lastInsertId();
            }
            if ($errors === []) {
                $pdo->commit();
                header('Location: afirmacion.php?id=' . $savedId . '&saved=1', true, 303);
                exit;
            }
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $exception->getMessage();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('PREVERIX afirmacion: ' . $exception->getMessage());
            $errors[] = 'MariaDB rechazo la afirmacion o su version. No se guardo el cambio.';
        }
    }
}

if (isset($_GET['saved'])) {
    $notice = 'Afirmación guardada. La versión vigente se obtiene del historial append-only; el contenido de versiones anteriores permanece intacto.';
    $statement = $pdo->prepare('SELECT * FROM vista_afirmacion_actual WHERE id = :id');
    $statement->execute(['id' => $assertionId]);
    $current = $statement->fetch() ?: null;
    if ($current !== null) {
        foreach (array_keys($form) as $key) {
            $form[$key] = (string) $current[$key];
        }
    }
}

if ($current) {
    $hist = $pdo->prepare('SELECT numero_version, valor, estado_version FROM afirmacion_version WHERE afirmacion_id=? ORDER BY numero_version DESC');
    $hist->execute([$assertionId]);
    $history = $hist->fetchAll();
} else {
    $history = [];
}
page_start($assertionId > 0 ? 'Registrar o corregir afirmacion' : 'Registrar afirmacion');
render_errors($errors);
if ($notice !== '') {
    echo '<div class="notice notice-success">' . e($notice) . '</div>';
}
?>
<div class="notice notice-warning">
    DEMO identifica la naturaleza simulada y no determina la procedencia. La procedencia se registra por separado y solo cuando está respaldada.
    La corroboración requiere dos orígenes independientes; no declares confirmación real sin evidencia.
</div>
<section class="panel">
    <form method="post" class="form-grid">
        <?php csrf_field(); ?>
        <input type="hidden" name="afirmacion_id" value="<?= e($assertionId ?: '') ?>">
        <label class="span-2">Fuente
            <select name="fuente_id" required>
                <option value="">Selecciona una fuente</option>
                <?php foreach ($sourceRows as $source): ?>
                    <option value="<?= e($source['id']) ?>" <?= (string) $source['id'] === $form['fuente_id'] ? 'selected' : '' ?>>
                        <?= e($source['es_simulada'] ? '[DEMO] ' . $source['codigo_demo'] : '[REAL] ' . ($sourceLabels[$source['enlace']] ?? 'Fuente oficial')) ?>
                        · <?= e($source['procedencia'] ?? 'procedencia no clasificada') ?>
                        · dato: <?= e($source['fecha_dato'] ?: 'sin fecha publicada') ?> · consulta: <?= e($source['fecha_consulta']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <p class="form-hint span-2">Las fuentes DEMO producen identificadores DEMO. La procedencia no clasificada se conserva sin inferencias; no representa hechos reales.</p>
        <label>Sujeto
            <select name="sujeto" required>
                <option value="">Selecciona un sujeto documentado</option>
                <?php foreach ($subjects as $subject): ?>
                    <option value="<?= e($subject) ?>" <?= $form['sujeto'] === $subject ? 'selected' : '' ?>><?= e($subjectLabels[$subject] ?? $subject) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Atributo
            <input name="atributo" maxlength="500" required value="<?= e($form['atributo']) ?>">
        </label>
        <label class="span-2">Valor
            <input name="valor" maxlength="1000" required value="<?= e($form['valor']) ?>">
        </label>
        <label class="span-2">Cita literal
            <textarea name="texto_literal" rows="5" required data-char-count><?= e($form['texto_literal']) ?></textarea>
            <span class="muted" data-counter>0 caracteres</span>
        </label>
        <label>Estado de evidencia
            <select name="estado_evidencia" required>
                <?php if (!in_array($form['estado_evidencia'], $states, true)): ?>
                    <option value="" selected disabled>Estado actual no admitido: <?= e($form['estado_evidencia']) ?></option>
                <?php endif; ?>
                <?php foreach ($states as $state): ?>
                    <option value="<?= e($state) ?>" <?= $form['estado_evidencia'] === $state ? 'selected' : '' ?>><?= e(label_value($state)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Vigencia
            <select name="vigencia" required>
                <?php foreach ($validities as $validity): ?>
                    <option value="<?= e($validity) ?>" <?= $form['vigencia'] === $validity ? 'selected' : '' ?>><?= e(label_value($validity)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Tipo de afirmacion
            <select name="tipo_afirmacion" required>
                <?php foreach ($assertionTypes as $type): ?>
                    <option value="<?= e($type) ?>" <?= $form['tipo_afirmacion'] === $type ? 'selected' : '' ?>><?= e(label_value($type)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="span-2"><button type="submit"><?= $assertionId > 0 ? 'Guardar correccion como nueva version' : 'Registrar afirmacion' ?></button></div>
    </form>
    <?php if ($sourceRows === []): ?>
        <p class="notice notice-error">No hay fuentes registradas; no se puede guardar una afirmacion.</p>
    <?php endif; ?>
</section>
<?php if ($history): ?><section class="panel"><h2>Historial de versiones</h2><?php foreach ($history as $v): ?><p>Versión <?= e($v['numero_version']) ?> · <?= e(label_value($v['estado_version'])) ?> · <?= e($v['valor']) ?></p><?php endforeach; ?></section><?php endif; ?>
<?php page_end(); ?>
