<?php
declare(strict_types=1);

require_once __DIR__.'/../app/services/AgentService.php';

$cases = [
    ['Los registros disponibles son demostrativos.', [['demo'=>false]], 'Las citas incluyen registros documentales.'],
    ['Todos los registros son simulados.', [['demo'=>true]], 'Todos los registros son simulados.'],
    ['Hay una licitación abierta.', [], 'No hay citas verificables suficientes'],
];

foreach ($cases as [$respuesta, $citas, $esperado]) {
    if (!str_starts_with(agente_texto_con_fuentes($respuesta, $citas), $esperado)) {
        throw new RuntimeException('La respuesta publicada contradice el respaldo disponible.');
    }
}
echo count($cases)." aprobadas, 0 fallidas.\n";
