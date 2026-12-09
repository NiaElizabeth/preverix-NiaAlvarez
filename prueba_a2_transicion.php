<?php
require __DIR__.'/app/services/AuditorService.php';

$celda = ['estado_cobertura'=>'pendiente'];

$evidencia = [
    'es_simulada'=>0,
    'fuente_es_simulada'=>0,
    'estado_evidencia'=>'confirmado_por_el_cliente',
    'vigencia'=>'vigente_con_evidencia'
];

$antes = clasificarCelda($celda, []);
$despues = clasificarCelda($celda, [$evidencia]);

echo "PRUEBA A2 - Escenario sintetico aislado".PHP_EOL;
echo "Antes: ".$antes.PHP_EOL;
echo "Despues: ".$despues.PHP_EOL;

if (
    $antes !== 'Sin evidencia' ||
    $despues !== 'Con evidencia del cliente'
) {
    exit("ERROR: Transicion incorrecta".PHP_EOL);
}

$evidencia['es_simulada'] = 1;
$demo = clasificarCelda($celda, [$evidencia]);

echo "Control DEMO: ".$demo.PHP_EOL;

if ($demo === 'Con evidencia del cliente') {
    exit("ERROR: Evidencia DEMO aceptada".PHP_EOL);
}

echo "OK: Transicion y proteccion DEMO verificadas.".PHP_EOL;
echo "Base de datos sin modificaciones.".PHP_EOL;