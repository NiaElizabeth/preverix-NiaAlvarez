# Protocolo V1–V5 · Día 3

Registrar **aprobada** únicamente tras observar el resultado con la aplicación y base local. Para las pruebas destructivas, usar exclusivamente `preverix_dia3`, no `preverix`.

| Prueba | Procedimiento reproducible | Resultado esperado | Estado |
|---|---|---|---|
| V1 | P4: intentar enviar sin fuente. Luego en phpMyAdmin ejecutar el INSERT inferior. | El formulario bloquea y MySQL rechaza; directorio sin cambios. | Pendiente de video |
| V2 | P2 → `Procurement Coordination Role` → P3. | Original inglés y traducción en campos separados; fuente y fechas. | Pendiente de video |
| V3 | P2: «Solo cargos sin titular» y «Solo personas sin cargo». | Al menos un cargo y dos personas DEMO sin cargo visible. | Pendiente de video |
| V4 | P3 → corregir afirmación DEMO que esté en versión 1 → modificar valor en P4 → guardar. | Versión 2 vigente y 1 histórica. | Pendiente de video |
| V5 | P2: comparar cargo con Confirmado por el cliente y cargo Sugerido por PREVERIX. | Etiquetas diferentes y marca Simulado. | Pendiente de video |

## V1 — prueba directa de la base (error esperado)

```sql
USE preverix_dia3;
INSERT INTO afirmacion
(fuente_id, sujeto, atributo, valor, texto_literal)
VALUES (NULL, 'DEMO-PRUEBA-V1', 'prueba', 'prueba', 'prueba');
```

El error de `NOT NULL` significa que la prueba **pasó**. No ejecutes `DROP` ni cambies el esquema.

## V4 — consulta para mostrar el historial

```sql
USE preverix_dia3;
SELECT a.id, a.sujeto, a.atributo, av.numero_version,
       av.valor, av.estado_version
FROM afirmacion AS a
JOIN afirmacion_version AS av ON av.afirmacion_id = a.id
WHERE a.sujeto LIKE 'DEMO-%'
ORDER BY a.id, av.numero_version;
```

Ver dos versiones demuestra la persistencia, pero para **V4 en video** debes hacer una corrección desde P4 delante de la cámara. Las dos versiones ya sembradas no sustituyen la interacción.

## INV-4, INV-5, INV-8 — consultas de inspección

```sql
USE preverix_dia3;
SHOW COLUMNS FROM fuente LIKE 'fecha_dato';
SHOW COLUMNS FROM fuente LIKE 'fecha_consulta';
SHOW COLUMNS FROM afirmacion LIKE 'estado_evidencia';
SHOW COLUMNS FROM afirmacion LIKE 'vigencia';
SELECT COUNT(*) AS sujetos_demo_con_fuente_oficial
FROM afirmacion a JOIN fuente f ON f.id=a.fuente_id
WHERE a.sujeto LIKE 'DEMO-%' AND f.tipo_fuente <> 'demo';
```

El último conteo debe ser **0**. Los estados se verifican en base, no solo mediante formularios.

## Advertencia académica sobre INV-6

La versión base vigente actualiza la **proyección** `afirmacion`, y los triggers archivan/inserten automáticamente filas en `afirmacion_version`; no modifica el contenido de una versión histórica. La rúbrica prohíbe expresamente **corregir con UPDATE** y pide insertar una nueva versión: esta diferencia requiere verificación/corrección adicional antes de afirmar que INV-6 está plenamente logrado.
