<?php
require __DIR__.'/app/services/AuditorService.php';

$c = ['estado_cobertura'=>'pendiente'];

$a = [
    'es_simulada'=>0,
    'fuente_es_simulada'=>0,
    'estado_evidencia'=>'sugerido_por_preverix'
];

function comprobar($esperado,$observado) {
    if ($esperado !== $observado) {
        throw new RuntimeException("FALLO: ".$esperado);
    }
    echo "OK: ".$observado.PHP_EOL;
}

comprobar('Sin evidencia',clasificarCelda($c,[]));
comprobar('Solo sugerida',clasificarCelda($c,[$a]));

$a['estado_evidencia']='reportado_por_tercero';
comprobar('Evidencia parcial',clasificarCelda($c,[$a]));

$a['estado_evidencia']='confirmado_por_el_cliente';
comprobar('Con evidencia del cliente',clasificarCelda($c,[$a]));

$a['estado_evidencia']='corroborado_por_fuentes_independientes';
comprobar('Con evidencia del cliente',clasificarCelda($c,[$a]));

$a['es_simulada']=1;
comprobar('Solo sugerida',clasificarCelda($c,[$a]));

$c['estado_cobertura']='no_aplica';
comprobar('No aplica',clasificarCelda($c,[]));

echo "Todas las pruebas unitarias superadas.".PHP_EOL;