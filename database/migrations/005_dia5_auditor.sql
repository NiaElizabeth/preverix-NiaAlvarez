ALTER TABLE celda_matriz MODIFY estado_cobertura ENUM('pendiente','evidencia_registrada','vacio_declarado','no_aplica') NOT NULL DEFAULT 'pendiente';
ALTER TABLE celda_matriz
DROP CONSTRAINT chk_celda_matriz_cobertura,
ADD CONSTRAINT chk_celda_matriz_cobertura CHECK (
    (estado_cobertura='pendiente'
     AND afirmacion_id IS NULL
     AND busqueda_planificada_completada=0)
    OR
    (estado_cobertura='evidencia_registrada'
     AND afirmacion_id IS NOT NULL)
    OR
    (estado_cobertura='vacio_declarado'
     AND afirmacion_id IS NULL
     AND busqueda_planificada_completada=1)
    OR
    (estado_cobertura='no_aplica'
     AND afirmacion_id IS NULL)
);