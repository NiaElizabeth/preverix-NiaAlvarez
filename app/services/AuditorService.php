<?php
declare(strict_types=1);

function mensajeSinVaciosDetectados(array $celdas, array $vacios): ?string
{
    if ($vacios !== [] || count($celdas) !== 9) {
        return null;
    }

    return 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos';
}

function clasificarCelda(array $c, array $evidencias): string
{
    if (($c['estado_cobertura'] ?? '') === 'no_aplica') {
        return 'No aplica';
    }

    $parcial = false;

    foreach ($evidencias as $a) {
        if ($a['es_simulada'] || $a['fuente_es_simulada']) {
            continue;
        }

        if (in_array($a['estado_evidencia'], [
            'confirmado_por_el_cliente',
            'corroborado_por_fuentes_independientes'
        ], true)) {
            return 'Con evidencia del cliente';
        }

        if (in_array($a['estado_evidencia'], [
            'reportado_por_tercero',
            'declarado_por_el_profesional'
        ], true)) {
            $parcial = true;
        }
    }

    if ($parcial) {
        return 'Evidencia parcial';
    }

    return $evidencias ? 'Solo sugerida' : 'Sin evidencia';
}

function evaluarCelda(array $c, array $evidencias): array
{
    $c['resultado'] = clasificarCelda($c,$evidencias);
    $c['motivo'] = match($c['resultado']) {
        'Sin evidencia' => 'No existen afirmaciones vigentes vinculadas a los cargos de esta celda.',
        'Solo sugerida' => 'No existe respaldo suficiente para confirmar los cargos registrados.',
        'Evidencia parcial' => 'Existe evidencia declarada o reportada, pero falta confirmacion o corroboracion independiente.',
        'No aplica' => 'Celda excluida expresamente del alcance.',
        default => 'Existe evidencia vigente confirmada o corroborada.'
    };

    $objetivo = match($c['celda']) {
        'Compras de bienes' => 'Investigar el registro oficial de proveedores y los cargos responsables de compras de bienes.',
        'Contratos' => 'Investigar los procedimientos oficiales de contratacion y los cargos responsables de contratos.',
        default => 'Investigar los cargos tecnicos de mantenimiento y planta relacionados con FRP/PRFV.'
    };

    $c['tarea'] = match($c['resultado']) {
        'Sin evidencia' => $objetivo,
        'Solo sugerida' => 'Verificar los cargos sugeridos. '.$objetivo,
        'Evidencia parcial' => 'Buscar confirmacion o corroboracion independiente. '.$objetivo,
        default => 'No requiere tarea correctiva.'
    };
    $c['consulta'] = 'Las Bambas '.$c['celda'].' '.$c['dimension'];
    return $c;
}

function celdasConTareasCorrectivas(array $celdas): array
{
    return array_values(array_filter(
        $celdas,
        fn($c) => !in_array($c['resultado'], [
            'No aplica',
            'Con evidencia del cliente'
        ], true)
    ));
}

function auditarExpediente(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare(
        "SELECT * FROM celda_matriz
         WHERE expediente_id=? ORDER BY id"
    );
    $stmt->execute([$id]);
    $celdas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $cargosQuery = $pdo->prepare(
        'SELECT codigo_demo, titulo_original, es_simulado FROM cargo WHERE familia=? AND nivel=?'
    );
    $vigencia = "vigencia='vigente_con_evidencia'
        AND fecha_dato IS NOT NULL AND CURRENT_DATE <= DATE_ADD(fecha_dato, INTERVAL 24 MONTH)";
    $afirmacionesCargo = $pdo->prepare(
        "SELECT id, es_simulada, fuente_es_simulada, estado_evidencia FROM vista_afirmacion_actual
         WHERE sujeto=? AND $vigencia"
    );
    $afirmacionCelda = $pdo->prepare(
        "SELECT id, es_simulada, fuente_es_simulada, estado_evidencia FROM vista_afirmacion_actual
         WHERE id=? AND $vigencia"
    );

    foreach ($celdas as &$c) {
        $cargosQuery->execute([$c['celda'], $c['dimension']]);
        $cargos = $cargosQuery->fetchAll(PDO::FETCH_ASSOC);
        $c['cargos'] = count($cargos);
        $c['simulados'] = count(array_filter($cargos, fn($cargo) => (bool) $cargo['es_simulado']));

        $evidencias = [];
        if ($c['afirmacion_id'] !== null) {
            $afirmacionCelda->execute([$c['afirmacion_id']]);
            $afirmacion = $afirmacionCelda->fetch(PDO::FETCH_ASSOC);
            if ($afirmacion) {
                $evidencias[$afirmacion['id']] = $afirmacion;
            }
        }

        foreach ($cargos as $cargo) {
            $afirmacionesCargo->execute([$cargo['codigo_demo'] ?? $cargo['titulo_original']]);
            foreach ($afirmacionesCargo->fetchAll(PDO::FETCH_ASSOC) as $a) {
                $evidencias[$a['id']] = $a;
            }
        }

        $c['afirmaciones'] = count($evidencias);
        $c = evaluarCelda($c, $evidencias);
        $c['afirmaciones_citadas'] = array_keys($evidencias);
    }
    unset($c);

    $vacios = celdasConTareasCorrectivas($celdas);

    return [
        'expediente_id'=>$id,
        'celdas'=>$celdas,
        'total_vacios'=>count($vacios),
        'vacios'=>$vacios
    ];
}