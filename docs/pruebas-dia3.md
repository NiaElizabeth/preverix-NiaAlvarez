# Pruebas de aceptación — pendientes de ejecución local
- V1: abrir Afirmaciones, dejar fuente vacía y guardar. En phpMyAdmin ejecutar `INSERT INTO afirmacion (fuente_id,sujeto,atributo,valor,texto_literal) VALUES (NULL,'DEMO-PRUEBA','prueba','prueba','prueba');` en preverix_dia3: debe fallar.
- V2: Directorio, abrir Procurement Coordination Role; comprobar título y traducción separados.
- V3: Directorio, mostrar cargo sin titular y DEMO-PERSONA-007/008 sin cargo conocido.
- V4: abrir detalle de un cargo DEMO con versión 1, pulsar Corregir, cambiar valor y guardar. Comprobar v2 vigente y v1 histórica en el historial.
- V5: mostrar cargos DEMO-001 y DEMO-004 (confirmado/sugerido); comprobar etiquetas y colores. No presentar los datos como reales.
- P1: crear expediente con los cuatro campos obligatorios; comprobar nueve celdas.
- Ejecutar verificar.sql antes de crear nuevos registros. Esperado: 6 fuentes, 10 cargos, 8 personas, 8 vínculos, 25 afirmaciones, 9 celdas, 1 expediente, 6 acciones; siete estados y tres vigencias.
