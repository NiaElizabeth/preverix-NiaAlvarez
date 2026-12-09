<?php
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/services/AuditorService.php';

$pdo->beginTransaction();

try {
    $antes = auditarExpediente($pdo,1);

    echo "Vacios iniciales: ".$antes['total_vacios'].PHP_EOL;

    $pdo->exec("UPDATE celda_matriz
        SET estado_cobertura='no_aplica'
        WHERE expediente_id=1
        ORDER BY id LIMIT 1");

    $despues = auditarExpediente($pdo,1);

    echo "Estado: ".$despues['celdas'][0]['resultado'].PHP_EOL;
    echo "Vacios despues: ".$despues['total_vacios'].PHP_EOL;

    $pdo->exec("UPDATE celda_matriz
        SET estado_cobertura='no_aplica'
        WHERE expediente_id=1");

    $final = auditarExpediente($pdo,1);

    echo "Vacios finales: ".$final['total_vacios'].PHP_EOL;

    if ($final['total_vacios'] === 0) {
        echo "Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos".PHP_EOL;
    }

} finally {
    $pdo->rollBack();
    echo "Datos originales restaurados.".PHP_EOL;
}