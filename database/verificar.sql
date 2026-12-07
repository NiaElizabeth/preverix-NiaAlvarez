USE preverix_dia3;
SELECT 'fuentes' entidad, COUNT(*) total FROM fuente UNION ALL SELECT 'cargos',COUNT(*) FROM cargo UNION ALL SELECT 'personas',COUNT(*) FROM persona UNION ALL SELECT 'vinculos',COUNT(*) FROM vinculo UNION ALL SELECT 'afirmaciones',COUNT(*) FROM afirmacion UNION ALL SELECT 'celdas',COUNT(*) FROM celda_matriz UNION ALL SELECT 'expedientes',COUNT(*) FROM expediente UNION ALL SELECT 'acciones',COUNT(*) FROM accion;
SELECT estado_evidencia, COUNT(*) FROM afirmacion GROUP BY estado_evidencia;
SELECT vigencia, COUNT(*) FROM afirmacion GROUP BY vigencia;
SELECT sujeto, atributo, version_actual FROM afirmacion WHERE version_actual>1;
SELECT a.id,a.sujeto,f.tipo_fuente FROM afirmacion a JOIN fuente f ON f.id=a.fuente_id WHERE (a.sujeto LIKE 'DEMO-%') <> (f.tipo_fuente='demo');
