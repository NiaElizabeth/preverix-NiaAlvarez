-- Fuentes de prueba Dia 4. No inserta afirmaciones esperadas del extractor.
-- Ejecutar solo despues de 004_dia4_motor_ia.sql y sobre preverix_dia3.

USE preverix_dia3;
SET @fecha_consulta_dia4 = CURRENT_DATE();
SET @preverix_dia4_seed_ok = 0;

DROP PROCEDURE IF EXISTS preverix_dia3.preverix_dia4_seed_assert;
DELIMITER $$
CREATE PROCEDURE preverix_dia3.preverix_dia4_seed_assert()
BEGIN
  IF DATABASE() <> 'preverix_dia3' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Seed Dia 4 abortado: seleccione explicitamente preverix_dia3';
  END IF;
  IF EXISTS (
    SELECT 1 FROM preverix_dia3.fuente
    WHERE
      (codigo_demo = 'DEMO-F-A' AND NOT (
        tipo_fuente = 'demo' AND es_simulada = TRUE
        AND procedencia = 'oficial_del_cliente'
        AND fecha_dato = '2026-08-12' AND enlace IS NULL
      ))
      OR (codigo_demo = 'DEMO-F-B' AND NOT (
        tipo_fuente = 'demo' AND es_simulada = TRUE
        AND procedencia = 'declaracion_del_profesional'
        AND fecha_dato IS NULL AND enlace IS NULL
      ))
      OR (codigo_demo = 'DEMO-F-C' AND NOT (
        tipo_fuente = 'demo' AND es_simulada = TRUE
        AND procedencia = 'tercero'
        AND fecha_dato = '2026-11-03' AND enlace IS NULL
      ))
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Seed Dia 4 abortado: un codigo DEMO-F existente tiene datos incompatibles';
  END IF;
  SET @preverix_dia4_seed_ok = 1;
END$$
DELIMITER ;
CALL preverix_dia3.preverix_dia4_seed_assert();
DROP PROCEDURE preverix_dia3.preverix_dia4_seed_assert;

INSERT INTO preverix_dia3.fuente
  (tipo_fuente, codigo_demo, enlace, fecha_consulta, fecha_dato, es_simulada, procedencia)
SELECT 'demo', 'DEMO-F-A', NULL, @fecha_consulta_dia4, '2026-08-12',
       TRUE, 'oficial_del_cliente'
WHERE @preverix_dia4_seed_ok = 1 AND NOT EXISTS (
  SELECT 1 FROM preverix_dia3.fuente WHERE codigo_demo = 'DEMO-F-A'
);

INSERT INTO preverix_dia3.fuente
  (tipo_fuente, codigo_demo, enlace, fecha_consulta, fecha_dato, es_simulada, procedencia)
SELECT 'demo', 'DEMO-F-B', NULL, @fecha_consulta_dia4, NULL,
       TRUE, 'declaracion_del_profesional'
WHERE @preverix_dia4_seed_ok = 1 AND NOT EXISTS (
  SELECT 1 FROM preverix_dia3.fuente WHERE codigo_demo = 'DEMO-F-B'
);

INSERT INTO preverix_dia3.fuente
  (tipo_fuente, codigo_demo, enlace, fecha_consulta, fecha_dato, es_simulada, procedencia)
SELECT 'demo', 'DEMO-F-C', NULL, @fecha_consulta_dia4, '2026-11-03',
       TRUE, 'tercero'
WHERE @preverix_dia4_seed_ok = 1 AND NOT EXISTS (
  SELECT 1 FROM preverix_dia3.fuente WHERE codigo_demo = 'DEMO-F-C'
);

SELECT codigo_demo, es_simulada, procedencia, fecha_dato, fecha_consulta
FROM preverix_dia3.fuente
WHERE codigo_demo IN ('DEMO-F-A','DEMO-F-B','DEMO-F-C')
ORDER BY codigo_demo;
