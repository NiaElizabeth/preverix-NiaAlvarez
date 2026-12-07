# Bitacora de implementacion · Dia 3

## A. Prompts y herramientas

**Prompt rector recibido para esta continuacion (Copilot SDK en VS Code):**

> Continua el desarrollo de PREVERIX para el Dia 3. La organizacion objetivo original es Minera Las Bambas, no ANIN. Revisa los documentos originales de `.kiro/specs/preverix-pmv/`, comprueba que `database/schema.sql` y `database/seed.sql` respeten el escenario, no inventes cargos, personas, fuentes ni relaciones laborales de Minera Las Bambas, conserva los datos DEMO con prefijo `DEMO-` y genera las cuatro pantallas PHP solicitadas por la rubrica del Dia 3. No modifiques ni importes datos en XAMPP y no afirmes haber probado la conexion con MariaDB.

Herramientas usadas: lectura de documentos del repositorio y de la rubrica original; consulta web de paginas publicadas en `mmg.com`; edicion del seed y de la aplicacion PHP. En la revisión del código fuera de XAMPP no hubo conexión local. El equipo posteriormente ejecutó la importación en XAMPP y obtuvo conteos de la semilla; las pruebas V1–V5 en video aún deben documentarse.

## B. Tres fragmentos explicados

1. **Fuente obligatoria (INV-1):** `afirmacion.fuente_id` es `NOT NULL` y FK a `fuente.id`; P4 también valida que el identificador elegido exista. Un INSERT sin fuente debe fallar en MySQL incluso si se evita la interfaz.
2. **Título original separado de traducción (INV-2):** la tabla `cargo` mantiene `titulo_original`, `idioma` y `titulo_traduccion` nullable. P3 conserva el texto original en inglés y presenta por separado la traducción española, sin inventar equivalencias.
3. **Versiones (INV-6):** `trg_preverix_afirmacion_after_update` archiva la versión vigente de `afirmacion_version` e inserta un snapshot nuevo. Es verificable con la consulta de `docs/pruebas-dia3.md`, pero **existe diferencia con la instrucción literal de insertar una versión sin UPDATE**: la proyección `afirmacion` sí se actualiza. Dejarlo visible en el informe evita prometer un cumplimiento no demostrado.

## C. Estado de tareas al cierre de la revisión

- **Hecho:** esquema, fuentes reales y DEMO, semilla, cuatro pantallas, diseño visual legible, validaciones PHP y CSS, README actualizado, guion de video y consultas SQL.
- **Verificado por el equipo en XAMPP:** conteos reportados: 6 fuentes, 10 cargos, 8 personas, 8 vínculos, 25 afirmaciones, 9 celdas, 1 expediente, 6 acciones; sintaxis PHP y aparición del directorio y formularios. Evidencia del historial: DEMO-PERSONA-001 y DEMO-ESCENARIO-001 con v1 histórica y v2 vigente.
- **Pendiente:** comprobar en vivo V1–V5 en video, confirmar el comportamiento V4 tras una corrección manual desde P4, resolver estrictamente INV-6 si el docente interpreta que el UPDATE de la proyección está prohibido, publicar el último commit y Padlet.
- **Fuera de Día 3:** integración Gemini, MCP, n8n y envío de mensajes.

## D. Enmiendas al diseño (antes / después / motivo)

| Antes | Después | Motivo |
|---|---|---|
| `fuente.fecha_dato` obligatoria en diseño previo. | Nullable en `schema.sql`. | La rúbrica Día 3 INV-4 permite fecha no publicada; consulta sigue obligatoria. |
| Modelo antiguo no daba cabida suficiente a demo en cargos. | Cargo simulado etiquetado y con fuente simulada. | Alcanzar semilla sin atribuir ficticios a empresa real, INV-8. |
| Estados de evidencia incompletos. | Siete de evidencia y tres vigencias. | INV-5 y V5. |
| Una fuente por afirmación. | Tabla auxiliar `afirmacion_fuente` para respaldo/corroboración; sujeto demo diferenciado. | Reglas de independencia; dos páginas MMG del mismo origen no bastan. |
| Listas excluían cargos sin sede y personas con vínculos sin cargo. | Directorio con LEFT JOIN y filtros explícitos «sin titular»/«sin cargo». | V3 y visibilidad de registros DEMO. |
| Textos sin formato y sujetos por código. | Etiquetas en español manteniendo códigos, título original y traducción separados. | Claridad para usuario y V2. |

**Observación pendiente:** la corrección de P4 se apoya en `UPDATE` de la proyección con triggers que crean filas nuevas. Aunque los snapshots históricos no se sobrescriben, la instrucción del docente literalmente pide insertar una versión nueva. No se declara aquí equivalencia perfecta. El paquete evita modificar una instalación ya probada sin pruebas SQL adicionales.

## E. Tres fuentes oficiales del cliente (consultadas 2026-12-06)

| Enlace | Fecha del dato | Dato tomado |
|---|---|---|
| https://www.mmg.com/operations/las-bambas/ | No publicada (NULL) | Página pública corporativa de la operación Las Bambas, no personas reales. |
| https://www.mmg.com/investors/reports-and-presentations/las-bambas-sustainability-report-2024/ | 2025-10-24, según referencia registrada | Título de informe de sostenibilidad 2024. |
| https://www.mmg.com/investors/reports-and-presentations/las-bambas-outlook-investors-trip-on-may-2025/ | 2025-05-13, según referencia registrada | Título de presentación para inversionistas de mayo 2025. |

**Independencia:** los tres enlaces son de `mmg.com`, **no** se presentan como tres orígenes independientes. Las simulaciones DEMO no son hechos de Minera Las Bambas.
