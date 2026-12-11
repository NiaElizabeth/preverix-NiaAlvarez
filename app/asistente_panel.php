<?php
if (!isset($agenteUrl)) {
    http_response_code(404);
    exit;
}
?>
<div class="assistant" data-assistant data-endpoint="<?= e($agenteUrl) ?>" hidden>
    <button type="button" class="assistant-launch" aria-controls="assistant-panel" aria-expanded="false">
        <span class="assistant-launch-icon" aria-hidden="true"></span>
        <span data-assistant-launch-label>Asistente</span>
    </button>
    <aside id="assistant-panel" class="assistant-panel" aria-labelledby="assistant-title" hidden>
        <header class="assistant-header">
            <div>
                <h2 id="assistant-title">Asistente PREVERIX</h2>
                <p class="assistant-context" data-assistant-context>Cargando expediente…</p>
            </div>
            <button type="button" class="assistant-close" aria-label="Cerrar asistente">×</button>
        </header>
        <div class="assistant-transcript" role="log" aria-label="Conversación" tabindex="0"></div>
        <div class="assistant-suggestions" aria-label="Preguntas rápidas">
            <button type="button" data-question="¿Cuál es el objetivo y la ruta actual del expediente?">Expediente</button>
            <button type="button" data-question="¿Qué evidencia documentada debo revisar primero? Cita su ID.">Evidencias</button>
            <button type="button" data-question="¿Qué cargos del directorio tienen respaldo documental? Distingue los registros DEMO.">Directorio</button>
            <button type="button" data-question="¿Qué vacíos detectó el auditor y qué tareas de verificación siguen pendientes?">Vacíos del auditor</button>
        </div>
        <form class="assistant-form" method="post" action="<?= e($agenteUrl) ?>">
            <?php csrf_field(); ?>
            <label for="assistant-question">Tu pregunta</label>
            <div class="assistant-compose">
                <textarea id="assistant-question" name="pregunta" rows="2" maxlength="2000" placeholder="Escribe una pregunta" required></textarea>
                <button type="submit">Enviar</button>
            </div>
            <p class="assistant-status" role="status" hidden></p>
            <p class="assistant-error" role="alert" hidden></p>
        </form>
        <footer class="assistant-footer"><a href="<?= e($agenteUrl) ?>" data-assistant-full>Ver agente en pantalla completa</a></footer>
    </aside>
</div>
