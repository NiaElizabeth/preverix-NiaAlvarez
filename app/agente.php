<?php
declare(strict_types=1);

require __DIR__.'/bootstrap.php';
require_once __DIR__.'/services/AgentService.php';

$json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$expediente = find_expediente($pdo, $_GET['id'] ?? $_SESSION['asistente_expediente_id'] ?? null);
$expedienteId = (int) ($expediente['id'] ?? 0);
$contexto = $expedienteId ? [
    'id'=>$expedienteId,
    'cliente'=>$expediente['razon_social'],
    'ruta'=>$expediente['ruta'],
] : null;
$historial = $_SESSION['asistente_historial'][$expedienteId] ?? [];
$pregunta = post_value('pregunta');
$error = '';
$status = 200;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        $error = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
        $status = 403;
    } elseif (!$expedienteId) {
        $error = 'Selecciona un expediente para consultar al agente.';
        $status = 404;
    } elseif ($pregunta === '' || !mb_check_encoding($pregunta, 'UTF-8') || mb_strlen($pregunta) > 2000) {
        $error = 'Escribe una pregunta de hasta 2000 caracteres.';
        $status = 422;
    } else {
        session_write_close();
        $resultado = responder_agente($dsn, $db['username'], $expedienteId, $pregunta, $historial);
        session_start();
        $error = $resultado['error'];
        if ($error === '') {
            unset($resultado['error']);
            $historial = array_slice([
                ...($_SESSION['asistente_historial'][$expedienteId] ?? []),
                ['pregunta'=>$pregunta] + $resultado,
            ], -12);
            $_SESSION['asistente_historial'][$expedienteId] = $historial;
            // Conserva los expedientes consultados más recientemente dentro de esta sesión.
            $guardado = $_SESSION['asistente_historial'][$expedienteId];
            unset($_SESSION['asistente_historial'][$expedienteId]);
            $_SESSION['asistente_historial'][$expedienteId] = $guardado;
            $_SESSION['asistente_historial'] = array_slice($_SESSION['asistente_historial'], -8, null, true);
            if (!$json) {
                header('Location: agente.php?id='.$expedienteId, true, 303);
                exit;
            }
        } else {
            $status = 422;
        }
    }
}

if ($json) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(compact('contexto', 'historial', 'error'), JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code($status);
page_start('Agente estratega PREVERIX');
?>
<p class="lead">Consulta expedientes, vacíos y evidencias mediante herramientas de lectura.</p>
<?php render_errors($error ? [$error] : []); ?>
<?php if ($contexto): ?>
    <p><?= e($contexto['cliente']) ?> · Expediente #<?= e($contexto['id']) ?> · <?= e($contexto['ruta']) ?></p>
<?php else: ?>
    <p><a href="expediente.php">Selecciona un expediente</a> para consultar al agente.</p>
<?php endif; ?>
<?php foreach ($historial as $turno): ?>
    <article class="panel">
        <h2><?= e($turno['pregunta']) ?></h2>
        <div class="assistant-speaker"><img class="assistant-avatar" src="assets/preverix-assistant.svg" alt="" width="22" height="22"> PREVERIX</div>
        <p class="assistant-text"><?= e($turno['respuesta']) ?></p>
        <?php if ($turno['referencias']): ?>
            <details><summary>Fuentes verificadas</summary><ul>
                <?php foreach ($turno['referencias'] as $cita): ?>
                    <li>
                        ID <?= e($cita['id']) ?> · <?= e($cita['sujeto']) ?>
                        <?php if ($cita['demo']): ?>· DEMO<?php endif; ?>
                        <br><?= e($cita['confianza']) ?> · <?= e($cita['vigencia']) ?>
                        <?php if ($cita['enlace']): ?>
                            · <a href="<?= e($cita['enlace']) ?>" target="_blank" rel="noopener noreferrer">Abrir fuente</a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul></details>
        <?php endif; ?>
        <?php if ($turno['traza']): ?>
            <details><summary>Herramientas ejecutadas</summary><ul>
                <?php foreach ($turno['traza'] as $t): ?>
                    <li><?= e($t['herramienta']) ?> · <?= e($t['registros']) ?> registros</li>
                <?php endforeach; ?>
            </ul></details>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
<form method="post" class="panel" data-processing-form>
    <?php csrf_field(); ?>
    <label for="pregunta">Consulta al agente</label>
    <textarea id="pregunta" name="pregunta" rows="4" maxlength="2000" required><?= e($error ? $pregunta : '') ?></textarea>
    <button type="submit" data-processing-button <?= $expedienteId ? '' : 'disabled' ?>>Consultar agente</button>
    <p data-processing-status role="status" hidden>Consultando a Gemini…</p>
</form>
<p>El plan no garantiza una solicitud de cotización.</p>
<?php page_end($expedienteId ?: null); ?>
