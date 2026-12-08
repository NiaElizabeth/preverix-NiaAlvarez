# Bitacora tecnica · Dia 4 · Extractor Gemini

## Trabajo registrado

- Implementado cliente HTTP PHP nativo para `generateContent`, con autenticacion por cabecera, salida estructurada JSON y clasificación de errores de conexión, autenticación, cuota, servicio y petición.
- Implementado validador estricto de campos, tipos y enumeraciones. La verificación de citas y los estados de evidencia/vigencia se realizan después, en PHP, fuera del esquema de extracción.
- El extractor carga sus instrucciones desde `prompts/extractor_v1.md` y reintenta una sola vez cuando la respuesta no cumple el esquema.
- Añadidas pruebas unitarias ejecutables sin framework y un smoke test independiente del prompt académico.
- `prompts/extractor_v1.md` corresponde a la estudiante; no se creó ni modificó durante la implementación del verificador.
- No se accedió ni modificó la base de datos. No se generó extractor en otra tecnología, MCP ni funcionalidades ajenas al alcance.

## Configuración y conexión (registro previo)

- En el registro de una ejecución anterior, el smoke test terminó antes de hacer una solicitud porque faltaba `GEMINI_MODEL`. Ese resultado es histórico y no describe la configuración actual.
- Para esta continuación, el equipo informa que Gemini funciona con `gemini-3.1-flash-lite`. No se inspeccionó ni modificó la configuración funcional, ni se hizo una llamada de red.

## Prompts utilizados

- Prompt de implementación: solicitud del equipo para construir el servicio PHP nativo, el esquema exacto, su validación, reintento, manejo de errores y pruebas.
- Instrucción del extractor: se carga desde `prompts/extractor_v1.md`, presente y sin modificar en esta continuación.
- Texto mínimo del smoke test, independiente del prompt académico: sistema «Devuelve únicamente el objeto JSON solicitado.» y usuario «Devuelve `{"ok":true}`.». El smoke test quedó preparado, pero no se envió a la API.

## Pruebas

Las pruebas unitarias del esquema se ejecutan con:

```text
php tests/extractor_schema_test.php
```

- Resultado: 15 aprobadas, 0 fallidas.
- `php -l` pasó en los tres servicios, el smoke test y la prueba unitaria.
- `git diff --check` terminó sin errores.
- No se registran como ejecutadas pruebas de red ni llamadas a Gemini.

## Implementación del verificador determinista

El verificador opera solo con PHP nativo y `ExtractionSchema`; no importa ni invoca clientes de IA. La lógica pura recibe la extracción validada, el texto de la fuente y sus metadatos. `ExtractionPersistence` es un adaptador PDO separado que usa las tablas existentes de Día 3 y las estructuras de corrida, candidatas, descartes, instrucciones e idempotencia declaradas en la migración 004. No se ejecutó esa migración ni se accedió a MySQL.

| Regla | Archivo | Función exacta y resultado |
|---|---|---|
| VR-1 — Esquema y reintento único | `app/services/ExtractionSchema.php`; `app/services/GeminiExtractor.php` | `ExtractionSchema::validateJson()` valida la respuesta estructural completa; `GeminiExtractor::extract()` repite una sola vez si la respuesta no cumple el esquema. La comprobación de citas queda para VR-2. |
| VR-2 — Literalidad | `app/services/ExtractionVerifier.php` | `ExtractionVerifier::verify()` y `ExtractionVerifier::normalizeWhitespace()` descartan con `VR-2` si la cita no aparece tras normalizar espacios. |
| VR-3 — Inferencia | `app/services/ExtractionVerifier.php` | `ExtractionVerifier::verify()` asigna solo `sugerido_por_preverix` a inferencias o títulos cuyo valor no aparece literalmente. |
| VR-4 — Estado y vigencia | `app/services/ExtractionVerifier.php` | `ExtractionVerifier::verify()` mapea procedencia; `ExtractionVerifier::addMonthsClamped()` aplica el umbral estricto de 24 meses del diseño y marca vigencia pendiente si falta fecha o se supera. |
| VR-5 — Experiencia y vacantes | `app/services/ExtractionVerifier.php`; `app/services/ExtractionMaterializer.php` | `ExtractionVerifier::verify()` conserva el tipo experiencia; `ExtractionMaterializer::plan()` solo crea cargos desde títulos explícitos y no enlaza vacantes a personas. |
| VR-6 — Instrucciones incrustadas | `app/services/ExtractionVerifier.php` | `ExtractionVerifier::verify()` conserva solo fragmentos reportados que sí existen en la fuente y descarta afirmaciones contenidas en esos fragmentos verificados. |
| VR-7 — Idempotencia | `app/services/ExtractionVerifier.php`; `app/services/ExtractionPersistence.php` | `ExtractionVerifier::idempotencyFingerprint()` identifica duplicados dentro de una respuesta; `ExtractionPersistence::findExistingAssertion()` consulta `afirmacion_idempotencia` y la restricción/trigger de 004. `findCargo()`, `findPerson()` y `findLink()` reutilizan entidades existentes, con serialización por fuente. |
| VR-8 — Descartes | `app/services/ExtractionVerifier.php`; `app/services/ExtractionPersistence.php` | `ExtractionVerifier::rejection()` conserva fuente, JSON original, regla y motivo; `ExtractionPersistence::persistDiscarded()` registra los descartes en `extraccion_descarte`. |

Las salidas de `verify()` mantienen `aceptadas` y `descartadas` independientes. Para fuentes simuladas, los sujetos y códigos de cargo se generan con prefijo `DEMO-` de forma determinista; una fuente real con candidato `DEMO-` se descarta. La persistencia registra afirmaciones aceptadas, candidatas, descartes e instrucciones verificadas. La creación de entidades se mantiene aparte de la verificación, en el planificador puro.

### Asistencia de ChatGPT en el prompt académico

ChatGPT participó en la revisión del prompt académico existente y en la traducción de sus criterios a comprobaciones deterministas: cita literal, inferencia, experiencia, vacante, instrucciones incrustadas, herencia DEMO y separación de estados. `prompts/extractor_v1.md` fue leído para esa revisión, pero no se editó ni se reescribió; la autoría y decisión final del prompt permanecen con la estudiante.

### Pruebas y límites de verificación

- `php tests/extractor_schema_test.php`: **15 aprobadas, 0 fallidas**.
- `php tests/extraction_verifier_test.php`: **10 aprobadas, 0 fallidas**. Incluye las ocho reglas, el reintento único simulado con transporte local y casos de vacante, experiencia, inferencia, instrucciones incrustadas, duplicados e identidad DEMO.
- Las pruebas no se conectan a Gemini ni a MySQL. La persistencia PDO y sus triggers requieren la migración 004 aplicada en una copia de la base; queda pendiente la integración MySQL, que no se intentó por restricción.

## Pantalla de extracción

- Ruta: `app/extraer.php`.
- La pantalla lista fuentes registradas; al seleccionarlas muestra código, procedencia, naturaleza DEMO/real y fechas. En POST vuelve a consultar la fuente por ID para no confiar en el valor del formulario.
- El flujo es `GeminiExtractor::extract()` → `ExtractionVerifier::verify()` → `ExtractionPersistence::persist()`. La pantalla no duplica reglas del verificador.
- El guard de migración consulta `information_schema` y el registro `004_dia4`; si faltan columnas, tablas o triggers requeridos, no muestra el formulario ni intenta alterar el esquema.
- Los resultados separan afirmaciones aceptadas y descartadas, muestran instrucciones incrustadas y el texto procesado escapados, y resumen propuestas, altas, descartes y duplicados. Los duplicados son un subconjunto de los descartes; las nuevas altas cuentan filas de afirmación realmente insertadas.
- Se añadió la opción de navegación, estilos propios para resumen/resultados y estado de procesamiento en JavaScript. CSRF, nonce de un solo uso y bloqueo del botón protegen contra envíos inválidos o repetidos.
- Verificación de esta pantalla: `php -l app/extraer.php`, `php -l app/bootstrap.php`, `node --check app/assets/app.js`; las 25 pruebas unitarias (15 de esquema y 10 del verificador) aprobaron. `git diff --check` pasó; Git solo mostró avisos preexistentes de conversión LF→CRLF.
- No se ejecutó el formulario, no se consultó la base local y no se llamó a Gemini. Queda pendiente comprobar la detección de migración y el ciclo completo en una base de prueba tras aplicar 004 manualmente.

## Materialización de entidades y recuperación

- `app/services/ExtractionMaterializer.php`, `ExtractionMaterializer::plan()`: plan puro a partir de afirmaciones aceptadas y organizaciones existentes. Separa título original y traducción, aplica familia/nivel aunque lleguen antes del título, evita crear cargos desde experiencias y solo propone vínculos si persona, rol y una organización existente aparecen explícitamente en la cita. Un cargo identificado como vacante no recibe vínculo.
- `app/services/ExtractionPersistence.php`, `ExtractionPersistence::materializeClaims()`: persiste cargos, personas y vínculos; cada entidad lleva su fuente y reutiliza registros existentes. Los cargos reales se buscan dentro de la misma fuente; los simulados usan códigos `DEMO-` derivados del origen y título. Personas públicas usan `PUB-`, mientras que personas DEMO conservan prefijo DEMO y nombre ficticio.
- `ExtractionPersistence::loadAcceptedClaims()` vuelve a relacionar candidatos guardados con afirmaciones vigentes por corrida, sujeto calculado, atributo, valor y cita. `ExtractionPersistence::recoverAcceptedEntities()` expone una recuperación transaccional idempotente que solo materializa entidades y actualiza `extraccion_entidad.identificador`; no inserta ni borra afirmaciones.
- `app/directorio.php` muestra cargos y personas materializados y obtiene estado/vigencia desde el candidato ligado a la corrida, con alternativa para registros anteriores. `app/detalle.php` resuelve afirmaciones por entidad materializada y muestra los vínculos explícitos con su fuente y fechas.
- En `app/extraer.php` se añadió «Recuperar entidades aceptadas». Para recuperar entidades respaldadas por afirmaciones ya aceptadas: abrir esa pantalla, seleccionar la fuente registrada `DEMO-F-A` y pulsar el botón de recuperación. La acción no llama a Gemini ni vuelve a extraer texto. **No se ejecutó en esta sesión**, porque no se debe modificar la base local.
- Pruebas puras de materialización: `php tests/extraction_materializer_test.php`: **6 aprobadas, 0 fallidas**. Cubren títulos/traducciones, orden de atributos, experiencia, vacantes, vínculos explícitos, separación DEMO/real, inferencias y planes repetidos.
- Se volvieron a ejecutar `php tests/extractor_schema_test.php` (**15 aprobadas**) y `php tests/extraction_verifier_test.php` (**10 aprobadas**). Lint PHP pasó en los seis archivos modificados/nuevos y `node --check app/assets/app.js` pasó. No se conectó a MySQL, no se aplicó 004 y no hubo llamadas a Gemini.
- Riesgo pendiente: el esquema 004 no incluye claves únicas para cargos/personas/vínculos. La aplicación serializa operaciones de extracción por la fila de la fuente y realiza búsquedas bajo bloqueo; el comportamiento de PDO, triggers y concurrencia debe probarse en una copia autorizada con 004 aplicada. La recuperación de E1 está implementada, pero requiere ejecutar la acción de la pantalla en esa base para que las entidades aparezcan.

## Cierre de implementacion - 2026-12-07

Responsable: Nia Alvarez Calagua.

### Evolucion del extractor

- v1: contrato JSON y reglas iniciales.
- v2: separacion de titulos y vinculos explicitos.
- v3: citas literales con contexto suficiente del sujeto.
- v4: tratamiento correcto de vacantes, sedes y funciones.

Se conservaron las cuatro versiones del prompt.
Se utilizo asistencia de IA para revisar prompts, implementar
codigo y diagnosticar errores.

### Correcciones tecnicas

- Materializacion de cargos, personas y vinculos.
- Organizaciones contextuales DEMO separadas de Las Bambas.
- Correccion de incompatibilidades de collation.
- Recuperacion de entidades sin repetir llamadas a Gemini.
- Visualizacion de traducciones desde candidatos almacenados.
- Configuracion de MCP mediante transporte stdio.
- Usuario independiente con permisos SELECT por tabla.

### Contingencia de base de datos

Se detecto corrupcion en mysql.db.
Se creo un respaldo de PREVERIX antes de reparar.
El permiso global por base fallo nuevamente.
Se utilizaron permisos SELECT individuales por tabla.
Se verifico la conexion MCP y el rechazo de INSERT.

### Trazabilidad

Las ejecuciones anteriores conservaron su identificador original.
Se detecto que el campo extractor_version registraba
extraction-materializer-v1 en lugar de la version del prompt.
Se corrigio el registro de nuevas ejecuciones para extractor_v4.
Al cambiar de prompt posteriormente debera actualizarse este valor.

### Resultados

E1, E2, E3, E4 y E5 ejecutadas.
Evidencias y resultados detallados en docs/pruebas-dia4.md.

## Trazabilidad de las reglas deterministas

| Regla | Archivo | Funcion |
|---|---|---|
| VR-1 | app/services/ExtractionSchema.php | validateJson |
| VR-1 | app/services/GeminiExtractor.php | extract |
| VR-2 | app/services/ExtractionVerifier.php | verify, normalizeWhitespace |
| VR-3 | app/services/ExtractionVerifier.php | verify |
| VR-4 | app/services/ExtractionVerifier.php | verify, validateSource, addMonthsClamped |
| VR-5 | app/services/ExtractionVerifier.php | verify |
| VR-5 | app/services/ExtractionMaterializer.php | plan |
| VR-6 | app/services/ExtractionVerifier.php | verify |
| VR-7 | app/services/ExtractionPersistence.php | persist, idempotencyFingerprint, findExistingAssertion |
| VR-8 | app/services/ExtractionPersistence.php | persistDiscarded |

## Validacion automatizada final

- extractor_schema_test.php: 15 aprobadas.
- extraction_verifier_test.php: 10 aprobadas.
- extraction_materializer_test.php: 6 aprobadas.
- Total: 31 aprobadas y 0 fallidas.

Validacion realizada el 7 de diciembre de 2026.

## Correccion final de E3

- Se corrigio ExtractionMaterializer.php para asociar sede y funciones al cargo mediante sujeto original y fuente.
- Se recuperaron las cinco afirmaciones del cargo sin repetir Gemini.
- Se verificaron visualmente las afirmaciones 51 a 55.
- Se agrego una prueba de regresion.
- Resultado final: 32 pruebas aprobadas, 0 fallidas.
- Se normalizaron las cabeceras de los prompts versionados.
