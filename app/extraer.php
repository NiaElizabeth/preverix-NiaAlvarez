<?php
declare(strict_types=1);

try {
    require __DIR__ . '/bootstrap.php';
} catch (RuntimeException $exception) {
    error_log('PREVERIX extraer bootstrap: ' . $exception->getMessage());
    http_response_code(500);
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>PREVERIX · Error</title>';
    echo '<link rel="stylesheet" href="assets/app.css?v=21"><main class="container">';
    echo '<h1>No se pudo abrir Extraer afirmaciones</h1><div class="notice notice-error">';
    echo 'La aplicación no pudo conectarse a la base de datos configurada. Revisa la configuración local y vuelve a intentar.';
    echo '</div></main></html>';
    exit;
}

require_once __DIR__ . '/services/GeminiExtractor.php';
require_once __DIR__ . '/services/ExtractionVerifier.php';
require_once __DIR__ . '/services/ExtractionPersistence.php';

function extraction_migration_ready(PDO $pdo): bool
{
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql'
        || $pdo->query('SELECT DATABASE()')->fetchColumn() !== 'preverix_dia3') {
        return false;
    }

    $requiredColumns = [
        'fuente' => ['es_simulada', 'procedencia'],
        'afirmacion' => ['es_simulada', 'tipo_afirmacion', 'extraccion_corrida_id'],
        'afirmacion_version' => ['es_simulada', 'tipo_afirmacion', 'extraccion_corrida_id'],
    ];
    $columnRows = $pdo->query(
        "SELECT TABLE_NAME, COLUMN_NAME
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME IN ('fuente','afirmacion','afirmacion_version')"
    )->fetchAll();
    $columns = [];
    foreach ($columnRows as $row) {
        $columns[$row['TABLE_NAME']][$row['COLUMN_NAME']] = true;
    }
    foreach ($requiredColumns as $table => $names) {
        foreach ($names as $name) {
            if (!isset($columns[$table][$name])) {
                return false;
            }
        }
    }

    $requiredTables = [
        'extraccion_corrida',
        'extraccion_entidad',
        'extraccion_descarte',
        'instruccion_incrustada',
        'afirmacion_idempotencia',
        'preverix_migration_audit',
    ];
    $tableRows = $pdo->query(
        "SELECT TABLE_NAME FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME IN ('extraccion_corrida','extraccion_entidad','extraccion_descarte',
             'instruccion_incrustada','afirmacion_idempotencia','preverix_migration_audit')"
    )->fetchAll(PDO::FETCH_COLUMN);
    if (array_diff($requiredTables, $tableRows) !== []) {
        return false;
    }

    $requiredTriggers = [
        'trg_preverix_extraccion_corrida_before_insert',
        'trg_preverix_extraccion_entidad_before_insert',
        'trg_preverix_extraccion_descarte_before_insert',
        'trg_preverix_instruccion_incrustada_before_insert',
        'trg_preverix_afirmacion_before_insert',
        'trg_preverix_afirmacion_after_insert',
        'trg_preverix_afirmacion_version_before_insert',
    ];
    $triggerRows = $pdo->query(
        "SELECT TRIGGER_NAME FROM information_schema.TRIGGERS
         WHERE TRIGGER_SCHEMA = DATABASE()
           AND TRIGGER_NAME IN (
             'trg_preverix_extraccion_corrida_before_insert',
             'trg_preverix_extraccion_entidad_before_insert',
             'trg_preverix_extraccion_descarte_before_insert',
             'trg_preverix_instruccion_incrustada_before_insert',
             'trg_preverix_afirmacion_before_insert',
             'trg_preverix_afirmacion_after_insert',
             'trg_preverix_afirmacion_version_before_insert'
           )"
    )->fetchAll(PDO::FETCH_COLUMN);
    if (array_diff($requiredTriggers, $triggerRows) !== []) {
        return false;
    }

    $audit = $pdo->prepare(
        "SELECT 1 FROM preverix_migration_audit WHERE migration_tag = '004_dia4' LIMIT 1"
    );
    $audit->execute();
    return $audit->fetchColumn() !== false;
}

function extraction_source_caption(array $source): string
{
    if (!empty($source['codigo_demo'])) {
        return (string) $source['codigo_demo'];
    }
    return (string) ($source['origen'] ?: $source['enlace'] ?: ('FUENTE-' . $source['id']));
}

$migrationReady = false;
$pageError = '';
$sourceRows = [];
try {
    $migrationReady = extraction_migration_ready($pdo);
    if ($migrationReady) {
        $sourceRows = $pdo->query(
            "SELECT id, tipo_fuente, codigo_demo, enlace, origen, es_simulada,
                    procedencia, fecha_dato, fecha_consulta
             FROM fuente
             WHERE tipo_fuente IN ('oficial','demo')
             ORDER BY tipo_fuente, codigo_demo, enlace"
        )->fetchAll();
    }
} catch (PDOException $exception) {
    error_log('PREVERIX extraer migración/fuentes: ' . $exception->getMessage());
    $pageError = 'No se pudo comprobar el estado de la migración o cargar las fuentes. Revisa el registro del servidor.';
}

$defaultForm = ['fuente_id' => '', 'texto_fuente' => ''];
$flash = $_SESSION['preverix_extraer_flash'] ?? [];
unset($_SESSION['preverix_extraer_flash']);
$form = is_array($flash['form'] ?? null) ? $flash['form'] : $defaultForm;
$errors = is_array($flash['errors'] ?? null) ? $flash['errors'] : [];
$notice = is_string($flash['notice'] ?? null) ? $flash['notice'] : '';
$result = is_array($flash['result'] ?? null) ? $flash['result'] : null;

if (!isset($_SESSION['preverix_extraer_nonce']) || !is_string($_SESSION['preverix_extraer_nonce'])) {
    $_SESSION['preverix_extraer_nonce'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'fuente_id' => post_value('fuente_id'),
        'texto_fuente' => isset($_POST['texto_fuente']) && is_string($_POST['texto_fuente'])
            ? $_POST['texto_fuente']
            : '',
    ];
    $operation = post_value('operation');
    if ($operation === '') {
        $operation = 'extract';
    }
    $submittedNonce = $_POST['request_nonce'] ?? '';
    $nonceValid = is_string($submittedNonce)
        && hash_equals($_SESSION['preverix_extraer_nonce'], $submittedNonce);
    $_SESSION['preverix_extraer_nonce'] = bin2hex(random_bytes(32));

    if (!csrf_is_valid()) {
        http_response_code(403);
        $errors = ['La sesión del formulario venció o el token de seguridad no es válido. Recarga la página.'];
        $form = $defaultForm;
    } elseif (!$nonceValid) {
        http_response_code(409);
        $errors = ['Este formulario ya se envió o venció. Revisa el resultado y, si hace falta, vuelve a enviarlo.'];
        $form = $defaultForm;
    } elseif (!$migrationReady || $pageError !== '') {
        $errors = ['La extracción no se inició porque la migración 004 no está disponible o no pudo verificarse.'];
    } else {
        $sourceId = ctype_digit($form['fuente_id']) ? (int) $form['fuente_id'] : 0;
        $source = null;
        if ($sourceId > 0) {
            $sourceStatement = $pdo->prepare(
                "SELECT id, tipo_fuente, codigo_demo, enlace, origen, es_simulada,
                        procedencia, fecha_dato, fecha_consulta
                 FROM fuente
                 WHERE id = :source_id AND tipo_fuente IN ('oficial','demo')"
            );
            $sourceStatement->execute(['source_id' => $sourceId]);
            $source = $sourceStatement->fetch() ?: null;
        }
        if ($source === null) {
            $errors[] = 'Selecciona una fuente que exista actualmente en la base de datos.';
        }
        if (!in_array($operation, ['extract', 'recover'], true)) {
            $errors[] = 'La operación solicitada no es válida.';
        } elseif ($operation === 'extract' && trim($form['texto_fuente']) === '') {
            $errors[] = 'Pega el texto de la fuente antes de iniciar la extracción.';
        } elseif ($operation === 'extract' && strlen($form['texto_fuente']) > 1000000) {
            $errors[] = 'El texto fuente supera el límite de 1 MB.';
        }

        if ($errors === [] && $source !== null) {
            try {
                if ($operation === 'recover') {
                    $recovery = (new ExtractionPersistence())->recoverAcceptedEntities($pdo, (int) $source['id']);
                    $result = [
                        'recovery' => true,
                        'source_caption' => extraction_source_caption($source),
                        'recovery_stats' => $recovery,
                    ];
                    $form['texto_fuente'] = '';
                    $notice = 'Recuperación completada. Se materializaron entidades desde afirmaciones aceptadas existentes; no se ejecutó Gemini ni se modificaron afirmaciones.';
                    $_SESSION['preverix_extraer_flash'] = [
                        'form' => $form,
                        'errors' => $errors,
                        'notice' => $notice,
                        'result' => $result,
                    ];
                    header('Location: extraer.php', true, 303);
                    exit;
                }

                $extractor = GeminiExtractor::fromProjectRoot(dirname(__DIR__));
                $extraction = $extractor->extract($form['texto_fuente']);
                $verification = (new ExtractionVerifier())->verify(
                    $extraction,
                    $form['texto_fuente'],
                    [
                        'fuente_id' => (int) $source['id'],
                        'es_simulada' => (bool) $source['es_simulada'],
                        'procedencia' => $source['procedencia'],
                        'fecha_dato' => $source['fecha_dato'],
                        'codigo_demo' => $source['codigo_demo'],
                    ]
                );
                $persisted = (new ExtractionPersistence())->persist(
                    $pdo,
                    (int) $source['id'],
                    $verification
                );
                $discarded = $persisted['descartadas'];
                $duplicates = count(array_filter(
                    $discarded,
                    static fn(array $item): bool => $item['regla_vr'] === 'VR-7'
                ));
                $accepted = $persisted['aceptadas'];
                $result = [
                    'source_text' => $form['texto_fuente'],
                    'source' => [
                        'caption' => extraction_source_caption($source),
                        'provenance' => $source['procedencia'] ?: 'sin procedencia clasificada',
                        'nature' => (bool) $source['es_simulada'] ? 'DEMO · simulada' : 'Real',
                        'date' => $source['fecha_dato'] ?: 'sin fecha del dato',
                        'checked' => $source['fecha_consulta'],
                    ],
                    'proposed' => count($extraction['afirmaciones']),
                    'accepted' => count($accepted),
                    'discarded_count' => count($discarded),
                    'duplicates' => $duplicates,
                    'new_records' => count($accepted),
                    'accepted_items' => $accepted,
                    'discarded_items' => $discarded,
                    'instructions' => $verification['instrucciones_detectadas'],
                ];
                $notice = 'Extracción completada. Las afirmaciones aceptadas se guardaron y los descartes quedaron registrados.';
            } catch (GeminiApiException $exception) {
                error_log('PREVERIX extraer Gemini (' . $exception->category() . '): ' . $exception->getMessage());
                $errors[] = 'Gemini no pudo completar la extracción (' . $exception->category() . '). ' . $exception->getMessage();
            } catch (PDOException $exception) {
                error_log('PREVERIX extraer persistencia: ' . $exception->getMessage());
                $errors[] = 'No se pudo guardar el resultado. La operación se canceló; revisa la migración 004 y el registro del servidor.';
            } catch (RuntimeException | LogicException $exception) {
                error_log('PREVERIX extraer servicio: ' . $exception->getMessage());
                $errors[] = 'No se completó el procesamiento: ' . $exception->getMessage();
            }
        }
    }

    $_SESSION['preverix_extraer_flash'] = [
        'form' => $form,
        'errors' => $errors,
        'notice' => $notice,
        'result' => $result,
    ];
    header('Location: extraer.php', true, 303);
    exit;
}

$selectedSource = null;
foreach ($sourceRows as $sourceRow) {
    if ((string) $sourceRow['id'] === $form['fuente_id']) {
        $selectedSource = $sourceRow;
        break;
    }
}

page_start('Extraer afirmaciones');
if ($pageError !== '') {
    echo '<div class="notice notice-error" role="alert">' . e($pageError) . '</div>';
}
render_errors($errors);
if ($notice !== '') {
    echo '<div class="notice notice-success" role="status" aria-live="polite">' . e($notice) . '</div>';
}
if (!$migrationReady && $pageError === '') {
    echo '<div class="notice notice-warning" role="alert"><strong>La migración 004 no está aplicada o está incompleta.</strong> ';
    echo 'No se iniciará ninguna extracción ni se modificará el esquema. Aplica la migración de forma manual en una copia autorizada y vuelve a cargar esta pantalla.</div>';
}
?>
<p class="lead">Pega texto de una fuente registrada para extraer y verificar afirmaciones. El verificador aplica reglas deterministas; Gemini solo realiza la extracción estructurada.</p>

<?php if ($migrationReady && $pageError === ''): ?>
<section class="panel">
    <h2>Fuente y texto</h2>
    <form method="post" class="form-grid extraction-form" data-processing-form>
        <?php csrf_field(); ?>
        <input type="hidden" name="request_nonce" value="<?= e($_SESSION['preverix_extraer_nonce']) ?>">
        <label class="span-2">Fuente registrada
            <select name="fuente_id" required data-source-select>
                <option value="">Selecciona una fuente</option>
                <?php foreach ($sourceRows as $sourceOption): ?>
                    <?php
                    $caption = extraction_source_caption($sourceOption);
                    $provenance = $sourceOption['procedencia'] ?: 'sin procedencia clasificada';
                    $nature = (bool) $sourceOption['es_simulada'] ? 'DEMO · simulada' : 'Real';
                    $sourceDate = $sourceOption['fecha_dato'] ?: 'sin fecha del dato';
                    ?>
                    <option value="<?= e($sourceOption['id']) ?>"
                        data-code="<?= e($caption) ?>"
                        data-provenance="<?= e($provenance) ?>"
                        data-nature="<?= e($nature) ?>"
                        data-date="<?= e($sourceDate) ?>"
                        data-checked="<?= e($sourceOption['fecha_consulta']) ?>"
                        <?= (string) $sourceOption['id'] === $form['fuente_id'] ? 'selected' : '' ?>>
                        <?= e($caption) ?> · <?= e($provenance) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <dl class="detail-list span-2 source-preview" data-source-details <?= $selectedSource === null ? 'hidden' : '' ?>>
            <dt>Código de fuente</dt><dd data-source-code><?= e($selectedSource ? extraction_source_caption($selectedSource) : '') ?></dd>
            <dt>Procedencia</dt><dd data-source-provenance><?= e($selectedSource['procedencia'] ?? 'sin procedencia clasificada') ?></dd>
            <dt>Naturaleza</dt><dd data-source-nature><?= e($selectedSource ? ((bool) $selectedSource['es_simulada'] ? 'DEMO · simulada' : 'Real') : '') ?></dd>
            <dt>Fecha del dato</dt><dd data-source-date><?= e($selectedSource['fecha_dato'] ?? 'sin fecha del dato') ?></dd>
            <dt>Fecha de consulta</dt><dd data-source-checked><?= e($selectedSource['fecha_consulta'] ?? '') ?></dd>
        </dl>
        <label class="span-2">Texto de la fuente
            <textarea name="texto_fuente" rows="12" maxlength="1000000" required data-char-count><?= e($form['texto_fuente']) ?></textarea>
            <span class="muted" data-counter>0 caracteres</span>
        </label>
        <p class="form-hint">El texto se envía al extractor configurado. No pegues información personal sensible que no sea necesaria para esta prueba.</p>
        <div class="span-2">
            <button type="submit" name="operation" value="extract" data-processing-button data-processing-label="Extrayendo y verificando...">Extraer y verificar afirmaciones</button>
            <p class="processing-status" data-processing-status role="status" aria-live="polite" hidden>Procesando extracción y verificación; no vuelvas a enviar el formulario.</p>
        </div>
    </form>
</section>
<section class="panel">
    <h2>Recuperar entidades existentes</h2>
    <p>Vuelve a materializar cargos, personas y vínculos desde candidatos y afirmaciones aceptadas ya guardados para la fuente. No llama a Gemini, no crea afirmaciones y no elimina registros.</p>
    <form method="post" class="form-grid" data-processing-form>
        <?php csrf_field(); ?>
        <input type="hidden" name="request_nonce" value="<?= e($_SESSION['preverix_extraer_nonce']) ?>">
        <input type="hidden" name="operation" value="recover">
        <label class="span-2">Fuente registrada
            <select name="fuente_id" required>
                <option value="">Selecciona una fuente</option>
                <?php foreach ($sourceRows as $sourceOption): ?>
                    <option value="<?= e($sourceOption['id']) ?>" <?= (string) $sourceOption['id'] === $form['fuente_id'] ? 'selected' : '' ?>>
                        <?= e(extraction_source_caption($sourceOption)) ?> · <?= e($sourceOption['procedencia'] ?: 'sin procedencia clasificada') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="span-2">
            <button type="submit" class="secondary-button" data-processing-button data-processing-label="Recuperando entidades...">Recuperar entidades aceptadas</button>
            <p class="processing-status" data-processing-status role="status" aria-live="polite" hidden>Recuperando entidades desde afirmaciones existentes; no vuelvas a enviar el formulario.</p>
        </div>
    </form>
</section>
<?php endif; ?>

<?php if ($result !== null): ?>
<?php if (!empty($result['recovery'])): ?>
<section class="panel" role="status">
    <h2>Recuperación de entidades</h2>
    <p>Fuente: <?= e($result['source_caption']) ?></p>
    <p>Afirmaciones aceptadas relacionadas revisadas: <?= e($result['recovery_stats']['afirmaciones_revisadas']) ?></p>
    <ul>
        <?php foreach ($result['recovery_stats']['entidades'] as $name => $count): ?>
            <li><?= e(label_value($name)) ?>: <?= e($count) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php else: ?>
<section class="panel" aria-labelledby="extraction-summary-heading">
    <h2 id="extraction-summary-heading">Resumen de la extracción</h2>
    <div class="extraction-summary">
        <div class="extraction-stat"><span>Propuestas del extractor</span><strong><?= e($result['proposed']) ?></strong></div>
        <div class="extraction-stat"><span>Afirmaciones aceptadas y guardadas</span><strong><?= e($result['accepted']) ?></strong></div>
        <div class="extraction-stat"><span>Afirmaciones descartadas</span><strong><?= e($result['discarded_count']) ?></strong></div>
        <div class="extraction-stat"><span>Duplicadas (incluidas en descartes)</span><strong><?= e($result['duplicates']) ?></strong></div>
        <div class="extraction-stat"><span>Nuevas altas de afirmación en la base</span><strong><?= e($result['new_records']) ?></strong></div>
    </div>
    <p class="muted">Las duplicadas son un subconjunto de las descartadas por VR-7. Las nuevas altas cuentan afirmaciones insertadas; por eso coinciden con las aceptadas que se guardaron. Las vacantes se guardan como cargos sin titular ni vínculo.</p>
    <p class="muted">
        Fuente: <?= e($result['source']['caption']) ?> ·
        Procedencia: <?= e($result['source']['provenance']) ?> ·
        Naturaleza: <?= e($result['source']['nature']) ?> ·
        Fecha del dato: <?= e($result['source']['date']) ?> ·
        Consulta: <?= e($result['source']['checked']) ?>
    </p>
</section>

<section class="panel">
    <h2>Afirmaciones aceptadas <span class="count"><?= e($result['accepted']) ?></span></h2>
    <?php if ($result['accepted_items'] === []): ?>
        <p class="muted">No hubo afirmaciones aceptadas.</p>
    <?php else: ?>
        <div class="extraction-list">
            <?php foreach ($result['accepted_items'] as $item): $candidate = $item['candidato']; ?>
                <article class="extraction-item">
                    <h3><?= e($candidate['sujeto']) ?></h3>
                    <?php if ($candidate['sujeto_original'] !== $candidate['sujeto']): ?>
                        <p class="muted">Sujeto extraído: <?= e($candidate['sujeto_original']) ?></p>
                    <?php endif; ?>
                    <dl class="detail-list">
                        <dt>Atributo</dt><dd><?= e($candidate['atributo']) ?></dd>
                        <dt>Valor</dt><dd><?= e($candidate['valor']) ?></dd>
                        <dt>Evidencia</dt><dd><?= evidence_badge($candidate['estado_evidencia']) ?></dd>
                        <dt>Vigencia</dt><dd><?= e(label_value($candidate['vigencia'])) ?></dd>
                    </dl>
                    <blockquote><?= e($candidate['texto_literal']) ?></blockquote>
                    <?php if (!empty($candidate['es_vacante']) && $item['cargo_id'] !== null): ?>
                        <p class="muted">Cargo vacante materializado · ID <?= e($item['cargo_id']) ?> · sin titular ni vínculo.</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Afirmaciones descartadas <span class="count"><?= e($result['discarded_count']) ?></span></h2>
    <?php if ($result['discarded_items'] === []): ?>
        <p class="muted">No hubo afirmaciones descartadas.</p>
    <?php else: ?>
        <div class="extraction-list">
            <?php foreach ($result['discarded_items'] as $discard): ?>
                <article class="extraction-item">
                    <h3><?= e($discard['regla_vr']) ?></h3>
                    <p><?= e($discard['motivo']) ?></p>
                    <details>
                        <summary>Candidato original</summary>
                        <pre><?= e($discard['candidato_original']) ?></pre>
                    </details>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Instrucciones incrustadas detectadas <span class="count"><?= e(count($result['instructions'])) ?></span></h2>
    <?php if ($result['instructions'] === []): ?>
        <p class="muted">No se detectaron instrucciones incrustadas verificables en el texto fuente.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($result['instructions'] as $instruction): ?>
                <li><code><?= e($instruction) ?></code></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <details>
        <summary>Texto fuente procesado</summary>
        <pre><?= e($result['source_text']) ?></pre>
    </details>
</section>
<?php endif; ?>
<?php endif; ?>
<?php page_end(); ?>
