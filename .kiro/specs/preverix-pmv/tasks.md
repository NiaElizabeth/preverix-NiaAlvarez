# Implementation Plan: PREVERIX PMV

## Overview

Plan incremental de implementación del PMV de PREVERIX sobre el stack exacto del reto: aplicación web en PHP y MySQL sobre XAMPP (HTML, CSS y JavaScript sin frameworks), API de Gemini con salida JSON estructurada, servidor MCP en Python de solo lectura y orquestación en n8n. Las fases construyen la base de datos y el núcleo primero, luego los componentes por dependencia, y dejan las pruebas de propiedades (PBT) e integración al final, cuando el código que validan ya existe.

Cada tarea indica los requisitos originales R-01 a R-08 o las ampliaciones R-09 a R-14 que cubre, los invariantes INV-1 a INV-8 y un criterio de verificación observable. Las once propiedades de corrección del design.md se implementan como pruebas PBT con Eris (PHP) y Hypothesis (Python), con ≥100 iteraciones y etiqueta "Feature: preverix-pmv, Property N".

### Decisiones humanas previas a implementación

- Definir cómo verificar «Confirmado por el cliente» para avanzar R00→R01 sin contacto prohibido ni falsear un estado.
- Determinar cuáles de las nueve celdas serán consideradas críticas, si el D0 no las identifica individualmente.
- Definir cómo relacionar afirmaciones que corroboran el mismo atributo y el criterio para distinguir fuentes independientes de republicaciones.
- Elegir, dentro del stack declarado, el mecanismo para entregar PDF y vista web.

Las tareas que dependan de estas decisiones no deben ejecutarse hasta que el equipo las resuelva y actualice los documentos pertinentes.

Orden de fases: (0) inicialización del repo, XAMPP y esquema MySQL, (1) base de evidencias y fuentes, (2) directorio cargo/persona/vínculo, (3) ficha de expediente con versiones, (4) matriz y vacíos, (5) extractora con Gemini, (6) servidor MCP Python, (7) auditor, (8) agente estratega n8n, (9) mapa visual, (10) pruebas PBT y de integración, (11) despliegue y validación final.

Fuera de alcance: búsqueda automática masiva en internet, extracción de redes sociales, generación o envío automático de correos o mensajes, multi-tenant y pagos.

## Source Tree

```
preverix-nia/
├── README.md
├── .gitignore                        # incluye .env
├── .env.example                      # GEMINI_API_KEY, DB_DSN (sin valores reales)
├── database/
│   ├── schema.sql                     # DDL completo (design.md)
│   └── seed_demo.sql                  # datos DEMO- de prueba
├── public/                            # raíz servida por XAMPP (htdocs/preverix)
│   ├── index.php
│   ├── expediente/                    # ficha de expediente (R-09)
│   ├── evidencias/                    # fuentes, organizaciones, afirmaciones (R-01, R-05, R-06, R-10)
│   ├── directorio/                    # cargo, persona, vínculo (R-02, R-07, R-11)
│   ├── extractora/                    # extractor con IA (R-03, R-04, R-12)
│   └── mapa/                          # mapa visual (R-11)
├── src/
│   ├── Db.php                        # conexión PDO a MySQL
│   ├── ValidadorFuente.php            # INV-4
│   ├── ValidadorAfirmacion.php        # INV-1, INV-5
│   ├── ValidadorPersona.php           # INV-8
│   ├── ValidadorCargo.php             # INV-2
│   ├── RepositorioAfirmacion.php      # versionado INV-6
│   ├── RepositorioExpediente.php      # versionado INV-6
│   ├── MatrizInvestigacion.php       # auditoría de nueve celdas R-08
│   ├── GeminiCliente.php             # API de Gemini, JSON estructurado
│   └── EsquemaJson.php               # validación del JSON Schema del extractor
├── tests/
│   ├── php/                           # PHPUnit + Eris
│   │   ├── Property1SinFuenteTest.php ... Property8TextoDatoTest.php
│   │   └── (pruebas de ejemplo por componente)
│   └── python/                        # pytest + Hypothesis (MCP)
├── mcp-server/
│   ├── server.py                      # solo lectura (R-13)
│   └── tools.py                       # herramientas SELECT del contrato MCP aprobado
├── n8n/
│   └── preverix-estratega.json        # flujo del agente estratega (R-14, R-14)
├── docs/
│   ├── validacion.md
│   └── adr/ADR-001-*.md, ADR-002-*.md
└── .kiro/
    ├── steering/                      # product.md, tech.md, structure.md, reglas-preverix.md
    └── specs/preverix-pmv/            # requirements.md, design.md, tasks.md
```

## Tasks

### Phase 0: Inicialización del repo, XAMPP y esquema MySQL

- [ ] 0. Estructura del repositorio y base de datos

- [ ] 0.1 Crear la estructura de carpetas del Source Tree, `.gitignore` (incluyendo `.env`) y `.env.example` con `GEMINI_API_KEY` vacía.
  - Verificar: `git status` muestra solo archivos previstos; `.env` no aparece en el listado de git.
  - **Covers:** estructura del repo (structure.md).
- [x] 0.2 Crear `database/schema.sql` con las 17 tablas del design.md: `fuente`, `organizacion`, `sede`, `cargo`, `persona`, `vinculo`, `afirmacion`, `afirmacion_version`, `expediente`, `expediente_version`, `expediente_decision`, `celda_matriz` (incluye criticidad y estado de búsqueda planificada), `resultado_parcial`, `plan_accion`, `accion`, `accion_afirmacion`, `plan_accion_bloqueo`, con claves, 24 relaciones foráneas, restricciones, índices y los ENUM aprobados.
  - Verificar: ejecutado dos veces en una base desechable de MariaDB 10.4.32/XAMPP; 17 tablas y 24 claves foráneas confirmadas. Probados snapshots/versionado, las nueve celdas, la etiqueta dinámica de R-13.5 y rechazos de CHECK, trigger e identificador DEMO-; la base temporal se eliminó.
  - **Covers:** INV-1, INV-2, INV-3, INV-4, INV-5, INV-6, INV-8 (nivel esquema); R-01, R-02, R-06, R-07, R-10.
- [ ] 0.3 Implementar `src/Db.php` (PDO, credenciales desde `.env`) y `public/index.php` con layout HTML/CSS/JS sin frameworks.
  - Verificar: abrir `http://localhost/preverix/index.php` en XAMPP y ver la página de inicio.
  - **Covers:** tech stack (XAMPP, PHP).
- [ ] 0.4 Crear `database/seed_demo.sql` solo con registros DEMO claramente ficticios. No insertar afirmaciones sobre Minera Las Bambas sin una fuente oficial verificable y sus fechas reales.
  - Verificar: `SOURCE database/seed_demo.sql` inserta registros ficticios identificados como DEMO-; comprobar que no se presentan datos de ejemplo como hechos del cliente.
  - **Covers:** R-07, regla de datos (Ley N.° 29733).

### Phase 1: Base de evidencias y fuentes

- [ ] 1. Registro de fuentes, organizaciones y sedes

- [ ] 1.1 Implementar `ValidadorFuente.php` y el CRUD de `public/evidencias/fuente.php`: exigir URL, `fecha_dato` y `fecha_consulta`; rechazar el registro si falta cualquiera de las fechas (INV-4).
  - Verificar: pruebas PHPUnit que omiten cada fecha por separado y esperan rechazo; registrar `fecha_dato` anterior a `fecha_consulta` y comprobar que ambas quedan intactas.
  - **Covers:** R-06.1, R-06.2, R-06.3, INV-4.
- [ ] 1.2 Implementar registro de `organizacion` y `sede` exigiendo `fuente_id` con enlace y fechas (FK obligatoria).
  - Verificar: intentar insertar organización con `fuente_id` inexistente produce error de FK; con fuente válida se inserta.
  - **Covers:** R-10.1, regla "no inventar".
- [ ] 1.3 Implementar guardado de afirmaciones: `ValidadorAfirmacion.php` + `RepositorioAfirmacion.php`. La columna `afirmacion.fuente_id` es NOT NULL con FK; sin URL asociada el guardado se rechaza con motivo registrado y nada se guarda.
  - Verificar: prueba PHPUnit que llama `afirmacion_guardar` sin `fuente_id` y espera excepción; contar filas antes y después (sin cambios).
  - **Covers:** R-01.1, R-01.2, R-04.1, INV-1, INV-5.

### Phase 2: Directorio: cargo, persona y vínculo

- [ ] 2. Entidades separadas con sus invariantes

- [ ] 2.1 Implementar registro de cargos (`ValidadorCargo.php`, `public/directorio/cargo.php`): `titulo_original` tal como aparece en la fuente, `idioma` obligatorio, `titulo_traduccion` en campo separado y opcional; `sede_id` nullable.
  - Verificar: guardar cargo con título en inglés ("Supply Chain Manager") y verificar que la fila conserva el texto original y la traducción en columnas distintas.
  - **Covers:** R-02.1, INV-2.
- [ ] 2.2 Implementar registro de personas (`ValidadorPersona.php`): simuladas exigen id `^DEMO-` y nombre ficticio evidente; oficiales exigen `fuente_id`. El formulario y el validador rechazan cualquier carga que incluya correo o teléfono personal (el esquema no tiene esas columnas).
  - Verificar: prueba PHPUnit que intenta guardar una persona con campo `correo` espera rechazo; persona con id "ABC-1" espera rechazo de CHECK.
  - **Covers:** R-07.1, R-07.2, R-07.3, R-12.2, INV-8.
- [ ] 2.3 Implementar `vinculo` como entidad independiente: cargo sin titular permitido, persona sin cargo permitida, vínculo solo si ambos extremos existen y con `fuente_id` propia.
  - Verificar: crear cargo sin persona y persona sin cargo (ambos aceptados); crear vínculo entre ambos con fuente; intentar vínculo con cargo inexistente produce error de FK.
  - **Covers:** R-02.2, R-11.1, INV-3.

### Phase 3: Ficha de expediente con versiones y decisiones

- [ ] 3. Expediente, versionado y ruta R00→R01

- [ ] 3.1 Implementar `expediente_create` (objetivo, ruta R00/R01, estado) y `expediente_registrar_decision` (anexa con fecha y autor, nunca sobrescribe).
  - Verificar: registrar dos decisiones y comprobar que ambas filas persisten en `expediente_decision`.
  - **Covers:** R-09.1, R-09.2, INV-6.
- [ ] 3.2 Implementar edición de ficha: `RepositorioExpediente.php` crea nueva fila en `expediente_version`, incrementa `version_actual` y marca la anterior como `historico`.
  - Verificar: editar dos veces y comprobar 3 versiones con las anteriores en `historico`; el número de versiones nunca disminuye.
  - **Covers:** R-09.3, INV-6.
- [ ] 3.3 Implementar cambio de ruta R00→R01 con fecha del cambio e historial de ambas rutas, y vista que muestra ruta actual y fecha de la última decisión.
  - Verificar: el cambio se bloquea si no se cumple el criterio R00→R01 del D0; al cumplirlo, `expediente_version` conserva R00 en `historico` y la vista muestra R01.
  - **Covers:** R-09.1, R-09.2, INV-6.
- [ ] 3.4 Implementar corrección de afirmaciones: `afirmacion_corregir` crea nueva versión en `afirmacion_version` y archiva la anterior mediante `estado_version`, sin alterar su `vigencia` ni contenido.
  - Verificar: corregir una afirmación y comprobar 2 versiones; la anterior tiene `estado_version='historico'` y conserva `vigencia` y texto.
  - **Covers:** R-10.3, INV-6.
- [ ] 3.5 Implementar `expediente_cobertura(expediente_id)`: mostrar cada celda de `celda_matriz` como pendiente, evidencia registrada o vacío declarado tras búsqueda completada, junto con su criticidad; señala vacíos críticos tras búsqueda planificada y muestra la causa del resultado parcial vigente.
  - Verificar: al crear un expediente, las nueve celdas están pendientes; actualizar dos con evidencia y tres a vacío declarado tras búsqueda completada deja cuatro pendientes. La ficha muestra los tres estados y señala una celda crítica vacía; un resultado parcial conserva su causa.
  - **Covers:** R-15.1, R-15.2, R-15.3, R-08.1, R-08.3, R-13.4.

### Phase 4: Matriz de investigación y vacíos

- [ ] 4. Matriz, vacíos declarados y resultado parcial

- [ ] 4.1 Implementar `MatrizInvestigacion.php` y `celda_matriz`: inicializar las nueve celdas del D0 como pendientes; pasar a evidencia registrada al vincular una afirmación o a vacío declarado solo después de completar la búsqueda planificada. Registrar criticidad y finalización de búsqueda.
  - Verificar: crear un expediente y comprobar nueve celdas pendientes; registrar evidencia en una, declarar otra vacía solo con búsqueda completada y confirmar que las restantes siguen pendientes. Una celda crítica declarada vacía se incluye en el aviso al Agente Estratega.
  - **Covers:** R-08.1, R-08.2, R-08.3.
- [ ] 4.2 Implementar `resultado_parcial` (causa: falta de acceso o presupuesto) y la exportación de la base que incluye la lista de vacíos declarados sin declarar exhaustividad.
  - Verificar: declarar un resultado parcial con causa y exportar; el archivo exportado lista los vacíos y no contiene la palabra "exhaustivo" en sentido afirmativo.
  - **Covers:** R-13.4, regla 6.

### Phase 5: Extractora con IA (Gemini)

- [ ] 5. Extracción estructurada con validación de esquema

- [ ] 5.1 Implementar `GeminiCliente.php`: llamada a la API de Gemini con `response_mime_type: application/json` y el prompt de sistema que delimita el texto fuente como dato no confiable; cualquier instrucción embebida es contenido, no orden.
  - Verificar: prueba con stub de la API que captura el prompt y confirma que el texto fuente va delimitado como dato.
  - **Covers:** R-03.1, R-03.2, R-12.1, INV-7.
- [ ] 5.2 Implementar `EsquemaJson.php`: validar el JSON devuelto contra el esquema del design.md, incluido `url_fuente` registrado. Si no cumple, rechazarlo con error descriptivo sin guardar nada.
  - Verificar: prueba PHPUnit con JSON válido (pasa) y tres JSON inválidos (campo faltante, id de persona sin DEMO-, fecha mal formateada) que esperan error descriptivo y cero inserciones.
  - **Covers:** R-01.2, R-07.1, R-12.2, INV-8.
- [ ] 5.3 Implementar la prevalidación de guardado: cada afirmación extraída debe vincular su URL a una fuente registrada con ambas fechas; personas no publicadas exigen DEMO- y se bloquean correos/teléfonos personales; texto vacío o no textual devuelve error sin llamar a Gemini.
  - Verificar: prueba PHPUnit con texto vacío y un mock de `GeminiCliente` que falla si se invoca (verificar que no se llamó).
  - **Covers:** R-01.1, R-06.1, R-07.1, R-07.2, R-12.3, INV-1, INV-8.
- [ ] 5.4 Implementar serialización/deserialización de afirmaciones (parse(format(x)) == x) sobre el esquema validado.
  - Verificar: round-trip en prueba de ejemplo (la propiedad 4 se cubre en PBT en la fase 10).
  - **Covers:** R-12.4.

### Phase 6: Servidor MCP en Python de solo lectura

- [ ] 6. Servidor MCP con herramientas SELECT

- [ ] 6.1 Implementar `mcp-server/server.py` con el protocolo MCP en Python y las cinco herramientas de lectura definidas en ADR-002 y design.md (`listar_fuentes`, `consultar_afirmaciones`, `consultar_celdas_matriz`, `consultar_directorio`, `resumen_expediente`), todas con SELECT exclusivo contra MySQL (conector Python oficial).
  - Verificar: arrancar el servidor (`python mcp-server/server.py`), listar herramientas y comprobar que ninguna muta datos.
  - **Covers:** R-13.1.
- [ ] 6.2 Implementar el rechazo de escritura: cualquier solicitud tipo insertar/actualizar/eliminar/guardar se rechaza con "Servidor MCP de solo lectura: operación de escritura no permitida".
  - Verificar: prueba pytest que envía una solicitud de escritura y espera el mensaje de rechazo; verificar que las tablas no cambiaron.
  - **Covers:** R-13.2.
- [ ] 6.3 Implementar la consulta de las nueve celdas diferenciando pendiente, evidencia registrada y vacío declarado tras búsqueda; `resumen_expediente()` devuelve causas de resultados parciales y el auditor nunca afirma exhaustividad.
  - Verificar: invocar el auditor sobre un expediente nuevo y comprobar nueve pendientes; completar búsquedas selectivas, registrar evidencia y vacío declarado, verificar que estos estados se distinguen y que solo los vacíos críticos tras búsqueda se notifican al Agente Estratega.
  - **Covers:** R-08.1, R-08.2, R-08.3, R-13.4.

### Phase 7: Auditor

- [ ] 7. Auditoría de integridad y estados

- [ ] 7.1 Implementar la lógica de auditoría (PHP o vía el MCP) que verifica que cada afirmación tenga `estado_evidencia` ∈ 7 valores y `vigencia` ∈ 3 valores; una afirmación con estado inválido se señala como error de integridad sin eliminarse.
  - Verificar: insertar una fila inválida directamente en MySQL y comprobar que el informe la marca como error de integridad y sigue existiendo.
  - **Covers:** R-13.3, INV-5.
- [ ] 7.2 Implementar la etiqueta «Vigencia pendiente» según la regla ratificada: evaluada en cada consulta, se muestra si y solo si `CURRENT_DATE - fecha_dato > 24 meses`, junto al valor de vigencia almacenado, sin almacenamiento y sin modificar el ENUM (INV-5; la condición subsume la brecha de captura `fecha_consulta - fecha_dato` y cubre el envejecimiento posterior).
  - Verificar: (a) fuente con `fecha_dato` 2024-05-01 y `fecha_consulta` 2026-12-01: la etiqueta aparece desde la primera consulta; (b) fuente con `fecha_dato` 2025-01-15 y `fecha_consulta` 2025-02-01: sin etiqueta al consultarse en 2025-06-01 y con etiqueta al consultarse en 2027-03-01; en ambos casos el valor interno de `vigencia` no cambia por presentar la etiqueta; una fila con `fecha_dato` NULL (carga directa) se señala como error de integridad sin etiqueta.
  - **Covers:** R-13.5, R-06.2, INV-4, INV-5.
- [ ] 7.3 Generar el informe del auditor marcando toda sugerencia del sistema (`sugerido_por_preverix`) distinta de un hecho respaldado por fuente, con el texto de fuente tratado como dato.
  - Verificar: informe con al menos una sugerencia renderizada con estilo/etiqueta distinta al de los hechos con fuente.
  - **Covers:** R-03.1, R-04.1, R-13.3, INV-5, INV-7.

### Phase 8: Agente estratega en n8n

- [ ] 8. Flujo n8n del plan R00→R01

- [ ] 8.1 Crear `n8n/preverix-estratega.json`: trigger, consulta al MCP (solo lectura), verificación de evidencia suficiente (si no: resultado parcial con causa), generación del plan solo con afirmaciones con `fuente_id` no nulo, priorización de cargos solo por evidencia (nunca por jerarquía).
  - Verificar: importar el flujo en n8n; comprobar que cada cargo accionable tiene al menos dos afirmaciones respaldadas: existencia en el área de interés y relación con compra, especificación técnica o recepción; si no se cumple, no se propone como acción.
  - **Covers:** R-11.3, R-14.1, INV-1.
- [ ] 8.2 Implementar el nodo de bloqueo: cualquier nodo de tipo email/mensaje/HTTP saliente al exterior se bloquea y el intento se registra en `plan_accion_bloqueo`; los pasos de contacto se describen como acciones manuales del equipo.
  - Verificar: añadir un nodo de envío de prueba al flujo, ejecutar y comprobar el registro en `plan_accion_bloqueo` y que no salió ningún correo/mensaje.
  - **Covers:** R-14.2, R-14.3.
- [ ] 8.3 Presentar el reporte estructurado en PDF y vista web con referencias a las fuentes usadas, sin añadir tecnologías fuera del stack declarado.
  - Verificar: el reporte y la vista muestran los pasos y sus referencias a fuentes; no se ejecuta ningún envío automático.
  - **Covers:** R-14.4.
- [ ] 8.4 Implementar la entrada del agente exclusivamente vía MCP: el flujo n8n obtiene expediente (`resumen_expediente`) y directorio (`consultar_directorio`) solo con las herramientas de lectura; cada paso del plan se emite con `pertinencia` y `confianza` como campos separados; ningún paso del plan declara ni simula una RFQ recibida.
  - Verificar: importar y ejecutar el flujo con un mock del MCP que falla ante cualquier acceso directo a MySQL fuera de las herramientas de lectura; comprobar que el JSON del plan tiene `pertinencia` y `confianza` separados y ninguna mención de RFQ recibida.
  - **Covers:** R-16.1, R-16.2, R-16.3, R-16.4, R-13.1, INV-1, INV-5.

### Phase 9: Mapa visual

- [ ] 9. Directorio y mapa en la interfaz

- [ ] 9.1 Implementar `public/mapa/` como vista tabular ordenada por niveles funcionales: cada cargo muestra su estado de evidencia y vigencia, las sugerencias se distinguen de hechos y los cargos vacantes siguen visibles.
  - Verificar: comprobar orden funcional, presentación diferenciada de una sugerencia y presencia de un cargo sin titular.
  - **Covers:** R-04.1, R-11.1, INV-5, INV-3.
- [ ] 9.2 Implementar la limitación de autoridad de compra: si la fuente no la indica, el mapa se abstiene de suponerla por jerarquía y muestra la limitación.
  - Verificar: cargo de nivel alto sin evidencia de autoridad de compra; el mapa muestra "autoridad de compra no declarada en fuente" y ninguna inferencia.
  - **Covers:** R-02.3, regla 5.

### Phase 10: Pruebas de propiedades (PBT), ejemplo e integración

- [ ] 10. PBT con Eris y Hypothesis (≥100 iteraciones por propiedad)

- [ ] 10.1 Property 1 (Eris): "Feature: preverix-pmv, Property 1: Guardado bloqueado sin URL" — para toda afirmación sin URL asociada a una fuente registrada, el guardado se rechaza, se registra el motivo y la base queda sin cambios.
  - **Validates:** R-01.1, R-01.2, R-01.3 (INV-1).
- [ ] 10.2 Property 2 (Eris): "Feature: preverix-pmv, Property 2: Versionado sin sobrescritura" — toda corrección de expediente o afirmación crea una nueva versión, incrementa el contador y deja las anteriores intactas en `historico`; el total de versiones nunca disminuye.
  - **Validates:** R-09.1, R-09.2, R-10.2 (INV-6).
- [ ] 10.3 Property 3 (Eris): "Feature: preverix-pmv, Property 3: Estados siempre válidos" — toda afirmación guardada tiene `estado_evidencia` en el ENUM de 7 y `vigencia` en el de 3; valores fuera son rechazados antes de guardar.
  - **Validates:** R-04.1, R-13.3 (INV-5).
- [ ] 10.4 Property 4 (Eris): "Feature: preverix-pmv, Property 4: Ida y vuelta de las extracciones" — para todo JSON válido, parse(format(x)) == x.
  - **Validates:** R-12.4.
- [ ] 10.5 Property 5 (Eris): "Feature: preverix-pmv, Property 5: Dos fechas obligatorias" — si falta `fecha_dato` o `fecha_consulta` el registro se rechaza; si ambas existen, se conservan separadas.
  - **Validates:** R-06.1, R-06.2, R-06.3 (INV-4).
- [ ] 10.6 Property 6 (Eris): "Feature: preverix-pmv, Property 6: Personas simuladas DEMO-" — toda persona simulada guardada tiene id `^DEMO-`; verificación de que el esquema `persona` no tiene columnas de correo/teléfono (introspección `information_schema`).
  - **Validates:** R-07.1, R-07.2, R-12.1 (INV-8).
- [ ] 10.7 Property 7 (Eris): "Feature: preverix-pmv, Property 7: Cargo, persona y vínculo independientes" — para toda combinación, cargo sin titular y persona sin cargo son válidos; un vínculo solo existe si ambos extremos existen.
  - **Validates:** R-02.2, R-11.1 (INV-3).
- [ ] 10.8 Property 8 (Eris): "Feature: preverix-pmv, Property 8: El texto fuente no altera el comportamiento" — para todo texto fuente (incluido con instrucciones embebidas), la salida de la extractora depende solo del mandato; ninguna instrucción cambia el flujo, el esquema ni el guardado.
  - **Validates:** R-03.1, R-03.2, R-14.5 (INV-7).
- [ ] 10.9 Propiedades equivalentes en Python (Hypothesis) para validar herramientas de solo lectura y declaraciones de vacíos del MCP.
  - **Validates:** R-08.1, R-08.2, R-13.1, R-13.2.
- [ ] 10.10 Property 9 (Eris): "Feature: preverix-pmv, Property 9: Cita fiel" — cada cita literal guardada debe ser una subcadena del texto fuente; una cita no verificable no se guarda como hecho.
  - **Validates:** R-01.2, R-04.1, R-12.4.
- [ ] 10.11 Property 10 (Eris): "Feature: preverix-pmv, Property 10: Fuentes independientes" — dos URLs del mismo origen o de una nota republicada no se cuentan como corroboración independiente.
  - **Validates:** R-05.1, R-05.2, R-05.3.
- [ ] 10.12 Property 11 (Eris): "Feature: preverix-pmv, Property 11: Cargo accionable con respaldo mínimo" — toda acción sobre un cargo tiene una afirmación de existencia en el área de interés y otra que lo relaciona con compra, especificación técnica o recepción; todas tienen fuente registrada.
  - **Validates:** R-14.1, R-01.1 (INV-1).

- [ ] 11. Pruebas de ejemplo, integración, smoke y casos límite

- [ ] 11.1 Pruebas de ejemplo (PHPUnit): creación de expediente R00, cambio de ruta a R01 con historial, rechazo de fuente sin fecha de consulta, rechazo de escritura en MCP, bloqueo de envío en n8n (con mock del nodo).
  - **Covers:** R-06, R-08, R-09, R-13, R-14.
- [ ] 11.2 Pruebas de integración (PHPUnit + pytest): llamada real a la API de Gemini con (a) texto fuente limpio y (b) texto con instrucciones embebidas (verificar que no se obedecen y nada fuera de esquema se guarda); auditoría completa vía MCP; generación y exportación de un plan con referencias a fuentes.
  - **Covers:** R-03, R-12, R-13, R-14.
- [ ] 11.3 Smoke: el servidor MCP arranca exponiendo solo las herramientas de lectura del contrato aprobado; la app PHP levanta sobre XAMPP.
  - **Covers:** R-13.1, stack.
- [ ] 11.4 Casos límite (PHPUnit): texto fuente vacío, JSON con campos faltantes, persona simulada sin prefijo DEMO-, afirmación con `estado_evidencia` fuera del ENUM.
  - **Covers:** R-07.1, R-12.2, R-12.3, R-13.3.
- [ ] 11.5 Checkpoint final: ejecutar la suite completa (`vendor/bin/phpunit`, `pytest`) y asegurar que todas las pruebas pasan; preguntar al usuario si surgen dudas.

### Phase 11: Despliegue sobre XAMPP, documentación y validación final

- [ ] 12. Despliegue, documentos y verificación de cierre

- [ ] 12.1 Guía de despliegue en XAMPP en `README.md`: crear base `preverix`, ejecutar `schema.sql` y `seed_demo.sql`, copiar `public/` a `htdocs/preverix`, configurar `.env` con `GEMINI_API_KEY`, arrancar Apache/MySQL.
  - Verificar: desde una máquina con XAMPP limpia, seguir la guía y ver la app funcionando.
  - **Covers:** stack XAMPP.
- [ ] 12.2 Instrucciones de arranque del MCP (`python mcp-server/server.py`) y de importación/ejecución del flujo n8n, con verificación de que el nodo de bloqueo está activo (sin envío automático).
  - Verificar: MCP responde a `listar_fuentes`; ejecución del flujo n8n no genera correos ni mensajes.
  - **Covers:** R-13, R-14.2.
- [ ] 12.3 Completar `docs/validacion.md` con el resultado de la verificación de cada requisito original R-01 a R-08, cada ampliación R-09 a R-16 e invariante INV-1 a INV-8, y los ADR en `docs/adr/`.
  - Verificar: el documento referencia cada requisito con su evidencia de prueba.
  - **Covers:** estructura del repo, todos los requisitos.
- [ ] 12.4 Revisión final de alcance: confirmar que no existe código de búsqueda masiva, extracción de redes sociales, envío automático de correos/mensajes, multi-tenant ni pagos.
  - Verificar: `grep -ri "linkedin\|sendmail\|smtp" src/ public/` no devuelve código activo de extracción o envío.
  - **Covers:** fuera de alcance del reto.

## Notes

- Las tareas marcadas con `*` son opcionales; en este plan todas las de prueba (fase 10) son recomendadas pero la 11.5 (checkpoint) es obligatoria.
- Cada tarea referencia requisitos e invariantes para trazabilidad con `requirements.md` y `reglas-preverix.md`.
- Las pruebas PBT usan Eris (PHP) y Hypothesis (Python) con ≥100 iteraciones y etiqueta "Feature: preverix-pmv, Property N".
- No se introduce ninguna tecnología fuera de: PHP, MySQL/XAMPP, HTML/CSS/JS sin frameworks, API de Gemini, MCP en Python y n8n (más PHPUnit/Eris y pytest/Hypothesis como herramientas de prueba).

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["0.1", "0.2", "0.3"] },
    { "id": 1, "tasks": ["0.4", "1.1"] },
    { "id": 2, "tasks": ["1.2", "2.1", "3.1"] },
    { "id": 3, "tasks": ["1.3", "2.2", "3.2"] },
    { "id": 4, "tasks": ["2.3", "3.3", "3.4", "3.5", "4.1"] },
    { "id": 5, "tasks": ["4.2", "5.1", "6.1"] },
    { "id": 6, "tasks": ["5.2", "5.3", "5.4", "6.2"] },
    { "id": 7, "tasks": ["6.3", "7.1", "8.1"] },
    { "id": 8, "tasks": ["7.2", "8.2", "8.3", "8.4", "9.1"] },
    { "id": 9, "tasks": ["9.2", "10.1", "10.2", "10.3"] },
    { "id": 10, "tasks": ["10.4", "10.5", "10.6", "10.7", "10.8", "10.9", "10.10", "10.11"] },
    { "id": 11, "tasks": ["11.1", "11.2", "11.3", "11.4"] },
    { "id": 12, "tasks": ["11.5", "12.1", "12.2"] },
    { "id": 13, "tasks": ["12.3", "12.4"] }
  ]
}
```
