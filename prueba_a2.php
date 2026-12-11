<?php
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/services/AuditorService.php';

$pdo->beginTransaction();

try {
    $antes = auditarExpediente($pdo,1);

    echo "Vacios iniciales: ".$antes['total_vacios'].PHP_EOL;

    if ($antes['vacios'] !== []) {
        $stmt = $pdo->prepare(
            "UPDATE celda_matriz SET estado_cobertura='no_aplica', afirmacion_id=NULL
             WHERE expediente_id=1 AND id=?"
        );
        $stmt->execute([$antes['vacios'][0]['id']]);

        $despues = auditarExpediente($pdo, 1);
        echo "Vacíos después de excluir una celda: ".$despues['total_vacios'].PHP_EOL;
        if ($despues['total_vacios'] !== $antes['total_vacios'] - 1) {
            throw new RuntimeException('La celda excluida siguió contando como vacío.');
        }
    }

    $pdo->exec("UPDATE celda_matriz
        SET estado_cobertura='no_aplica', afirmacion_id=NULL
        WHERE expediente_id=1");

    $final = auditarExpediente($pdo,1);

    echo "Vacios finales: ".$final['total_vacios'].PHP_EOL;

    if ($final['total_vacios'] !== 0) {
        throw new RuntimeException('Se contaron vacíos fuera del alcance.');
    }
    echo mensajeSinVaciosDetectados($final['celdas'], $final['vacios']).PHP_EOL;

} finally {
    $pdo->rollBack();
    echo "Datos originales restaurados.".PHP_EOL;
}