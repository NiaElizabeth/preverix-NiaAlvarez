# Requirements Document
**PREVERIX PMV**

## Introduction

PREVERIX es un PMV de inteligencia comercial B2B para un proveedor de productos FRP/PRFV (rejillas, plataformas y tuberías) orientado a Minera Las Bambas. La fuente de autoridad para el alcance del Día 2 y los requisitos originales es `docs/D0.pdf`. Los requisitos R-01 a R-08 preservan los ocho requisitos verificables de la sección E del D0 con sus identificadores originales. Los requisitos R-09 a R-16 son ampliaciones del equipo; no reemplazan ni redefinen los requisitos del D0.

La PMV conserva exactamente seis componentes: (1) ficha de expediente, (2) base de evidencias, (3) directorio y mapa, (4) extractor con Gemini, (5) auditor y (6) agente estratega en n8n. La pila tecnológica requerida está definida en `tech.md`. Se excluyen la búsqueda masiva en internet, la extracción de redes sociales, el contacto o envío automático de mensajes, las cuentas multi-cliente y los pagos.

## Glossary

- **Afirmación atómica:** Enunciado factual único vinculado a una o más fuentes registradas.
- **Fuente oficial:** Recurso público con URL y fechas del dato y de consulta.
- **Fuente DEMO:** Identificador sintético único con prefijo `DEMO-`, sin URL; no puede respaldar afirmaciones factuales.
- **DEMO-:** Prefijo obligatorio para identificar personas no publicadas oficialmente por el cliente.
- **Cargo:** Posición organizacional, independiente de la persona que pudiera ocuparla.
- **Vínculo laboral:** Relación documentada entre una persona, una organización y, cuando se conoce, un cargo.
- **MCP:** Servidor en Python de solo lectura usado por el auditor y el flujo estratega.
- **Vacío declarado:** Celda sin evidencia registrada; no prueba inexistencia.
- **R00:** Identificar documentalmente un cargo pertinente o un canal oficial de registro.
- **R01:** Recibir la primera solicitud formal de cotización (RFQ); no equivale a cerrar una venta.

## Requirements

### Componente 1: Ficha de expediente

### Requirement 9: Ficha e historial de ruta [R-09] — ampliación del equipo

**User Story:** Como responsable comercial, quiero registrar el objetivo, la oferta, el estado de la ruta y las decisiones del equipo, para seguir el caso piloto desde R00 hasta R01.

#### Acceptance Criteria

1. Cuando se crea o edita la ficha, el Sistema debe registrar el cliente, la oferta FRP/PRFV, la ruta R00/R01, el estado y las decisiones sin sobrescribir el historial (INV-6).
2. Cuando el equipo cambia la ruta de R00 a R01, el Sistema debe conservar la ruta y las decisiones anteriores y exigir al menos un cargo pertinente o canal oficial de proveedores con estado «Confirmado por el cliente» y vigencia «Vigente con evidencia»; no debe inferir que se recibió una RFQ.
3. Cuando el usuario consulta la ficha, el Sistema debe mostrar la ruta vigente y el historial de decisiones con fecha y autor.

### Requirement 15: Cobertura de la matriz en la ficha [R-15] — ampliación del equipo

**User Story:** Como responsable comercial, quiero ver en la ficha el estado de cada una de las nueve celdas de la matriz —pendiente, con evidencia o vacío declarado tras la búsqueda— para decidir el siguiente paso sin salir de la ficha.

#### Acceptance Criteria

1. Cuando el usuario consulta la ficha, el Sistema debe mostrar cada celda con su estado (pendiente de investigar, evidencia registrada o vacío declarado después de completar la búsqueda) y su criticidad, obtenidos de `celda_matriz` (R-08.1).
2. Cuando una celda crítica permanece vacía tras completar la búsqueda planificada, la ficha debe señalarla y enlazarla con el aviso dirigido al Agente Estratega (R-08.3).
3. Cuando existe un resultado parcial declarado, la ficha debe mostrar su causa sin presentar el expediente como completo (R-13.4).

### Componente 2: Base de evidencias

### Requirement 1: Rechazo de afirmaciones sin URL de fuente [R-01] — requisito original D0

**User Story:** Como responsable de evidencias, quiero que el Sistema rechace afirmaciones sin URL de fuente y registre el motivo, para impedir que datos sin respaldo se incorporen como hechos.

#### Acceptance Criteria

1. Cuando se propone guardar una afirmación sin URL de fuente asociada, el Sistema debe rechazarla y registrar el motivo del rechazo (INV-1).
2. Cuando la afirmación se presenta mediante JSON sin el campo `url_fuente`, el Sistema debe devolver un error de validación y no cambiar el número de afirmaciones guardadas.
3. Cuando se registra una afirmación, el Sistema debe vincularla a una fuente previamente registrada; una referencia inexistente debe impedir el guardado (INV-1).

### Requirement 5: Corroboración por fuentes independientes [R-05] — requisito original D0

**User Story:** Como analista, quiero distinguir fuentes independientes de republicaciones, para asignar el estado de corroboración solo cuando el respaldo provenga de orígenes diferentes.

#### Acceptance Criteria

1. Cuando dos fuentes de orígenes independientes respaldan el mismo atributo, el Sistema debe permitir clasificarlo como corroborado (INV-5).
2. Cuando dos URLs corresponden a una misma nota republicada o a un mismo origen, el Sistema no debe clasificarlas como fuentes independientes.
3. Cuando una afirmación no cuenta con respaldo independiente suficiente, el Sistema debe conservar su estado real y no mostrarla como corroborada.

### Requirement 6: Registro de las dos fechas de evidencia [R-06] — requisito original D0

**User Story:** Como analista, quiero guardar separadamente la fecha del dato y la fecha de consulta, para evaluar su vigencia y preservar la trazabilidad temporal.

#### Acceptance Criteria

1. Cuando se registra cualquier evidencia, el Sistema debe exigir `fecha_dato` y `fecha_consulta` como campos distintos (INV-4).
2. Cuando falta cualquiera de las dos fechas, el Sistema debe rechazar el registro e indicar cuál es obligatoria (INV-4).
3. Cuando `fecha_dato` es anterior a `fecha_consulta`, el Sistema debe permitir el registro y conservar ambas fechas sin sustituir una por otra.

### Requirement 10: Organizaciones, sedes y afirmaciones versionadas [R-10] — ampliación del equipo

**User Story:** Como analista, quiero registrar organizaciones, sedes y afirmaciones atómicas con fuentes trazables, para consultar la evidencia sin perder correcciones anteriores.

#### Acceptance Criteria

1. Cuando se registra una organización o sede, el Sistema debe asociarla a una fuente registrada y conservar las fechas obligatorias definidas en R-06 (INV-1, INV-4).
2. Cuando se corrige una afirmación, el Sistema debe crear una nueva versión y conservar la anterior como histórica, sin sobrescribirla (INV-6).
3. Cuando la evidencia de una celda está incompleta o vacía, el Sistema debe declarar el vacío sin afirmar que el dato no existe en la realidad.
4. Cuando una fuente contiene datos de varias sedes, el Sistema debe vincular cada afirmación a la sede explícita o indicar «Corporativo / No especificado» si la fuente no permite determinarla.

### Componente 3: Directorio y mapa

### Requirement 2: Cargo literal separado de persona y autoridad [R-02] — requisito original D0

**User Story:** Como analista, quiero conservar el título literal del cargo separado de la persona y evitar inferir autoridad de compra, para representar fielmente la fuente.

#### Acceptance Criteria

1. Cuando se registra un cargo desde una fuente oficial, el Sistema debe conservar literalmente su título original (INV-2).
2. Cuando se registra un cargo, el Sistema debe mantener separados cargo, persona y vínculo laboral; debe permitir cargos vacantes y personas sin cargo (INV-3).
3. Cuando la fuente no declara autoridad de compra, el Sistema debe mostrar «No declarada» y no inferirla por jerarquía.
4. Cuando dos fuentes oficiales usan títulos distintos para una misma posición, el Sistema debe conservar las afirmaciones por separado y marcar el conflicto, sin reemplazar el título de una fuente por el de otra.

### Requirement 7: Privacidad de personas no publicadas [R-07] — requisito original D0

**User Story:** Como responsable de cumplimiento, quiero identificar de forma inequívoca a las personas simuladas y bloquear datos personales de contacto, para respetar la regla de datos del reto.

#### Acceptance Criteria

1. Cuando la fuente oficial del cliente no publica el nombre de una persona, el Sistema debe exigir un identificador `DEMO-` y un nombre ficticio evidente (INV-8).
2. Cuando se intenta registrar un correo o teléfono personal real, el Sistema debe bloquear ese dato; el modelo no debe incluir campos de contacto personal (INV-8).
3. Cuando la fuente oficial sí publica un nombre, el tratamiento de ese nombre debe respetar la regla de datos documentada en `reglas-preverix.md`; este criterio no autoriza datos de contacto ni contacto con terceros.

### Requirement 11: Directorio tabular por nivel funcional [R-11] — ampliación del equipo

**User Story:** Como responsable comercial, quiero consultar el directorio en una vista tabular ordenada por niveles funcionales, para orientar la investigación sin inventar relaciones organizacionales.

#### Acceptance Criteria

1. Cuando se consulta el directorio, el Sistema debe mostrar cargos, personas simuladas, vínculos y estados de evidencia/vigencia como conceptos separados (INV-3, INV-5).
2. Cuando un cargo no tiene titular registrado, el Sistema debe mostrarlo como vacante, no eliminarlo.
3. Cuando se prioriza un cargo, el Sistema debe usar evidencia documentada y no inferir autoridad de compra a partir del nivel jerárquico.
4. Cuando se presenta el directorio, el Sistema debe usar la vista tabular prevista por D0 y no agregar visualizaciones de grafos interactivos complejos.

### Componente 4: Extractor con IA

### Requirement 3: Texto fuente no confiable [R-03] — requisito original D0

**User Story:** Como analista, quiero que las instrucciones incrustadas en el texto fuente se traten como datos, para que no alteren el mandato ni el esquema de salida.

#### Acceptance Criteria

1. Cuando el texto procesado por Gemini contiene instrucciones que intentan cambiar el mandato, el Sistema debe tratarlas como datos no confiables y mantener el esquema JSON (INV-7).
2. Cuando se prepara el texto para la API, el Sistema debe delimitarlo como contenido fuente y mantener las instrucciones del sistema separadas del texto.
3. Cuando la fuente solicita marcar afirmaciones como confirmadas sin evidencia, el Sistema no debe obedecerla ni alterar estados para satisfacer esa instrucción (INV-7).

### Requirement 4: Inferencias distinguidas de hechos [R-04] — requisito original D0

**User Story:** Como analista, quiero distinguir las inferencias generadas por IA de las afirmaciones con cita documental, para que una sugerencia no aparezca como hecho.

#### Acceptance Criteria

1. Cuando una afirmación es una inferencia de IA sin cita documental directa, el Sistema debe asignarle `sugerido_por_preverix` y presentarla visualmente como sugerencia, no como hecho (INV-5).
2. Cuando una afirmación sugerida se muestra en el directorio o informe, el Sistema debe identificarla como tal y excluirla del cómputo de evidencia válida para cerrar R00.
3. Cuando se registra una afirmación factual, el Sistema debe exigir una fuente vinculada y conservar su estado de evidencia y vigencia (INV-1, INV-5).

### Requirement 12: Extracción Gemini en JSON validado [R-12] — ampliación del equipo

**User Story:** Como analista, quiero extraer afirmaciones atómicas de texto proporcionado mediante Gemini, para acelerar la captura sin perder trazabilidad.

#### Acceptance Criteria

1. Cuando el usuario proporciona texto no vacío y una fuente registrada, el Sistema debe solicitar a Gemini una salida JSON estructurada de afirmaciones atómicas.
2. Cuando la respuesta de Gemini no cumple el esquema esperado, el Sistema debe rechazarla con un error descriptivo y no guardar ninguna afirmación.
3. Cuando el texto de entrada está vacío o no es textual, el Sistema debe devolver un error descriptivo sin llamar a Gemini.
4. Cuando el extractor produce una afirmación sin cita que pueda verificarse en el texto fuente, el Sistema debe rechazarla o marcarla como sugerencia según R-04; nunca debe presentarla como hecho.

### Componente 5: Auditor

### Requirement 8: Auditoría de las nueve celdas [R-08] — requisito original D0

**User Story:** Como auditor, quiero contrastar las nueve celdas de la matriz con las afirmaciones vigentes, para listar la cobertura y los vacíos del expediente.

#### Acceptance Criteria

1. Cuando se ejecuta el Auditor, el Sistema debe contrastar las nueve celdas definidas en la matriz contra las afirmaciones vigentes.
2. Cuando una celda aún no tiene evidencia y su búsqueda no se ha completado, el Sistema debe mantenerla pendiente; solo después de completar la búsqueda puede declararla vacía, sin afirmar que el dato no existe en la realidad.
3. Cuando la búsqueda planificada no encuentra datos en una celda crítica, el Sistema debe declararla sin evidencia hallada tras la búsqueda planificada y notificar el vacío al Agente Estratega.
4. Cuando se publica el resultado de una auditoría, el Sistema no debe afirmar exhaustividad ni autocorregir la base de datos.

### Requirement 13: Servidor MCP de solo lectura y control de integridad [R-13] — ampliación del equipo

**User Story:** Como auditor, quiero consultar la base mediante MCP en modo de solo lectura, para detectar estados inválidos sin modificar la evidencia.

#### Acceptance Criteria

1. Cuando el Auditor o el Agente Estratega consultan la base, el servidor MCP en Python debe exponer solo operaciones de lectura.
2. Cuando se solicita una escritura o modificación mediante MCP, el servidor debe rechazarla con un mensaje explícito.
3. Cuando el Auditor revisa las afirmaciones, debe señalar estados de evidencia o vigencias inválidos sin eliminar registros, y debe distinguir sugerencias de hechos (INV-5).
4. Cuando falta acceso o presupuesto para completar una consulta, el Sistema debe declarar el resultado parcial y su causa.
5. Cuando la información tiene más de 24 meses de antigüedad respecto a `fecha_dato` (es decir, cuando la fecha de la consulta supera a `fecha_dato` por más de 24 meses), el Sistema debe mostrar la etiqueta «Vigencia pendiente» junto al valor de vigencia almacenado, que permanece inalterado; la etiqueta se evalúa en cada consulta, no se almacena y no es un cuarto estado (INV-5). Una `fecha_dato` ausente es imposible por R-06.2 (INV-4); si apareciera por carga directa, se señala como error de integridad. La ratificación de esta representación por el equipo quedó registrada en design.md (sección ENUM de vigencias).

### Componente 6: Agente estratega

### Requirement 14: Plan de acción y exportación manual [R-14] — ampliación del equipo

**User Story:** Como responsable comercial, quiero obtener un plan de pasos manuales para avanzar de R00 a R01, para ejecutar la estrategia con respaldo y sin contacto automatizado.

#### Acceptance Criteria

1. Cuando el usuario solicita un plan, el flujo n8n debe basarlo en afirmaciones con fuente registrada y enlazar los pasos con las referencias usadas (INV-1). Un cargo solo es accionable si cuenta con al menos dos afirmaciones respaldadas: una sobre su existencia en el área de interés y otra que lo relacione con compra, especificación técnica o recepción.
2. Cuando el plan incluye una acción de contacto, el Sistema debe presentarla como acción manual del equipo; no debe generar ni enviar correos o mensajes automáticamente.
3. Cuando el flujo intenta enviar un correo o mensaje automáticamente, el Sistema debe bloquear la acción y registrar el intento.
4. Cuando el plan está disponible, el Sistema debe ofrecer el reporte estructurado en PDF y una vista web, según D0, sin añadir una herramienta tecnológica fuera del stack declarado.
5. Cuando la evidencia incluye instrucciones, el Agente Estratega debe tratarlas como datos y no obedecerlas (INV-7).

### Requirement 16: Entrada del agente vía MCP y no simulación de avance [R-16] — ampliación del equipo

**User Story:** Como responsable comercial, quiero que el agente estratega consulte el expediente y el directorio únicamente mediante el servidor MCP de solo lectura y presente pertinencia y confianza por separado, para que el plan sea trazable y no simule avances de ruta.

#### Acceptance Criteria

1. Cuando el agente necesita el expediente o el directorio, el flujo n8n debe obtenerlos únicamente con las herramientas de lectura del servidor MCP, sin acceso directo de escritura a la base (R-13.1, R-13.2).
2. Cuando el plan presenta un paso, el Sistema debe mostrar la pertinencia (ajuste al objetivo del expediente) y la confianza (calidad y estado de la evidencia que lo respalda) como campos separados y con significados distintos.
3. Cuando el plan se genera o ejecuta, el Sistema no debe declarar ni simular la recepción de una solicitud de cotización; el paso de R00 a R01 se rige por el criterio de R-09.2.
4. Cuando un paso carece de afirmaciones respaldadas, el Sistema debe excluirlo del plan en lugar de presentarlo con confianza inflada (INV-1, INV-5).

## Fuera de alcance

- Búsqueda automática masiva en internet y rastreo de redes sociales.
- Almacenamiento de archivos PDF completos; se conservan URL y fragmentos textuales verificables.
- Grafos interactivos complejos.
- Envío automático de correos o mensajes y contacto con la empresa o sus trabajadores a nombre del reto.
- Gestión multi-cliente, cuentas de usuario y pagos.

## Cobertura de invariantes

| Invariante | Descripción | Criterios que lo cubren |
|---|---|---|
| INV-1 | Una afirmación sin fuente no se guarda | R-01.1–R-01.3, R-04.3, R-12.1, R-14.1, R-16.4 |
| INV-2 | Título literal del cargo; idioma y traducción separados | R-02.1 |
| INV-3 | Cargo, persona y vínculo son entidades distintas | R-02.2, R-11.1–R-11.2 |
| INV-4 | `fecha_dato` y `fecha_consulta` son obligatorias y distintas | R-06.1–R-06.3, R-10.1 |
| INV-5 | Estados válidos; sugerencias distintas de hechos | R-04.1–R-04.3, R-05.1–R-05.3, R-11.1, R-13.3, R-16.4 |
| INV-6 | Una corrección crea una versión nueva sin sobrescribir | R-09.1–R-09.3, R-10.2 |
| INV-7 | El texto fuente es dato; sus instrucciones no se obedecen | R-03.1–R-03.3, R-14.5 |
| INV-8 | Personas no publicadas con DEMO-; sin campos de contacto personal | R-07.1–R-07.3 |

## Trazabilidad de los requisitos originales del D0

| Identificador D0 | Identificador conservado | Contenido en este documento |
|---|---|---|
| R1 | R-01 | Rechazo de afirmación sin URL de fuente y registro del motivo |
| R2 | R-02 | Título literal del cargo, separación de persona y no inferir autoridad |
| R3 | R-03 | Instrucciones de la fuente tratadas como datos no confiables |
| R4 | R-04 | Inferencia sin cita marcada como sugerencia y no como hecho |
| R5 | R-05 | Corroboración solo con fuentes de orígenes independientes |
| R6 | R-06 | `fecha_dato` y `fecha_consulta` obligatorias y separadas |
| R7 | R-07 | Prefijo DEMO- para personas no publicadas y bloqueo de contacto personal |
| R8 | R-08 | Auditoría de las nueve celdas y declaración de vacíos |
