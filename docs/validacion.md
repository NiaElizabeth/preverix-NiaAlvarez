# Bitácora de Validación y Trazabilidad — PREVERIX PMV (Día 2)

- **Proyecto:** PREVERIX (motor de inteligencia comercial B2B — proveedor FRP/PRFV hacia Minera Las Bambas, rutas R00 a R01)
- **Responsable:** Nia Elizabeth Alvarez Calagua
- **Fecha:** 2026-12-06 (auditoría de cierre del Día 2)
- **Stack declarado (tech.md):** PHP/MySQL sobre XAMPP (HTML, CSS y JS sin frameworks), API de Gemini (salida JSON estructurada), servidor MCP en Python de solo lectura, orquestación en n8n.

---

## 1. Trazabilidad de requisitos (D0: R-01 a R-08; ampliaciones: R-09 a R-16)

| ID | Contenido | Ubicación (requirements / design / tasks) | Estado |
|---|---|---|---|
| R-01 | Rechazo de afirmaciones sin URL de fuente y registro del motivo | Req 1; `afirmacion.fuente_id` NOT NULL, Contrato A; tareas 1.3, 5.2 | Especificado |
| R-02 | Título literal del cargo; separación de persona; no inferir autoridad | Req 2; `cargo.titulo_original/idioma/titulo_traduccion`; tareas 2.1, 9.2 | Especificado |
| R-03 | Instrucciones del texto fuente tratadas como datos no confiables | Req 3; prompt delimitado + INV-7; tareas 5.1, 7.3 | Especificado |
| R-04 | Inferencias distinguidas de hechos (`sugerido_por_preverix`) | Req 4; ENUM de estados; tareas 7.3, 9.1 | Especificado |
| R-05 | Corroboración solo con fuentes de orígenes independientes | Req 5; estado `corroborado`; Property 11 (tarea 10.11) | Especificado |
| R-06 | `fecha_dato` y `fecha_consulta` obligatorias y separadas | Req 6; `fuente.fecha_dato/fecha_consulta` NOT NULL; tareas 1.1, 7.2 | Especificado |
| R-07 | Prefijo DEMO- para personas no publicadas; sin contacto personal | Req 7; `persona` con tipos DEMO-/PUB-; tareas 2.2, 5.3 | Especificado |
| R-08 | Auditoría de las nueve celdas, pendientes, evidencia y vacíos declarados tras búsqueda | Req 8; `celda_matriz` (`estado_cobertura`, `es_critica`, `busqueda_planificada_completada`); Contrato B; tareas 4.1, 6.3 | Especificado |
| R-09 | Ficha e historial de ruta (ampliación) | Req 9; `expediente`/`_version`/`_decision`; tareas 3.1–3.3 | Especificado |
| R-10 | Organizaciones, sedes y afirmaciones versionadas (ampliación) | Req 10; `organizacion`/`sede`/`afirmacion_version`; tareas 1.2, 3.4 | Especificado |
| R-11 | Directorio tabular por nivel funcional (ampliación) | Req 11; vista tabular; tareas 9.1–9.2 | Especificado |
| R-12 | Extracción Gemini en JSON validado (ampliación) | Req 12; Contrato A + JSON Schema; tareas 5.1–5.4 | Especificado |
| R-13 | MCP de solo lectura y control de integridad (ampliación) | Req 13; 5 herramientas SELECT; tareas 6.1–6.3, 7.1–7.2 | Especificado |
| R-14 | Plan de acción y exportación manual (ampliación) | Req 14; `accion`/`accion_afirmacion`; Contrato C; tareas 8.1–8.3 | Especificado |
| R-15 | Cobertura de la matriz en la ficha (ampliación, añadida en auditoría) | Req 15; `expediente_cobertura`; tarea 3.5 | Especificado |
| R-16 | Entrada del agente vía MCP y no simulación de RFQ (ampliación, añadida en auditoría) | Req 16; Contrato C (R-16.1–R-16.3); tarea 8.4 | Especificado |

Cobertura por componente (mínimo 2): ficha de expediente (R-09, R-15); base de evidencias (R-01, R-05, R-06, R-10); directorio y mapa (R-02, R-07, R-11); extractor (R-03, R-04, R-12); auditor (R-08, R-13); agente estratega (R-14, R-16).

## 2. Verificación de invariantes (INV-1 a INV-8)

| Invariante | Regla | Requisito | Mecanismo en design.md |
|---|---|---|---|
| INV-1 | Afirmación sin fuente no se guarda | R-01.1–R-01.3, R-16.4 | `afirmacion.fuente_id` NOT NULL; prevalidación del guardado en Contrato A; `accion_afirmacion` |
| INV-2 | Título literal; idioma y traducción separados | R-02.1 | `cargo.titulo_original`, `cargo.idioma`, `cargo.titulo_traduccion` |
| INV-3 | Cargo, persona y vínculo distintos | R-02.2, R-11.1–R-11.2 | `vinculo` con cargo opcional y fechas opcionales; cargo sin persona; persona sin campo cargo |
| INV-4 | `fecha_dato` y `fecha_consulta` obligatorias y distintas | R-06.1–R-06.3 | `fuente.fecha_dato DATE NOT NULL`, `fuente.fecha_consulta DATE NOT NULL` |
| INV-5 | 7 estados de evidencia, 3 vigencias; sugerencias distintas | R-04.1–R-04.3, R-13.3, R-16.4 | ENUM en `afirmacion`/`afirmacion_version`; render distinto de `sugerido_por_preverix` |
| INV-6 | Corrección crea versión; anterior a histórico | R-09.1–R-09.3, R-10.2 | Versiones completas con triggers de creación, archivo condicionado a corrección y protección contra alterar o borrar snapshots |
| INV-7 | Texto fuente es dato; sus instrucciones no se obedecen | R-03.1–R-03.3, R-14.5 | Prompt de sistema separado; esquema validador no ejecuta contenido |
| INV-8 | Personas simuladas con DEMO-; sin correo ni teléfono | R-07.1–R-07.3 | `persona` sin columnas de contacto; CHECKs condicionales `chk_demo`/`chk_publica` (DEMO-/PUB-) |

## 3. Correcciones y observaciones de la sesión de auditoría (Día 2)

1. **Componentes con menos de dos requisitos:** tras la renumeración según el D0 real, ficha de expediente (solo R-09) y agente estratega (solo R-14) incumplían el mínimo de dos por componente. Añadidas las ampliaciones R-15 (cobertura de la matriz en la ficha) y R-16 (entrada del agente vía MCP, pertinencia/confianza separadas, sin simulación de RFQ), con tareas 3.5 y 8.4.
2. **Discrepancia ADR-002 / design.md / tasks.md (herramientas del MCP):** el ADR listaba cuatro herramientas con nombre antiguo (`matriz_vacios`) y dejaba la lista "por resolver"; el design define cinco (`consultar_celdas_matriz` y `consultar_directorio` incluidas). ADR-002 actualizado con las cinco herramientas y referencias R-13.1/R-13.2; tarea 6.1 desbloqueada.
3. **INV-4 reforzado:** el steering exige hoy `fecha_dato` Y `fecha_consulta` obligatorias; verificado en DDL (`fuente` ambas NOT NULL), Contrato A y tarea 1.1. (El diseño original permitía `fecha_dato` opcional; la versión vigente ya no.)
4. **Renombrado de entidades (5.2):** `vinculo_laboral`→`vinculo` (cargo y fechas opcionales), `matriz_celda`→`celda_matriz` (con `es_critica` y `busqueda_planificada_completada`), `plan_accion_item`→`accion` con estados `pendiente/en_gestion/completado/bloqueado/no_requerido` y `accion_afirmacion` con `tipo_respaldo`. ER y DDL verificados consistentes.
5. **Trazabilidad de los requisitos del D0:** la tabla de requirements.md mapea R1–R8 del D0 con los códigos conservados; los ocho originales no fueron redefinidos.
6. **«Vigencia pendiente» (R-13.5, umbral de 24 meses) — RATIFICADA por el equipo:** etiqueta de presentación derivada, evaluada en cada consulta, mostrada si y solo si `CURRENT_DATE - fecha_dato > 24 meses`, junto al valor de vigencia almacenado, que permanece inalterado. No es un cuarto estado, no se almacena y no modifica el ENUM de tres vigencias (INV-5). La condición subsume la brecha de captura (`fecha_consulta - fecha_dato`) y cubre el envejecimiento posterior: un dato capturado fresco (fecha_dato 2025-01-15) recibe la etiqueta en consultas posteriores a 2027-01-15; uno ya añejo en captura (fecha_dato 2024-05-01, fecha_consulta 2026-12-01) desde la primera consulta. `historica` es ortogonal (ciclo de vida, INV-6). Fila con `fecha_dato` NULL (carga directa): error de integridad sin etiqueta (INV-4). Sincronizada en R-13.5, design.md (sección ENUM y manejo de errores) y tarea 7.2 con sus dos casos de verificación.
9. **Cierre de observaciones documentales (pre-Día 3):** (a) corregida la entidad EXPEDIENTE_VERSION del ER, que mostraba un atributo genérico `contenido`; ahora refleja `numero_version`, `objetivo` y `ruta` como el DDL; (b) «Vigencia pendiente» resuelta como etiqueta derivada (ver 6); (c) se mantiene documentado que docs/D0.pdf es un escaneo de 5 páginas sin texto extraíble y que las tres decisiones de la sección B requieren validación humana contra el documento original; (d) verificado que ninguna tarea está marcada como ejecutada.
7. **D0 ilegible:** docs/D0.pdf es un escaneo de 5 páginas sin texto extraíble; los requisitos R-01 a R-08 se basan en el texto entregado por el estudiante. Recomendación: versión del D0 con texto seleccionable.
8. **Pendiente para el Día 3:** inventario explícito de pantallas en design.md (hoy disperso: ficha, directorio tabular, mapa, informe del auditor, reporte PDF/vista web); confirmar las tres decisiones de la sección B del D0 contra el documento original.

## 4. Prompts literales principales utilizados

### Prompt para requirements.md
> Crea la especificación "preverix-pmv" siguiendo los archivos de steering. El producto es PREVERIX, un motor de inteligencia comercial B2B para un proveedor de productos FRP/PRFV (rejillas, plataformas y tuberías) orientado a Minera Las Bambas, avanzando de R00 a R01 según D0.pdf. Alcance: únicamente estos seis componentes: ficha de expediente, base de evidencias, directorio y mapa, extractor con IA, auditor y agente estratega. [...] Requisitos de partida, que deben conservarse con su identificador: R-01 a R-08. [...] Amplía hasta tener al menos doce requisitos (mínimo dos por cada uno de los seis componentes), con historia de usuario y criterios de aceptación en notación EARS en español. Los ocho invariantes de reglas-preverix.md son obligatorios. Redacta en español. No propongas tecnologías distintas de las de tech.md.

### Prompt para design.md
> Genera design.md para la especificación "preverix-pmv" a partir de requirements.md y los archivos de steering (product.md, tech.md, structure.md, reglas-preverix.md). Incluye arquitectura del sistema (PHP/MySQL sobre XAMPP, API de Gemini con JSON estructurado, servidor MCP en Python de solo lectura y flujo n8n) con diagramas en Mermaid. Define el modelo de datos en MySQL usando snake_case [...] Explica el flujo del extractor con Gemini, el servidor MCP en Python de solo lectura y el flujo en n8n del agente estratega. No propongas tecnologías distintas de las de tech.md. Redacta en español.

### Prompt para tasks.md
> Genera tasks.md para la especificación "preverix-pmv" a partir de requirements.md y design.md. Organiza un plan de ejecución incremental y verificable para el PMV sobre el stack declarado, cubriendo los seis componentes, los ocho invariantes INV-1 a INV-8, las propiedades de corrección y las pruebas. Cada tarea debe indicar qué requisito o invariante cubre y cómo verificar que está terminada. Redacta en español.

### Prompt de corrección de personas (DEMO-/PUB-)
> Revisa y corrige la inconsistencia entre requirements.md y design.md relacionada con las personas extraídas por Gemini. [...] Diferencia explícitamente dos tipos de registros: Persona DEMO (ficticia) y Persona pública documentada, con identificadores diferentes; modifica el esquema JSON de Gemini; evita que Gemini invente nombres, cargos, vínculos o datos personales; ajusta el DDL de la tabla persona...

### Prompt de auditoría del modelo de datos (sección 5.2)
> Audita y corrige el modelo de datos de PREVERIX en design.md [...] Mantén separadas las entidades ORGANIZACION, CARGO, PERSONA, VINCULO, FUENTE, AFIRMACION, EXPEDIENTE, CELDA DE MATRIZ y ACCION. Corrige VINCULO_LABORAL: cargo opcional, fechas de inicio y fin opcionales [...] Comprueba que ACCION tenga los estados exigidos: pendiente, en gestión, completado, bloqueado y no requerido.

### Prompt de contratos de IA (sección 5.3)
> Audita los tres contratos de IA de design.md: Extractor, Auditor y Agente estratega [...] Cada afirmación debe conservar sujeto, atributo, valor, texto literal y estado sugerido [...] El auditor debe devolver una lista de vacíos, motivo y tarea correctiva [...] El agente debe incluir paso, cargo, canal, pertinencia, confianza y fuente; pertinencia separada de confianza [...]

### Prompt de auditoría de cierre del Día 2 (esta sesión)
> Actúa como arquitecto de software y revisor académico. Revisa la entrega del Día 2 utilizando la rúbrica oficial [...] Compara los ocho requisitos originales del D0 con requirements.md. Verifica que los seis componentes tengan al menos dos requisitos cada uno. Revisa las nueve entidades del modelo de datos. Verifica individualmente los invariantes INV-1 a INV-8. Verifica los tres contratos JSON [...] Primero entrega un informe con problema, archivo, por qué, corrección y prioridad; después aplica solo las correcciones necesarias.

## 5. Implementación del esquema (Día 3)

- Se creó `database/schema.sql` con las 17 tablas del modelo; el archivo conserva las relaciones cargo/persona/vínculo y no incluye campos de correo o teléfono personal.
- El esquema define 26 claves foráneas, claves primarias, índices, 25 restricciones CHECK y ENUM para estados, fuentes, familias y niveles aprobados. Las fuentes oficiales requieren URL; las DEMO usan `codigo_demo` único con prefijo `DEMO-` y no admiten URL. Las afirmaciones y las entidades reales requieren fuentes oficiales; las dos fechas de fuente son obligatorias.
- La ficha de expediente referencia una organización como cliente y conserva país y oferta. Estos campos se copian a cada versión del expediente. Familia y nivel del cargo usan las categorías D0; `NULL` significa clasificación aún no documentada.
- Los triggers crean snapshots completos y separan `estado_version` de la `vigencia` de la evidencia. Incrementan la versión en una corrección, verifican que el snapshot anterior coincida con el registro padre, archivan solo una versión anterior, rechazan inserciones con números/contenidos inconsistentes y bloquean cambios o borrados de snapshots históricos. Las decisiones siguen siendo solo-adición; al crear expediente se inicializan las nueve celdas como `pendiente`.
- `vista_afirmacion_vigencia` devuelve la etiqueta calculada en cada consulta usando `CURRENT_DATE > DATE_ADD(fecha_dato, INTERVAL 24 MONTH)`. La etiqueta no es estado ni columna almacenada.
- Validación ejecutada en MariaDB 10.4.32 de XAMPP, no en MySQL, con bases temporales eliminadas al finalizar: 17 tablas, 26 claves foráneas, 25 restricciones CHECK, 30 triggers y una vista. La prueba focal de cobertura confirmó nueve celdas iniciales pendientes; permitió vincular una afirmación y declarar un vacío con búsqueda completada, dejando las demás pendientes. Rechazó iniciar celdas como vacías, declarar vacíos con búsqueda incompleta, registrar evidencia sin afirmación, alterar o eliminar celdas, y usar una fuente DEMO para afirmaciones. También comprobó correcciones y snapshots iniciales/históricos de afirmaciones y expedientes; rechazó archivar la versión actual arbitrariamente, modificar contenido histórico e insertar versiones inconsistentes. Se verificó en el DDL la condición R-13.5 y el comportamiento de su vista en la frontera de 24 meses; MariaDB normaliza la expresión al almacenar la definición de la vista. Las pruebas usaron datos desechables, incluida una URL reservada `.invalid` solo para comprobar el formato; no se guardó ni se declara una fuente oficial real.
- Compatibilidad requerida: MySQL 8.0.16 o posterior para que se apliquen las restricciones `CHECK`. El entorno XAMPP disponible ejecuta MariaDB 10.4.32, no MySQL; por ello no se afirma que todas las versiones de XAMPP sean compatibles ni que el DDL haya sido ejecutado en MySQL.
- INV-7 no se implementó en esta tarea.

### Límites del esquema que permanecen

- La independencia de orígenes para R-05 no se puede demostrar con la relación `afirmacion.fuente_id` única del modelo; su representación requiere la decisión documental ya señalada.
- El rechazo de una afirmación sin URL queda garantizado por sus restricciones de fuente/URL. El registro del motivo de rechazo no tiene tabla entre las 17 autorizadas y queda para el manejo de errores de la aplicación.
- El esquema no determina «Confirmado por el cliente» para la transición R00→R01; esa decisión humana sigue pendiente.
- La etiqueta `tipo_fuente='oficial'` y la sintaxis de URL no prueban que el dominio pertenezca realmente al cliente; cada dominio y su contenido requieren verificación humana. No se cargaron enlaces oficiales en esta revisión.
- INV-2 conserva `titulo_original` separado de idioma y traducción, pero el DDL no puede comparar el título con el texto remoto de la fuente; se necesita una prueba de aplicación que compruebe su captura literal.
- El mínimo MySQL 8.0.16 no estaba disponible para ejecutar esta revisión; solo se validó MariaDB 10.4.32. Los privilegios de la cuenta que use la aplicación también deben impedir `TRUNCATE`, `ALTER` y `DROP`, que no son interceptados por triggers.
- `CREATE TABLE IF NOT EXISTS` no migra tablas antiguas ya creadas. Antes de aplicar estos cambios sobre una base persistente se debe preparar y revisar una migración; esta revisión solo usó bases temporales nuevas.
- La base garantiza que el estado `vacio_declarado` requiere `busqueda_planificada_completada = TRUE`, pero no puede demostrar que la búsqueda se ejecutó realmente; la aplicación y la revisión humana deben registrar ese hecho correctamente.

