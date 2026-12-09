<?php
declare(strict_types=1);

function auditarExpediente(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare(
        "SELECT * FROM celda_matriz
         WHERE expediente_id=? ORDER BY id"
    );
    $stmt->execute([$id]);
    $celdas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($celdas as &$c) {
        $q = $pdo->prepare(
            "SELECT * FROM cargo
             WHERE familia=? AND nivel=?"
        );
        $q->execute([$c['celda'],$c['dimension']]);
        $cargos = $q->fetchAll(PDO::FETCH_ASSOC);

        $c['cargos'] = count($cargos);
        $c['simulados'] = count(array_filter(
            $cargos, fn($x) => (int)$x['es_simulado'] === 1
        ));

        $evidencias = [];

        foreach ($cargos as $cargo) {
            $q = $pdo->prepare(
                "SELECT * FROM vista_afirmacion_actual
                 WHERE (sujeto=? OR sujeto=?)
                 AND vigencia='vigente_con_evidencia'
                 AND fecha_dato IS NOT NULL
                 AND CURRENT_DATE <= DATE_ADD(
                     fecha_dato, INTERVAL 24 MONTH
                 )"
            );
            $q->execute([
                $cargo['codigo_demo'],
                $cargo['titulo_original']
            ]);

            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $a) {
                $evidencias[$a['id']] = $a;
            }
        }

        $c['afirmaciones'] = count($evidencias);
        $confirmada = false;
        $parcial = false;

        foreach ($evidencias as $a) {
            if ($a['es_simulada'] || $a['fuente_es_simulada']) {
                continue;
            }

            if (in_array($a['estado_evidencia'], [
                'confirmado_por_el_cliente',
                'corroborado_por_fuentes_independientes'
            ], true)) {
                $confirmada = true;
            }

            if (in_array($a['estado_evidencia'], [
                'reportado_por_tercero',
                'declarado_por_el_profesional'
            ], true)) {
                $parcial = true;
            }
        }

        if (($c['estado_cobertura'] ?? '') === 'no_aplica') {
            $c['resultado'] = 'No aplica';
        } elseif ($confirmada) {
            $c['resultado'] = 'Con evidencia del cliente';
        } elseif ($parcial) {
            $c['resultado'] = 'Evidencia parcial';
        } elseif ($evidencias) {
            $c['resultado'] = 'Solo sugerida';
        } else {
            $c['resultado'] = 'Sin evidencia';
        }

        $c['motivo'] = $c['resultado'];
        $c['tarea'] = 'Verificar cargos y evidencias en fuentes oficiales.';
        $c['consulta'] = 'Las Bambas '.$c['celda'].' '.$c['dimension'];
        $c['afirmaciones_citadas'] = array_keys($evidencias);
    }
    unset($c);

    $vacios = array_values(array_filter(
        $celdas,
        fn($c) => !in_array($c['resultado'], [
            'No aplica',
            'Con evidencia del cliente'
        ], true)
    ));

    return [
        'expediente_id'=>$id,
        'celdas'=>$celdas,
        'total_vacios'=>count($vacios),
        'vacios'=>$vacios
    ];
}