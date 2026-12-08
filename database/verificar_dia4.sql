-- Comprobaciones de solo lectura despues de aplicar 004 y seed_dia4.
USE preverix_dia3;

SELECT DATABASE() AS base_seleccionada,
       DATABASE() = 'preverix_dia3' AS base_objetivo_correcta;

SHOW COLUMNS FROM preverix_dia3.fuente
  WHERE Field IN ('fecha_dato','fecha_consulta','es_simulada','procedencia');
SHOW COLUMNS FROM preverix_dia3.afirmacion
  WHERE Field IN ('es_simulada','tipo_afirmacion','extraccion_corrida_id');
SHOW COLUMNS FROM preverix_dia3.afirmacion_version
  WHERE Field IN ('estado_version','es_simulada','tipo_afirmacion','extraccion_corrida_id');

SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'preverix_dia3'
  AND TABLE_NAME IN (
    'extraccion_corrida',
    'extraccion_entidad',
    'extraccion_descarte',
    'instruccion_incrustada',
    'afirmacion_idempotencia',
    'preverix_migration_audit'
  )
ORDER BY TABLE_NAME;

SELECT COUNT(*) AS fuentes_sin_fecha_consulta
FROM preverix_dia3.fuente
WHERE fecha_consulta IS NULL;

SELECT estado_version, COUNT(*) AS total
FROM preverix_dia3.afirmacion_version
GROUP BY estado_version
ORDER BY estado_version;

SELECT afirmacion_id, COUNT(*) AS versiones_vigentes
FROM preverix_dia3.afirmacion_version
WHERE estado_version = 'vigente'
GROUP BY afirmacion_id
HAVING COUNT(*) <> 1;

SELECT afirmacion_id, numero_version
FROM preverix_dia3.afirmacion_version
WHERE estado_version = 'preparando';

SELECT fuente_id,
       LOWER(TRIM(sujeto)) AS sujeto_normalizado,
       LOWER(TRIM(atributo)) AS atributo_normalizado,
       LOWER(TRIM(valor)) AS valor_normalizado,
       COUNT(*) AS afirmaciones_vigentes
FROM preverix_dia3.afirmacion_version
WHERE estado_version = 'vigente'
GROUP BY fuente_id, LOWER(TRIM(sujeto)), LOWER(TRIM(atributo)), LOWER(TRIM(valor))
HAVING COUNT(*) > 1;

SELECT clave_sha256, COUNT(*) AS claves_repetidas
FROM preverix_dia3.afirmacion_idempotencia
GROUP BY clave_sha256
HAVING COUNT(*) > 1;

SELECT a.id, v.numero_version, v.sujeto, v.fuente_id
FROM preverix_dia3.afirmacion AS a
JOIN preverix_dia3.afirmacion_version AS v
  ON v.afirmacion_id = a.id AND v.estado_version = 'vigente'
JOIN preverix_dia3.fuente AS f ON f.id = v.fuente_id
WHERE v.es_simulada <> f.es_simulada
   OR (f.es_simulada = TRUE AND LEFT(v.sujeto, 5) <> 'DEMO-')
   OR (f.es_simulada = FALSE AND LEFT(v.sujeto, 5) = 'DEMO-');

SELECT codigo_demo, es_simulada, procedencia, fecha_dato, fecha_consulta
FROM preverix_dia3.fuente
WHERE codigo_demo IN ('DEMO-F-A','DEMO-F-B','DEMO-F-C')
ORDER BY codigo_demo;

SELECT e.entity_name, e.rows_before,
       CASE e.entity_name
         WHEN 'fuente' THEN (SELECT COUNT(*) FROM preverix_dia3.fuente)
         WHEN 'cargo' THEN (SELECT COUNT(*) FROM preverix_dia3.cargo)
         WHEN 'persona' THEN (SELECT COUNT(*) FROM preverix_dia3.persona)
         WHEN 'vinculo' THEN (SELECT COUNT(*) FROM preverix_dia3.vinculo)
         WHEN 'afirmacion' THEN (SELECT COUNT(*) FROM preverix_dia3.afirmacion)
         WHEN 'afirmacion_version' THEN (SELECT COUNT(*) FROM preverix_dia3.afirmacion_version)
       END AS rows_after,
       CASE
         WHEN e.entity_name = 'afirmacion_version' THEN
           (SELECT COUNT(*) FROM preverix_dia3.afirmacion_version) >= e.rows_before
         ELSE
           CASE e.entity_name
             WHEN 'fuente' THEN (SELECT COUNT(*) FROM preverix_dia3.fuente)
             WHEN 'cargo' THEN (SELECT COUNT(*) FROM preverix_dia3.cargo)
             WHEN 'persona' THEN (SELECT COUNT(*) FROM preverix_dia3.persona)
             WHEN 'vinculo' THEN (SELECT COUNT(*) FROM preverix_dia3.vinculo)
             WHEN 'afirmacion' THEN (SELECT COUNT(*) FROM preverix_dia3.afirmacion)
           END >= e.rows_before
       END AS registros_preservados
FROM preverix_dia3.preverix_migration_audit AS e
WHERE e.migration_tag = '004_dia4'
ORDER BY e.entity_name;

SELECT COUNT(*) AS afirmaciones_actuales
FROM preverix_dia3.vista_afirmacion_actual;
