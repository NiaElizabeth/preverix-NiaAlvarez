<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$errors = [];
$message = '';
$organizationQuery = $pdo->query(
    "SELECT id, razon_social, nombre_comercial
     FROM organizacion
     WHERE razon_social = 'Minera Las Bambas'
        OR nombre_comercial = 'Las Bambas'
        OR alias_espanol = 'Minera Las Bambas'
     ORDER BY razon_social"
);
$organizations = $organizationQuery->fetchAll();
$organizationIds = array_map(static fn(array $row): int => (int) $row['id'], $organizations);

$postedId = post_value('expediente_id');
$queryId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
$selectedId = ctype_digit($postedId) ? (int) $postedId : (ctype_digit($queryId) ? (int) $queryId : 0);
$selected = null;
if ($selectedId > 0) {
    $statement = $pdo->prepare(
        "SELECT e.*
         FROM expediente AS e
         JOIN organizacion AS o ON o.id = e.cliente_organizacion_id
         WHERE e.id = :id
           AND (o.razon_social = :name1 OR o.nombre_comercial = :name2 OR o.alias_espanol = :name3)"
    );
    $statement->execute([
        'id' => $selectedId,
        'name1' => 'Minera Las Bambas',
        'name2' => 'Las Bambas',
        'name3' => 'Minera Las Bambas',
    ]);
    $selected = $statement->fetch() ?: null;
    if ($selected === null) {
        $errors[] = 'No se encontro el expediente seleccionado para Minera Las Bambas.';
    }
}

$form = [
    'cliente_organizacion_id' => $selected ? (string) $selected['cliente_organizacion_id'] : '',
    'pais' => $selected['pais'] ?? '',
    'oferta' => $selected['oferta'] ?? '',
    'objetivo' => $selected['objetivo'] ?? '',
    'estado' => $selected['estado'] ?? 'activo',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        $errors[] = 'La sesion del formulario vencio. Recarga la pagina e intenta nuevamente.';
    }

    $action = post_value('action');
    if ($action === 'save_expediente') {
        $form = [
            'cliente_organizacion_id' => post_value('cliente_organizacion_id'),
            'pais' => post_value('pais'),
            'oferta' => post_value('oferta'),
            'objetivo' => post_value('objetivo'),
            'estado' => post_value('estado'),
        ];
        $clientId = filter_var($form['cliente_organizacion_id'], FILTER_VALIDATE_INT);
        $validStates = ['activo', 'pausado', 'cerrado'];
        if ($clientId === false || !in_array((int) $clientId, $organizationIds, true)) {
            $errors[] = 'Selecciona una organizacion de Minera Las Bambas registrada.';
        }
        if ($form['pais'] === '' || strlen($form['pais']) > 100) {
            $errors[] = 'El pais es obligatorio y no debe superar 100 caracteres.';
        }
        if ($form['oferta'] === '' || strlen($form['oferta']) > 500) {
            $errors[] = 'La oferta es obligatoria y no debe superar 500 caracteres.';
        }
        if ($form['objetivo'] === '') {
            $errors[] = 'El objetivo es obligatorio.';
        }
        if (!in_array($form['estado'], $validStates, true)) {
            $errors[] = 'El estado seleccionado no es valido.';
        }
        if ($selectedId > 0 && $selected === null) {
            $errors[] = 'No se puede editar un expediente que no se pudo cargar.';
        }

        if ($errors === []) {
            try {
                $pdo->beginTransaction();
                if ($selectedId > 0) {
                    $statement = $pdo->prepare(
                        'UPDATE expediente
                         SET cliente_organizacion_id = :client,
                             pais = :country,
                             oferta = :offer,
                             objetivo = :objective,
                             estado = :status
                         WHERE id = :id'
                    );
                    $statement->execute([
                        'client' => (int) $clientId,
                        'country' => $form['pais'],
                        'offer' => $form['oferta'],
                        'objective' => $form['objetivo'],
                        'status' => $form['estado'],
                        'id' => $selectedId,
                    ]);
                    $savedId = $selectedId;
                } else {
                    $statement = $pdo->prepare(
                        "INSERT INTO expediente
                         (cliente_organizacion_id, pais, oferta, objetivo, ruta, estado)
                         VALUES (:client, :country, :offer, :objective, 'R00', :status)"
                    );
                    $statement->execute([
                        'client' => (int) $clientId,
                        'country' => $form['pais'],
                        'offer' => $form['oferta'],
                        'objective' => $form['objetivo'],
                        'status' => $form['estado'],
                    ]);
                    $savedId = (int) $pdo->lastInsertId();
                }
                $pdo->commit();
                header('Location: expediente.php?id=' . $savedId . '&saved=1', true, 303);
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('PREVERIX expediente: ' . $exception->getMessage());
                $errors[] = 'La base de datos rechazo el guardado del expediente. Revisa las restricciones del esquema.';
            }
        }
    } elseif ($action === 'advance_route') {
        if (!$selected || $selected['ruta'] !== 'R00') {
            $errors[] = 'Selecciona un expediente en R00 antes de avanzar.';
        }
        if ($errors === []) {
            // La condición y el cambio se ejecutan juntos. El trigger conserva el historial.
            $statement = $pdo->prepare(
                "UPDATE expediente e JOIN organizacion o ON o.id = e.cliente_organizacion_id
                 SET e.ruta = 'R01'
                 WHERE e.id = ? AND e.ruta = 'R00' AND EXISTS (
                    SELECT 1 FROM vista_afirmacion_actual a
                    WHERE a.estado_evidencia = 'confirmado_por_el_cliente'
                      AND a.tipo_afirmacion = 'hecho'
                      AND a.procedencia = 'oficial_del_cliente' AND a.enlace IS NOT NULL
                      AND a.es_simulada = 0 AND a.fuente_es_simulada = 0
                      AND a.vigencia = 'vigente_con_evidencia'
                      AND a.fecha_dato IS NOT NULL AND a.fecha_dato <= CURRENT_DATE
                      AND CURRENT_DATE <= DATE_ADD(a.fecha_dato, INTERVAL 24 MONTH)
                      AND (
                        (a.atributo = 'canal' AND a.sujeto IN (o.razon_social, o.nombre_comercial, o.alias_espanol))
                        OR (a.atributo = 'titulo' AND EXISTS (
                            SELECT 1 FROM cargo c JOIN sede s ON s.id = c.sede_id
                            WHERE s.organizacion_id = e.cliente_organizacion_id
                              AND c.es_simulado = 0 AND c.familia IS NOT NULL AND c.nivel IS NOT NULL
                              AND c.titulo_original = a.sujeto AND c.titulo_original = a.valor
                        ))
                      )
                 )"
            );
            $statement->execute([$selectedId]);
            if ($statement->rowCount() === 1) {
                header('Location: expediente.php?id='.$selectedId.'&avance=1', true, 303);
                exit;
            }
            $errors[] = 'Para avanzar se requiere un cargo pertinente o un canal oficial del cliente con evidencia vigente.';
        }
    } elseif ($action === 'add_decision') {
        $decision = post_value('decision');
        $author = post_value('autor');
        $decisionDate = post_value('fecha');
        if ($selectedId < 1 || $selected === null) {
            $errors[] = 'Guarda o selecciona un expediente antes de anexar una decision.';
        }
        if ($decision === '') {
            $errors[] = 'La decision es obligatoria.';
        }
        if ($author === '' || strlen($author) > 255) {
            $errors[] = 'El autor es obligatorio y no debe superar 255 caracteres.';
        }
        if (!date_is_valid($decisionDate)) {
            $errors[] = 'Ingresa una fecha valida para la decision.';
        }
        if ($errors === []) {
            try {
                $statement = $pdo->prepare(
                    'INSERT INTO expediente_decision (expediente_id, decision, autor, fecha)
                     VALUES (:expediente, :decision, :author, :date)'
                );
                $statement->execute([
                    'expediente' => $selectedId,
                    'decision' => $decision,
                    'author' => $author,
                    'date' => $decisionDate,
                ]);
                header('Location: expediente.php?id=' . $selectedId . '&decision=1', true, 303);
                exit;
            } catch (PDOException $exception) {
                error_log('PREVERIX decision: ' . $exception->getMessage());
                $errors[] = 'La base de datos rechazo la decision. No se modifico el historial.';
            }
        }
    } else {
        $errors[] = 'Accion de formulario no reconocida.';
    }
}

if (isset($_GET['saved'])) {
    $message = 'Expediente guardado. El esquema genera automaticamente la version y las nueve celdas pendientes.';
}
if (isset($_GET['avance']) && ($selected['ruta'] ?? '') === 'R01') {
    $message = 'Ruta R01 iniciada. La solicitud formal de cotización sigue siendo el objetivo.';
}
if (isset($_GET['decision'])) {
    $message = 'Decision anexada al historial.';
}

$expedientes = $pdo->query(
    "SELECT e.id, e.oferta, e.ruta, e.estado, e.version_actual, o.razon_social,
            (SELECT d.fecha FROM expediente_decision AS d
             WHERE d.expediente_id = e.id ORDER BY d.fecha DESC, d.id DESC LIMIT 1) AS ultima_decision
     FROM expediente AS e
     JOIN organizacion AS o ON o.id = e.cliente_organizacion_id
     WHERE o.razon_social = 'Minera Las Bambas'
        OR o.nombre_comercial = 'Las Bambas'
        OR o.alias_espanol = 'Minera Las Bambas'
     ORDER BY e.id DESC"
)->fetchAll();

$cells = [];
$decisions = [];
$partialResults = [];
if ($selected !== null) {
    $statement = $pdo->prepare(
        'SELECT dimension, celda, estado_cobertura, es_critica, busqueda_planificada_completada
         FROM celda_matriz WHERE expediente_id = :id ORDER BY dimension, celda'
    );
    $statement->execute(['id' => $selectedId]);
    $cells = $statement->fetchAll();

    $statement = $pdo->prepare(
        'SELECT decision, autor, fecha FROM expediente_decision
         WHERE expediente_id = :id ORDER BY fecha DESC, id DESC'
    );
    $statement->execute(['id' => $selectedId]);
    $decisions = $statement->fetchAll();

    $statement = $pdo->prepare(
        'SELECT causa, declarada_en FROM resultado_parcial
         WHERE expediente_id = :id ORDER BY declarada_en DESC, id DESC'
    );
    $statement->execute(['id' => $selectedId]);
    $partialResults = $statement->fetchAll();
}

page_start('Ficha del expediente');
render_errors($errors);
if ($message !== '') {
    echo '<div class="notice notice-success">' . e($message) . '</div>';
}
?>
<p class="lead">Caso de demostracion para Minera Las Bambas. La oferta hipotetica no representa una necesidad ni una compra publicada por el cliente.</p>
<?php if ($organizations === []): ?>
    <div class="notice notice-warning">No hay una organizacion de Las Bambas cargada. Importa primero <code>database/seed.sql</code>.</div>
<?php endif; ?>
<section class="panel">
    <h2><?= $selectedId > 0 ? 'Editar ficha' : 'Crear ficha' ?></h2>
    <form method="post" class="form-grid">
        <?php csrf_field(); ?>
        <input type="hidden" name="action" value="save_expediente">
        <input type="hidden" name="expediente_id" value="<?= e($selectedId ?: '') ?>">
        <label>Cliente
            <select name="cliente_organizacion_id" required>
                <option value="">Selecciona Minera Las Bambas</option>
                <?php foreach ($organizations as $organization): ?>
                    <option value="<?= e($organization['id']) ?>" <?= (string) $organization['id'] === $form['cliente_organizacion_id'] ? 'selected' : '' ?>>
                        <?= e($organization['nombre_comercial'] ?: $organization['razon_social']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Pais
            <input name="pais" maxlength="100" required value="<?= e($form['pais']) ?>">
        </label>
        <label class="span-2">Oferta
            <input name="oferta" maxlength="500" required value="<?= e($form['oferta']) ?>">
        </label>
        <label>Objetivo
            <textarea name="objetivo" rows="4" required><?= e($form['objetivo']) ?></textarea>
        </label>
        <label>Estado
            <select name="estado" required>
                <?php foreach (['activo', 'pausado', 'cerrado'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $form['estado'] === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="span-2 route-note">
            <strong>Ruta:</strong> <?= e($selected['ruta'] ?? 'R00') ?>.
        </div>
        <div class="span-2"><button type="submit">Guardar ficha</button></div>
    </form>
    <?php if ($selected && $selected['ruta'] === 'R00'): ?>
        <form method="post" class="route-actions">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="advance_route">
            <input type="hidden" name="expediente_id" value="<?= e($selectedId) ?>">
            <button type="submit" class="secondary-button">Validar evidencia y avanzar a R01</button>
        </form>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Expedientes de Minera Las Bambas</h2>
    <?php if ($expedientes === []): ?>
        <p>Aun no hay expedientes para el cliente objetivo.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>ID</th><th>Oferta</th><th>Ruta</th><th>Estado</th><th>Version</th><th>Ultima decision</th><th></th></tr></thead>
            <tbody><?php foreach ($expedientes as $row): ?>
                <tr>
                    <td><?= e($row['id']) ?></td><td><?= e($row['oferta']) ?></td>
                    <td><?= e($row['ruta']) ?></td><td><?= e($row['estado']) ?></td>
                    <td><?= e($row['version_actual']) ?></td><td><?= e($row['ultima_decision'] ?? 'Sin decisiones') ?></td>
                    <td><a href="expediente.php?id=<?= e($row['id']) ?>">Abrir</a></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>

<?php if ($selected !== null): ?>
    <section class="panel">
        <div class="section-heading">
            <h2>Matriz de investigación</h2>
            <div>
                <a class="secondary-button" href="auditor.php?id=<?= e($selectedId) ?>">Auditar</a>
                <a class="primary-button" href="plan.php?id=<?= e($selectedId) ?>">Plan R01</a>
            </div>
        </div>
        <?php if ($cells === []): ?>
            <p class="notice notice-warning">El expediente no tiene celdas de investigación.</p>
        <?php else: ?>
            <div class="matrix-grid">
                <?php foreach ($cells as $cell): ?>
                    <article class="matrix-card">
                        <small><?= e($cell['dimension']) ?></small>
                        <strong><?= e($cell['celda']) ?></strong>
                        <span class="badge"><?= e(label_value($cell['estado_cobertura'])) ?></span>
                        <?php if ($cell['es_critica']): ?><span class="badge badge-demo">Crítica</span><?php endif; ?>
                        <small><?= $cell['busqueda_planificada_completada'] ? 'Búsqueda completada' : 'Búsqueda por completar' ?></small>
                        <a href="directorio.php?<?= e(http_build_query(['familia'=>$cell['celda'], 'nivel'=>$cell['dimension']])) ?>">Ver cargos</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php foreach ($cells as $cell): ?>
            <?php if ($cell['es_critica'] && $cell['estado_cobertura'] === 'vacio_declarado' && $cell['busqueda_planificada_completada']): ?>
                <p class="notice notice-warning">Celda critica vacia despues de la busqueda: <?= e($cell['dimension'] . ' / ' . $cell['celda']) ?>.</p>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php foreach ($partialResults as $partial): ?>
            <p class="notice notice-warning">Resultado parcial (no expediente completo): <?= e($partial['causa']) ?></p>
        <?php endforeach; ?>
    </section>

    <section class="panel">
        <h2>Anexar decision</h2>
        <p>Las decisiones se agregan; no se editan ni eliminan.</p>
        <form method="post" class="form-grid">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="add_decision">
            <input type="hidden" name="expediente_id" value="<?= e($selectedId) ?>">
            <label>Decision
                <textarea name="decision" rows="3" required></textarea>
            </label>
            <label>Autor
                <input name="autor" maxlength="255" required>
            </label>
            <label>Fecha
                <input type="date" name="fecha" required>
            </label>
            <div><button type="submit">Anexar decision</button></div>
        </form>
        <?php if ($decisions !== []): ?>
            <ol class="decision-list"><?php foreach ($decisions as $decision): ?>
                <li><strong><?= e($decision['fecha']) ?> · <?= e($decision['autor']) ?></strong><br><?= nl2br(e($decision['decision'])) ?></li>
            <?php endforeach; ?></ol>
        <?php else: ?>
            <p>No hay decisiones registradas.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php page_end($selected ? $selectedId : null); ?>
